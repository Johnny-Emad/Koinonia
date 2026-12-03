<?php

namespace App\Http\Controllers;

use App\Models\ServantApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/\A(?=.*\p{Arabic})(?=.*\p{L})(?!.*[\p{N}\p{P}\p{S}\p{C}])[\p{Arabic}\p{M}\x{0640}]+(?: [\p{Arabic}\p{M}\x{0640}]+)*\z/u',
            ],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'current_password' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.regex' => 'يجب كتابة الاسم باللغة العربية.',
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

                if (! in_array($existing->account_status, ['rejected', 'deactivated'], true)
                    || ! Hash::check($validated['current_password'] ?? '', $existing->password)) {
                    throw ValidationException::withMessages([
                        'current_password' => __('The existing account password is incorrect.'),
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
