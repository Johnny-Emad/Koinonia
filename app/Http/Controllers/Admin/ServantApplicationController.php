<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServantApplication;
use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServantApplicationController extends Controller
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    public function index(): View
    {
        $applications = ServantApplication::query()
            ->with(['user', 'decider'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15);

        return view('admin.applications.index', [
            'applications' => $applications,
        ]);
    }

    public function approve(Request $request, ServantApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('services', 'id')->where(function ($query): void {
                    $query->whereIn('slug', ['preparatory', 'secondary']);
                }),
            ],
        ]);

        DB::transaction(function () use ($application, $validated): void {
            $application = ServantApplication::query()->lockForUpdate()->findOrFail($application->getKey());
            $user = User::query()->lockForUpdate()->findOrFail($application->user_id);

            if ($application->status !== 'pending'
                || $user->hasRole('Admin')
                || $user->pending_application_id !== $application->getKey()) {
                throw ValidationException::withMessages([
                    'application' => __('This application is not pending.'),
                ]);
            }

            $application->update([
                'status' => 'approved',
                'decided_by' => auth()->id(),
                'decided_at' => now(),
                'rejection_reason' => null,
            ]);

            $user->update([
                'is_active' => true,
                'account_status' => 'active',
                'pending_application_id' => null,
            ]);
            $user->syncRoles(['Servant']);
            $user->services()->sync($validated['service_ids']);
        });

        // Service grants changed — flush admin dashboard and that servant's cached view.
        $this->dashboardCache->forgetAdminDashboard();
        $this->dashboardCache->forgetServantDashboard($application->user_id);

        return back()->with('success', __('The servant application was approved.'));
    }

    public function reject(Request $request, ServantApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($application, $validated): void {
            $application = ServantApplication::query()->lockForUpdate()->findOrFail($application->getKey());
            $user = User::query()->lockForUpdate()->findOrFail($application->user_id);

            if ($application->status !== 'pending'
                || $user->hasRole('Admin')
                || $user->pending_application_id !== $application->getKey()) {
                throw ValidationException::withMessages([
                    'application' => __('This application is not pending.'),
                ]);
            }

            $application->update([
                'status' => 'rejected',
                'decided_by' => auth()->id(),
                'decided_at' => now(),
                'rejection_reason' => $validated['rejection_reason'] ?? null,
            ]);
            $user->update([
                'is_active' => false,
                'account_status' => 'rejected',
                'pending_application_id' => null,
            ]);
            $user->syncRoles([]);
            $user->services()->detach();
        });

        // Service grants revoked — flush admin dashboard and that servant's cached view.
        $this->dashboardCache->forgetAdminDashboard();
        $this->dashboardCache->forgetServantDashboard($application->user_id);

        return back()->with('success', __('The servant application was rejected.'));
    }
}
