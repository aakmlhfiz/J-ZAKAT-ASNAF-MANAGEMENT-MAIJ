<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ProfilAsnaf;
use App\Services\ApprovalService;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\RealtimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PortalApplicationController extends Controller
{
    private const STATUSES = ['draft', 'submitted', 'under_review', 'approved', 'rejected', 'incomplete'];

    public function index(Request $request): View
    {
        $query = Application::query()->with('user');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('application_no', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('ic_no', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $status = $request->query('status');
        if (in_array($status, self::STATUSES, true)) {
            if ($status === 'submitted') {
                $query->whereIn('status', ['submitted', 'under_review']);
            } else {
                $query->where('status', $status);
            }
        } else {
            $status = null;
        }

        $totals = [
            'all' => Application::count(),
            'draft' => Application::where('status', 'draft')->count(),
            'submitted' => Application::whereIn('status', ['submitted', 'under_review'])->count(),
            'approved' => Application::where('status', 'approved')->count(),
            'rejected' => Application::where('status', 'rejected')->count(),
        ];

        return view('admin.portal-applications.index', [
            'items' => $query->latest()->paginate(15)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'totals' => $totals,
        ]);
    }

    public function show(Application $application): View
    {
        $application->load('user');

        if ($application->status === 'submitted') {
            $application->update([
                'status' => 'under_review',
                'reviewed_at' => now(),
                'reviewed_by' => auth('web')->id(),
            ]);

            NotificationService::notifyUsers(
                [$application->user_id],
                'application_under_review_user',
                __('asnaf.notifications.under_review_title'),
                __('asnaf.notifications.under_review_body', ['no' => $application->application_no]),
                'fa-solid fa-magnifying-glass-chart',
                'info',
                route('user.applications.show', $application->id),
            );

            RealtimeService::application('under_review', $application->id, $application->user_id, [
                'status' => 'under_review',
            ]);
        }

        return view('admin.portal-applications.show', [
            'application' => $application,
            'profil' => ProfilAsnaf::where('ic', $application->ic_no)->first(),
        ]);
    }

    public function approve(Application $application, ApprovalService $service)
    {
        if (! in_array($application->status, ['submitted', 'under_review'], true)) {
            return back()->with('error', __('admin.portal_applications.messages.not_reviewable'));
        }

        $profil = ProfilAsnaf::where('ic', $application->ic_no)->first();

        if (! $profil) {
            return back()->with('error', __('admin.portal_applications.messages.profile_missing'));
        }

        $service->approve($profil, auth('web')->id());
        AuditLogger::applicationApproved(auth('web')->user(), $profil, request());

        return redirect()
            ->route('admin.portal-applications.show', $application->id)
            ->with('success', __('admin.portal_applications.messages.approved', ['name' => $profil->nama]));
    }

    public function reject(Request $request, Application $application, ApprovalService $service)
    {
        if (! in_array($application->status, ['submitted', 'under_review'], true)) {
            return back()->with('error', __('admin.portal_applications.messages.not_reviewable'));
        }

        $validated = $request->validate([
            'approval_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $profil = ProfilAsnaf::where('ic', $application->ic_no)->first();

        if (! $profil) {
            return back()->with('error', __('admin.portal_applications.messages.profile_missing'));
        }

        $service->reject($profil, $validated['approval_remarks'] ?? null, auth('web')->id());
        AuditLogger::applicationRejected(
            auth('web')->user(),
            $profil,
            $request,
            $validated['approval_remarks'] ?? null,
        );

        return redirect()
            ->route('admin.portal-applications.show', $application->id)
            ->with('success', __('admin.portal_applications.messages.rejected', ['name' => $profil->nama]));
    }

    public function downloadDocument(Application $application, string $type)
    {
        $column = match ($type) {
            'ic' => 'ic_document',
            'salary' => 'salary_document',
            default => null,
        };

        abort_if($column === null, 404);

        $path = $application->{$column};

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = ($type === 'ic' ? 'IC-' : 'Pendapatan-').$application->ic_no.($extension ? '.'.$extension : '');

        return Storage::disk('local')->download($path, $filename);
    }
}
