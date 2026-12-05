<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessOcrDocument;
use App\Models\OcrDocument;
use App\Models\OcrFieldValue;
use App\Models\ProfilAsnaf;
use App\Services\AuditLogger;
use App\Services\HadAlKifayahService;
use App\Services\Ocr\OcrFormSchema;
use App\Services\Ocr\OcrSystemStatus;
use App\Services\RealtimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OcrController extends Controller
{
    public function index(Request $request): View
    {
        $query = OcrDocument::query()->with('admin');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('original_filename', 'like', "%{$search}%");
        }

        $status = $request->query('status');
        if (in_array($status, ['pending', 'processing', 'completed', 'failed'], true)) {
            $query->where('status', $status);
        } else {
            $status = null;
        }

        $totals = [
            'all' => OcrDocument::count(),
            'pending' => OcrDocument::whereIn('status', ['pending', 'processing'])->count(),
            'completed' => OcrDocument::where('status', 'completed')->count(),
            'failed' => OcrDocument::where('status', 'failed')->count(),
        ];

        return view('admin.ocr.index', [
            'items' => $query->latest()->paginate(15)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'totals' => $totals,
            'enabled' => (bool) config('ocr.enabled'),
            'status' => OcrSystemStatus::snapshot(),
        ]);
    }

    public function analytics(): View
    {
        $totalDocuments = OcrDocument::where('status', 'completed')->count();

        $stats = OcrFieldValue::query()
            ->selectRaw('section, field_key, count(distinct ocr_document_id) as present, sum(case when is_verified = 1 then 1 else 0 end) as manual_count')
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereNotNull('value_text')
                        ->where('value_text', '!=', '')
                        ->where('value_text', '!=', '[]');
                })
                    ->orWhereNotNull('value_numeric')
                    ->orWhereNotNull('value_date')
                    ->orWhere(function ($q) {
                        $q->whereNotNull('verified_value')->where('verified_value', '!=', '');
                    });
            })
            ->groupBy('section', 'field_key')
            ->get()
            ->keyBy(fn (OcrFieldValue $row): string => $row->section.'|'.$row->field_key);

        $fields = collect(OcrFormSchema::fields())->map(function (array $field) use ($stats, $totalDocuments): array {
            $stat = $stats->get($field['section'].'|'.$field['key']);
            $present = (int) ($stat->present ?? 0);
            $manual = (int) ($stat->manual_count ?? 0);
            $detected = max(0, $present - $manual);
            $missing = max(0, $totalDocuments - $present);
            $attention = $missing + $manual;

            return array_merge($field, [
                'present' => $present,
                'detected' => $detected,
                'manual' => $manual,
                'missing' => $missing,
                'attention' => $attention,
                'missing_rate' => $totalDocuments > 0 ? round(($missing / $totalDocuments) * 100, 1) : 0,
                'attention_rate' => $totalDocuments > 0 ? round(($attention / $totalDocuments) * 100, 1) : 0,
            ]);
        });

        $summary = [
            'total_documents' => $totalDocuments,
            'total_fields' => $fields->count(),
            'average_missing' => $fields->isEmpty() ? 0 : round((float) $fields->avg('missing_rate'), 1),
            'needs_attention' => $fields->sum('attention'),
        ];

        return view('admin.ocr.analytics', [
            'summary' => $summary,
            'fields' => $fields->sortByDesc(fn (array $field): int => $field['attention'] * 1000 + $field['missing'])
                ->take(30)
                ->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('ocr.enabled'), 503, __('admin.ocr.messages.disabled'));

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.(int) config('ocr.max_upload_kb', 10240)],
            'engine' => ['nullable', 'in:paddle,tesseract'],
        ]);

        $file = $validated['file'];
        $hash = hash_file('sha256', $file->getRealPath());

        if ($hash && ($duplicate = OcrDocument::where('file_hash', $hash)->latest()->first())) {
            return redirect()
                ->route('admin.ocr.show', $duplicate)
                ->with('error', __('admin.ocr.messages.duplicate', ['file' => $duplicate->original_filename]));
        }

        $path = $file->store('ocr', 'local');

        $document = OcrDocument::create([
            'admin_id' => auth('web')->id(),
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize(),
            'file_hash' => $hash,
            'engine' => $validated['engine'] ?? config('ocr.engine', 'paddle'),
            'status' => 'pending',
        ]);

        ProcessOcrDocument::dispatch($document->id);
        RealtimeService::resource('ocr', 'uploaded', $document->id);

        return redirect()
            ->route('admin.ocr.show', $document)
            ->with('success', __('admin.ocr.messages.queued'));
    }

    public function show(OcrDocument $ocrDocument): View
    {
        $ocrDocument->load(['fields', 'admin', 'appliedBy']);

        $schema = OcrFormSchema::build($ocrDocument);

        return view('admin.ocr.show', [
            'document' => $ocrDocument,
            'enabled' => (bool) config('ocr.enabled'),
            'schema' => $schema,
            'status' => OcrSystemStatus::snapshot(),
        ]);
    }

    public function file(OcrDocument $ocrDocument)
    {
        abort_unless(Storage::disk('local')->exists($ocrDocument->stored_path), 404);

        return Storage::disk('local')->response($ocrDocument->stored_path);
    }

    public function retry(OcrDocument $ocrDocument): RedirectResponse
    {
        abort_unless(config('ocr.enabled'), 503, __('admin.ocr.messages.disabled'));

        $ocrDocument->update([
            'status' => 'pending',
            'error_message' => null,
        ]);

        ProcessOcrDocument::dispatch($ocrDocument->id);

        return back()->with('success', __('admin.ocr.messages.retried'));
    }

    public function updateFields(Request $request, OcrDocument $ocrDocument): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'fields' => ['nullable', 'array'],
            'fields.*' => ['nullable', 'array'],
            'fields.*.*' => ['nullable'],
        ]);

        $existing = $ocrDocument->fields()->get()->keyBy(
            fn (OcrFieldValue $field): string => $field->section.'|'.$field->field_key,
        );
        $saved = 0;

        foreach ($validated['fields'] ?? [] as $section => $fields) {
            if (! is_array($fields)) {
                continue;
            }

            foreach ($fields as $key => $rawValue) {
                $definition = OcrFormSchema::definition((string) $section, (string) $key);

                if (is_array($rawValue)) {
                    $values = array_values(array_filter(
                        array_map(fn ($value): string => trim((string) $value), $rawValue),
                        fn (string $value): bool => $value !== '',
                    ));

                    $value = ($definition['type'] ?? null) === 'checkboxes'
                        ? ($values === [] ? '' : json_encode($values, JSON_UNESCAPED_UNICODE))
                        : implode(', ', $values);
                } else {
                    $value = trim((string) $rawValue);
                }

                $value = mb_substr($value, 0, 5000);
                $field = $existing->get($section.'|'.$key);

                if ($field === null && $value === '') {
                    continue;
                }

                if ($field === null) {
                    $field = new OcrFieldValue([
                        'ocr_document_id' => $ocrDocument->id,
                        'section' => (string) $section,
                        'field_key' => (string) $key,
                        'label' => $definition['label'] ?? (string) $key,
                    ]);
                }

                $field->fill([
                    'verified_value' => $value,
                    'is_verified' => true,
                    'verified_by_admin_id' => auth('web')->id(),
                    'verified_at' => now(),
                ])->save();

                $saved++;
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'count' => $saved,
                'saved_at' => now()->toIso8601String(),
                'message' => __('admin.ocr.messages.fields_saved'),
            ]);
        }

        return back()->with('success', __('admin.ocr.messages.fields_saved'));
    }

    public function apply(Request $request, OcrDocument $ocrDocument): RedirectResponse
    {
        $validated = $request->validate([
            'profil_ic' => ['required', 'string', 'max:20'],
        ]);

        $ic = preg_replace('/\D/', '', $validated['profil_ic']) ?: $validated['profil_ic'];
        $profil = ProfilAsnaf::where('ic', $ic)->first();

        if (! $profil) {
            return back()->with('error', __('admin.ocr.messages.profile_missing'));
        }

        $fieldModels = $ocrDocument->fields()->get();
        $qualified = $fieldModels->keyBy(
            fn (OcrFieldValue $field): string => $field->section.'.'.$field->field_key,
        );
        $legacy = $fieldModels->keyBy('field_key');

        $get = function (string $section, string $key) use ($qualified, $legacy): ?string {
            $field = $qualified->get($section.'.'.$key) ?? $legacy->get($key);

            return $field?->effectiveValue();
        };

        $map = [
            'pemohon.nama' => 'nama',
            'pemohon.alamat' => 'alamat',
            'pemohon.daerah' => 'daerah',
            'pemohon.poskod' => 'poskod',
            'pemohon.bandar' => 'bandar',
            'pemohon.dun' => 'dun',
            'pemohon.parlimen' => 'parlimen',
            'pemohon.telefon_bimbit' => 'telefon',
            'pemohon.telefon_rumah' => 'no_telefon_rumah',
            'pemohon.kesihatan' => 'kesihatan',
            'pemohon.status_perkahwinan' => 'status_perkahwinan',
            'perubatan.kos_rawatan' => 'kos_sebut_harga_perubatan',
            'pendapatan.pendapatan_diri' => 'pendapatan',
            'pendapatan.pendapatan_pasangan' => 'pendapatan_pasangan',
            'tempat_tinggal.status_rumah' => 'status_rumah',
            'tempat_tinggal.sewa' => 'sewa',
            'perbelanjaan.utiliti' => 'utiliti',
            'perbelanjaan.pengangkutan' => 'pengangkutan_input',
            'perbelanjaan.perubatan' => 'perubatan_input',
        ];

        $numeric = [
            'kos_sebut_harga_perubatan',
            'pendapatan',
            'pendapatan_pasangan',
            'sewa',
            'utiliti',
            'pengangkutan_input',
            'perubatan_input',
        ];

        $data = [];

        foreach ($map as $ocrKey => $profilKey) {
            [$section, $key] = explode('.', $ocrKey, 2);
            $value = $get($section, $key);

            if ($value === null || $value === '') {
                continue;
            }

            $data[$profilKey] = in_array($profilKey, $numeric, true)
                ? (float) preg_replace('/[^0-9.\-]/', '', $value)
                : $value;
        }

        $smoking = $get('pemohon', 'merokok');

        if ($smoking !== null && $smoking !== '') {
            $data['merokok'] = in_array(mb_strtolower(trim($smoking)), ['ya', '1', 'true'], true);
        }

        if (! isset($data['status_rumah'])) {
            $landStatus = $get('perumahan', 'status_tanah');

            if ($landStatus !== null && $landStatus !== '') {
                $data['status_rumah'] = $landStatus;
            }
        }

        if (! isset($data['pendapatan'])) {
            $totalIncome = $get('pendapatan', 'jumlah_pendapatan');

            if ($totalIncome !== null && $totalIncome !== '') {
                $data['pendapatan'] = (float) preg_replace('/[^0-9.\-]/', '', $totalIncome);
            }
        }

        $otherIncomeKeys = ['pendapatan_pencen', 'pendapatan_anak', 'pendapatan_bantuan', 'pendapatan_lain'];
        $otherIncome = 0.0;
        $hasOtherIncome = false;

        foreach ($otherIncomeKeys as $key) {
            $value = $get('pendapatan', $key);

            if ($value !== null && $value !== '') {
                $otherIncome += (float) preg_replace('/[^0-9.\-]/', '', $value);
                $hasOtherIncome = true;
            }
        }

        if ($hasOtherIncome) {
            $data['pendapatan_lain'] = $otherIncome;
        }

        $borang = $profil->borang_data ?? [];
        foreach ($fieldModels as $field) {
            $value = $field->effectiveValue();

            if ($value === null || $value === '') {
                continue;
            }

            $borang[$field->field_key] = $value;
            $borang[$field->section.'.'.$field->field_key] = $value;
        }
        $data['borang_data'] = $borang;

        DB::transaction(function () use ($profil, $data, $ocrDocument) {
            $profil->fill($data);
            HadAlKifayahService::apply($profil);
            $profil->save();

            $ocrDocument->update([
                'applied_to_type' => 'profil_asnaf',
                'applied_to_id' => $profil->id,
                'applied_by_admin_id' => auth('web')->id(),
                'applied_at' => now(),
            ]);
        });

        AuditLogger::applicationUpdated(auth('web')->user(), $profil, $request);

        RealtimeService::profile('updated', $profil->id);
        RealtimeService::dashboard();

        return back()->with('success', __('admin.ocr.messages.applied', ['name' => $profil->nama]));
    }

    public function destroy(OcrDocument $ocrDocument): RedirectResponse
    {
        if (Storage::disk('local')->exists($ocrDocument->stored_path)) {
            Storage::disk('local')->delete($ocrDocument->stored_path);
        }

        $ocrDocument->delete();

        return redirect()
            ->route('admin.ocr.index')
            ->with('success', __('admin.ocr.messages.deleted'));
    }
}
