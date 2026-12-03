<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    public function index(): View
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'phone', 'is_active', 'account_status'])
            ->with('roles:id,name')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', ['users' => $users]);
    }

    public function edit(User $user): View
    {
        if ($user->hasRole('Admin')) {
            abort(403);
        }

        $user->load('services');

        return view('admin.users.edit', [
            'user' => $user,
            'services' => Service::query()
                ->whereIn('slug', ['preparatory', 'secondary'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->hasRole('Admin')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'service_ids' => ['sometimes', 'array', 'min:1'],
            'service_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('services', 'id')->where(fn ($query) => $query
                    ->whereIn('slug', ['preparatory', 'secondary'])),
            ],
        ]);

        if (array_key_exists('service_ids', $validated) && ! $user->hasRole('Servant')) {
            abort(403);
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->phone = $validated['phone'] ?? null;

            if (isset($validated['password'])) {
                $user->password = $validated['password'];
            }

            $user->save();

            if (array_key_exists('service_ids', $validated)) {
                $user->services()->sync($validated['service_ids']);
            }
        });

        if (array_key_exists('service_ids', $validated)) {
            $this->dashboardCache->forgetAdminDashboard();
            $this->dashboardCache->forgetServantDashboard($user->id);
        }

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('success', __('User account updated successfully.'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->hasRole('Admin')) {
            abort(403);
        }

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ((bool) $validated['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => __('Accounts must be reactivated through a new approved application.'),
            ]);
        }

        DB::transaction(function () use ($user): void {
            $user->update([
                'is_active' => false,
                'account_status' => 'deactivated',
            ]);
            $user->services()->detach();
            $user->setRelation('services', collect());
        });

        return back()->with('success', __('User account status updated successfully.'));
    }
}
