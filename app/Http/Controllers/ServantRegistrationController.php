<?php

namespace App\Http\Controllers;

use App\Models\ServantApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServantRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated): void {
            $existing = User::query()
                ->where('email', $validated['email'])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (in_array($existing->account_status, ['pending', 'active'], true)
                    || $existing->hasRole('Admin')) {
                    throw ValidationException::withMessages([
                        'email' => __('This account cannot submit another application.'),
                    ]);
                }

                if ($existing->pending_application_id) {
                    throw ValidationException::withMessages([
                        'email' => __('You already have a pending application.'),
                    ]);
                }

                $existing->name = $validated['name'];
                $existing->phone = $validated['phone'] ?? null;
                $existing->password = $validated['password'];
                $existing->is_active = false;
                $existing->account_status = 'pending';
                $existing->save();
                $existing->syncRoles([]);
                $existing->services()->detach();

                $application = ServantApplication::create([
                    'user_id' => $existing->getKey(),
                    'status' => 'pending',
                ]);
            } else {
                $existing = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => $validated['password'],
                    'is_active' => false,
                    'account_status' => 'pending',
                ]);

                $application = ServantApplication::create([
                    'user_id' => $existing->getKey(),
                    'status' => 'pending',
                ]);
            }

            $existing->update(['pending_application_id' => $application->getKey()]);
        });

        return redirect()
            ->route('login')
            ->with('status', __('Your registration request has been submitted and is awaiting approval.'));
    }
}
