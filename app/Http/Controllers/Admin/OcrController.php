<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessOcrDocument;
use App\Models\OcrDocument;
use App\Models\ProfilAsnaf;
use App\Services\AuditLogger;
use App\Services\HadAlKifayahService;
use App\Services\RealtimeService;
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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('ocr.enabled'), 503, __('admin.ocr.messages.disabled'));

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.(int) config('ocr.max_upload_kb', 10240)],
        ]);

        $file = $validated['file'];
        $path = $file->store('ocr', 'local');

        $document = OcrDocument::create([
            'admin_id' => auth('web')->id(),
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize(),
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

        return view('admin.ocr.show', [
            'document' => $ocrDocument,
            'enabled' => (bool) config('ocr.enabled'),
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

    public function updateFields(Request $request, OcrDocument $ocrDocument): RedirectResponse
    {
        $validated = $request->validate([
            'fields' => ['required', 'array'],
            'fields.*.id' => ['required', 'integer'],
            'fields.*.verified_value' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($validated['fields'] as $row) {
            $field = $ocrDocument->fields()->whereKey($row['id'])->first();

            if (! $field) {
                continue;
            }

            $field->update([
                'verified_value' => $row['verified_value'] ?? null,
                'is_verified' => true,
                'verified_by_admin_id' => auth('web')->id(),
                'verified_at' => now(),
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

        $fields = $ocrDocument->fields()
            ->get()
            ->mapWithKeys(fn ($field) => [$field->field_key => $field->effectiveValue()]);

        $map = [
            'nama' => 'nama',
            'alamat' => 'alamat',
            'daerah' => 'daerah',
            'poskod' => 'poskod',
            'bandar' => 'bandar',
            'dun' => 'dun',
            'parlimen' => 'parlimen',
            'telefon_bimbit' => 'telefon',
            'telefon_rumah' => 'no_telefon_rumah',
            'kos_rawatan' => 'kos_sebut_harga_perubatan',
            'pendapatan_diri' => 'pendapatan',
            'pendapatan_pasangan' => 'pendapatan_pasangan',
            'sewa' => 'sewa',
            'utiliti' => 'utiliti',
            'pengangkutan' => 'pengangkutan_input',
            'perubatan' => 'perubatan_input',
        ];

        $data = [];

        foreach ($map as $ocrKey => $profilKey) {
            $value = $fields->get($ocrKey);

            if ($value === null || $value === '') {
                continue;
            }

            $data[$profilKey] = in_array($profilKey, [
                'kos_sebut_harga_perubatan',
                'pendapatan',
                'pendapatan_pasangan',
                'sewa',
                'utiliti',
                'pengangkutan_input',
                'perubatan_input',
            ], true)
                ? (float) preg_replace('/[^0-9.\-]/', '', (string) $value)
                : $value;
        }

        if (! isset($data['pendapatan'])) {
            $totalIncome = $fields->get('jumlah_pendapatan');

            if ($totalIncome !== null && $totalIncome !== '') {
                $data['pendapatan'] = (float) preg_replace('/[^0-9.\-]/', '', (string) $totalIncome);
            }
        }

        $otherIncomeKeys = ['pendapatan_pencen', 'pendapatan_anak', 'pendapatan_bantuan', 'pendapatan_lain'];
        $otherIncome = 0.0;
        $hasOtherIncome = false;

        foreach ($otherIncomeKeys as $key) {
            $value = $fields->get($key);

            if ($value !== null && $value !== '') {
                $otherIncome += (float) preg_replace('/[^0-9.\-]/', '', (string) $value);
                $hasOtherIncome = true;
            }
        }

        if ($hasOtherIncome) {
            $data['pendapatan_lain'] = $otherIncome;
        }

        $borang = $profil->borang_data ?? [];
        foreach ($fields as $key => $value) {
            if ($value !== null && $value !== '') {
                $borang[$key] = $value;
            }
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
