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
    private const ASSIGNABLE_ROLES = ['Admin', 'Servant'];

    public function index(): View
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'phone', 'is_active'])
            ->with('roles:id,name')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', ['users' => $users]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'user' => new User,
            'roles' => self::ASSIGNABLE_ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
        ]);

        DB::transaction(function () use ($validated): void {
            $role = $validated['role'];
            unset($validated['role']);

            $user = User::create($validated);
            $user->syncRoles([$role]);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('User account created successfully.'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => self::ASSIGNABLE_ROLES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
        ]);

        if (auth()->id() === $user->getKey() && $validated['role'] !== 'Admin') {
            throw ValidationException::withMessages([
                'role' => __('You cannot remove your own Admin role.'),
            ]);
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->phone = $validated['phone'] ?? null;

            if (isset($validated['password'])) {
                $user->password = $validated['password'];
            }

            $user->save();
            $user->syncRoles([$validated['role']]);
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

        if (auth()->id() === $user->getKey() && ! $request->boolean('is_active')) {
            throw ValidationException::withMessages([
                'is_active' => __('You cannot deactivate your own account.'),
            ]);
        }

        $user->update(['is_active' => $validated['is_active']]);

        return back()->with('success', __('User account status updated successfully.'));
    }
}
