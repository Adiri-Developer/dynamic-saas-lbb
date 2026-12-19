<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Plan;
use App\Models\Program;
use App\Models\StudentRegistration;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantPublicController extends Controller
{
    /**
     * Show the public landing page for the active tenant, or SaaS platform landing page if central.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $context = app(TenantContext::class);

        if (! $context->has()) {
            $tenants = Tenant::where('is_active', true)
                ->orderBy('name')
                ->limit(6)
                ->get(['id', 'name', 'slug', 'description', 'logo_path']);

            return Inertia::render('Welcome', [
                'auth' => [
                    'user' => $request->user(),
                ],
                'tenants' => $tenants,
            ]);
        }

        $tenant = $context->get();

        $programs = Program::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'level', 'price']);

        $tutors = Tutor::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'subjects', 'bio']);

        $classrooms = Classroom::where('is_active', true)
            ->with(['program:id,name', 'tutor:id,name', 'schedules' => function ($q) {
                $q->where('is_active', true)->orderBy('day_of_week');
            }])
            ->orderBy('name')
            ->get(['id', 'program_id', 'tutor_id', 'name', 'academic_year', 'room', 'capacity']);

        $template = $tenant->landing_template ?: Tenant::TEMPLATE_CLASSIC;
        $templateMeta = Tenant::LANDING_TEMPLATES[$template] ?? null;
        if (! $templateMeta || ($templateMeta['is_premium'] && ! $tenant->hasFeature(Plan::FEATURE_PREMIUM_TEMPLATES))) {
            $template = Tenant::TEMPLATE_CLASSIC;
        }

        return Inertia::render('Tenant/Landing', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'domain' => $tenant->domain,
                'phone' => $tenant->phone,
                'address' => $tenant->address,
                'description' => $tenant->description,
                'logo_url' => $tenant->logo_url,
                'primary_color' => $tenant->primary_color ?? '#2563eb',
                'landing_template' => $template,
            ],
            'programs' => $programs,
            'tutors' => $tutors,
            'classrooms' => $classrooms,
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
            ],
        ]);
    }

    /**
     * Handle public student registration submission.
     */
    public function storeRegistration(Request $request): RedirectResponse
    {
        $context = app(TenantContext::class);

        if (! $context->has()) {
            abort(404, 'Tenant context not found.');
        }

        $validated = $request->validate([
            'student_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'gender' => ['nullable', 'in:L,P'],
            'school' => ['nullable', 'string', 'max:255'],
            'grade' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $registration = StudentRegistration::create([
            'tenant_id' => $context->id(),
            ...$validated,
            'status' => StudentRegistration::STATUS_NEW,
        ]);

        return back()->with('success', 'Pendaftaran Anda berhasil dikirim! Tim kami akan segera menghubungi Anda melalui WhatsApp.');
    }
}
