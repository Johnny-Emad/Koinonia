<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::query()
            ->orderBy('name')
            ->paginate(15);

        return view('admin.services.index', ['services' => $services]);
    }

    public function create(): View
    {
        return view('admin.services.create', ['service' => new Service]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('services', 'name')],
            'slug' => ['required', 'string', 'max:255', Rule::unique('services', 'slug')],
        ], [
            'name.unique' => 'اسم الخدمة مستخدم بالفعل.',
            'slug.unique' => 'معرّف الخدمة مستخدم بالفعل.',
        ]);

        Service::create($validated);

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'تم إنشاء الخدمة بنجاح.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.edit', ['service' => $service]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('services', 'name')->ignore($service)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('services', 'slug')->ignore($service)],
        ], [
            'name.unique' => 'اسم الخدمة مستخدم بالفعل.',
            'slug.unique' => 'معرّف الخدمة مستخدم بالفعل.',
        ]);

        $service->update($validated);

        return redirect()
            ->route('admin.services.edit', $service)
            ->with('success', 'تم تحديث الخدمة بنجاح.');
    }
}
