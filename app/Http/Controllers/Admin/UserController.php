<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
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

        return view('admin.users.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($user->hasRole('Admin')) {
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
        });

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('success', __('User account updated successfully.'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->hasRole('Admin')) {
            abort(403);
        }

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
