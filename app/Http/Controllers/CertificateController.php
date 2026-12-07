<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\TrainingModule;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CertificateController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view certificates')->only('index');
    }

    /**
     * The signed-in user's own certificates.
     */
    public function index(Request $request)
    {
        $query = Certificate::with(['module', 'user'])
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($search = $request->get('search')) {
            $query->whereHas('module', function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%");
            });
        }

        $certificates = $query->paginate(10)->appends(['search' => $search]);

        return view('certificates.index', compact('certificates'));
    }

    /**
     * Certificate management: admins see learner certificates, while
     * instructors see certificates they issued or for modules they own.
     */
    public function adminIndex(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        $query = Certificate::with(['module', 'user.department', 'issuer'])->latest();

        if ($isAdmin) {
            $query->whereHas('user', fn ($q) => $q->role('learner'));
        } else {
            $query->where(function ($q) use ($user) {
                $q->where('issued_by', $user->id)
                    ->orWhereHas('module', function ($sub) use ($user) {
                        $sub->where('created_by', $user->id);
                    });
            });
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'module_id' => ['nullable', 'integer', 'exists:training_modules,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        if ($search = $filters['search'] ?? null) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })->orWhereHas('module', function ($mq) use ($search) {
                    $mq->where('title', 'like', "%{$search}%");
                });
            });
        }

        if ($isAdmin) {
            $query->when($filters['module_id'] ?? null, fn ($q, $moduleId) => $q->where('training_module_id', $moduleId))
                ->when($filters['department_id'] ?? null, fn ($q, $departmentId) => $q->whereHas('user', fn ($uq) => $uq->where('department_id', $departmentId)))
                ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('issued_at', '>=', $date))
                ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('issued_at', '<=', $date));
        }

        $certificates = $query->paginate(20)->appends($filters);
        $modules = $isAdmin ? TrainingModule::orderBy('title')->get(['id', 'title']) : collect();
        $departments = $isAdmin ? \App\Models\Department::orderBy('name')->get(['id', 'name']) : collect();

        return view('certificates.admin', compact('certificates', 'isAdmin', 'modules', 'departments', 'filters'));
    }

    /**
     * Issue a certificate manually. The expiry date is optional — an empty
     * value means the certificate never expires.
     */
    public function issue(Request $request, User $user, TrainingModule $module)
    {
        $data = $request->validate([
            'valid_until' => ['nullable', 'date', 'after:today'],
        ], [
            'valid_until.after' => 'The expiry date must be in the future.',
        ]);

        $cycleNumber = (int) (\App\Models\AssignedModule::where('user_id', $user->id)
            ->where('training_module_id', $module->id)
            ->value('cycle_number') ?? 1);

        $existing = Certificate::where('user_id', $user->id)
            ->where('training_module_id', $module->id)
            ->where('cycle_number', $cycleNumber)
            ->whereNull('revoked_at')
            ->first();

        if ($existing) {
            return redirect()->back()->with('status', 'Certificate already issued for this course cycle.');
        }

        app(CertificateService::class)->issue(
            $user,
            $module,
            $request->user()->id,
            filled($data['valid_until'] ?? null) ? Carbon::parse($data['valid_until']) : null,
        );

        return redirect()->back()->with('status', 'Certificate issued successfully.');
    }

    public function download(Request $request, Certificate $certificate)
    {
        abort_unless(
            $certificate->user_id === $request->user()->id || $request->user()->can('issue certificates'),
            403
        );
        abort_if($certificate->isRevoked(), 410, 'This certificate has been revoked.');

        if (! Storage::disk('public')->exists($certificate->file_path)) {
            app(CertificateService::class)->generatePdf($certificate);
        }

        $filename = "Certificate-{$certificate->certificate_number}.pdf";

        return Storage::disk('public')->download($certificate->file_path, $filename);
    }

    /**
     * Show the PDF inline in a new browser tab instead of downloading it.
     */
    public function view(Request $request, Certificate $certificate)
    {
        abort_unless(
            $certificate->user_id === $request->user()->id || $request->user()->can('issue certificates'),
            403
        );
        abort_if($certificate->isRevoked(), 410, 'This certificate has been revoked.');

        if (! Storage::disk('public')->exists($certificate->file_path)) {
            app(CertificateService::class)->generatePdf($certificate);
        }

        return response()->file(Storage::disk('public')->path($certificate->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Certificate-' . $certificate->certificate_number . '.pdf"',
        ]);
    }

    /**
     * Revoke a certificate: record revocation metadata and remove the PDF
     * while preserving the audit record for public verification.
     */
    public function destroy(Request $request, Certificate $certificate)
    {
        if (! $request->user()->hasRole('admin') && $certificate->issued_by !== $request->user()->id) {
            abort(403);
        }

        if ($certificate->isRevoked()) {
            return redirect()->back()->with('status', 'Certificate is already revoked.');
        }

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($certificate->file_path && Storage::disk('public')->exists($certificate->file_path)) {
            Storage::disk('public')->delete($certificate->file_path);
        }

        $certificate->update([
            'revoked_at' => now(),
            'revoked_by' => $request->user()->id,
            'revocation_reason' => $data['reason'] ?? null,
        ]);

        app(\App\Services\NotificationService::class)->certificateRevoked($certificate);

        return redirect()->back()->with('status', 'Certificate revoked successfully.');
    }
}
