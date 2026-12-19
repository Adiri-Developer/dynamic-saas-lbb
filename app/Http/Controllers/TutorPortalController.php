<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\LearningMaterial;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TutorPortalController extends Controller
{
    /**
     * Display the tutor portal dashboard.
     */
    public function index(Request $request): Response
    {
        $tenant = $this->resolveTenant($request);
        $tutor = $this->resolveTutor($request, $tenant);

        if (! $tutor || ! $tenant) {
            return Inertia::render('Portal/Tutor/Dashboard', [
                'tutor' => null,
                'classrooms' => [],
                'sessions' => [],
                'grades' => [],
                'materials' => [],
            ]);
        }

        $classrooms = Classroom::withoutGlobalScopes()
            ->with([
                'program:id,name',
                'students' => fn ($query) => $query->where('students.status', 'active')->orderBy('name'),
                'schedules' => fn ($query) => $query->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            ])
            ->where('tenant_id', $tenant->id)
            ->where('tutor_id', $tutor->id)
            ->orderBy('name')
            ->get()
            ->map(fn (Classroom $classroom) => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'room' => $classroom->room,
                'program_name' => $classroom->program?->name,
                'students' => $classroom->students->map(fn (Student $student) => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'nis' => $student->nis,
                ])->values(),
                'schedules' => $classroom->schedules->map(fn ($schedule) => [
                    'id' => $schedule->id,
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'room' => $schedule->room ?? $classroom->room,
                ])->values(),
            ])
            ->values();

        $classroomIds = $classrooms->pluck('id')->all();

        $sessions = ClassSession::withoutGlobalScopes()
            ->with([
                'classroom:id,name',
                'attendances.student:id,name,nis',
            ])
            ->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($tutor, $classroomIds): void {
                $query->where('tutor_id', $tutor->id);
                if (! empty($classroomIds)) {
                    $query->orWhereIn('classroom_id', $classroomIds);
                }
            })
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (ClassSession $session) => [
                'id' => $session->id,
                'classroom_id' => $session->classroom_id,
                'classroom_name' => $session->classroom?->name,
                'session_date' => $session->session_date?->format('Y-m-d'),
                'start_time' => $session->start_time,
                'end_time' => $session->end_time,
                'topic' => $session->topic,
                'notes' => $session->notes,
                'tutor_status' => $session->tutor_status,
                'status' => $session->status,
                'attendances' => $session->attendances->map(fn (StudentAttendance $attendance) => [
                    'student_id' => $attendance->student_id,
                    'student_name' => $attendance->student?->name,
                    'student_nis' => $attendance->student?->nis,
                    'status' => $attendance->status,
                    'notes' => $attendance->notes ?? '',
                ])->values(),
            ])
            ->values();

        $grades = empty($classroomIds)
            ? collect()
            : StudentGrade::withoutGlobalScopes()
                ->with(['student:id,name', 'classroom:id,name'])
                ->where('tenant_id', $tenant->id)
                ->whereIn('classroom_id', $classroomIds)
                ->orderByDesc('assessed_at')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(fn (StudentGrade $grade) => [
                    'id' => $grade->id,
                    'student_id' => $grade->student_id,
                    'student_name' => $grade->student?->name,
                    'classroom_id' => $grade->classroom_id,
                    'classroom_name' => $grade->classroom?->name,
                    'subject' => $grade->subject,
                    'assessment_title' => $grade->assessment_title,
                    'assessment_type' => $grade->assessment_type,
                    'assessment_type_label' => StudentGrade::TYPE_LABELS[$grade->assessment_type] ?? $grade->assessment_type,
                    'score' => (float) $grade->score,
                    'max_score' => (float) $grade->max_score,
                    'assessed_at' => $grade->assessed_at?->format('Y-m-d'),
                    'notes' => $grade->notes,
                ])
                ->values();

        $materials = empty($classroomIds)
            ? collect()
            : LearningMaterial::withoutGlobalScopes()
                ->with(['classroom:id,name'])
                ->where('tenant_id', $tenant->id)
                ->whereIn('classroom_id', $classroomIds)
                ->latest()
                ->get()
                ->map(fn (LearningMaterial $material) => [
                    'id' => $material->id,
                    'classroom_id' => $material->classroom_id,
                    'classroom_name' => $material->classroom?->name,
                    'title' => $material->title,
                    'description' => $material->description,
                    'original_filename' => $material->original_filename,
                    'download_url' => $material->file_path ? route('portal.materials.download', $material->id) : null,
                    'external_url' => $material->external_url,
                    'created_at' => $material->created_at?->format('Y-m-d'),
                ])
                ->values();

        return Inertia::render('Portal/Tutor/Dashboard', [
            'tutor' => [
                'id' => $tutor->id,
                'name' => $tutor->name,
                'subjects' => $tutor->subjects,
            ],
            'classrooms' => $classrooms,
            'sessions' => $sessions,
            'grades' => $grades,
            'materials' => $materials,
        ]);
    }

    /**
     * Create a new teaching session for one of the tutor's classrooms and sync enrolled students.
     */
    public function storeSession(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);
        $tutor = $this->resolveTutor($request, $tenant);

        if (! $tutor || ! $tenant) {
            abort(403);
        }

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer'],
            'session_date' => ['required', 'date'],
            'start_time' => ['nullable', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'topic' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $classroom = Classroom::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('tutor_id', $tutor->id)
            ->findOrFail($validated['classroom_id']);

        $session = ClassSession::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'session_date' => $validated['session_date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'topic' => $validated['topic'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);

        $session->syncStudentAttendances();

        return back()->with('status', 'Sesi mengajar berhasil dibuat. Silakan isi absensi siswa.');
    }

    /**
     * Update student attendance entries and session notes for a tutor's session.
     */
    public function saveAttendance(Request $request, int $session): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);
        $tutor = $this->resolveTutor($request, $tenant);

        if (! $tutor || ! $tenant) {
            abort(403);
        }

        $record = ClassSession::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($tutor): void {
                $query->where('tutor_id', $tutor->id)
                    ->orWhereHas('classroom', fn ($q) => $q->where('tutor_id', $tutor->id));
            })
            ->findOrFail($session);

        $validated = $request->validate([
            'tutor_status' => ['nullable', 'in:scheduled,present,absent,substitute,cancelled'],
            'topic' => ['nullable', 'string', 'max:255'],
            'attendances' => ['required', 'array'],
            'attendances.*.student_id' => ['required', 'integer'],
            'attendances.*.status' => ['required', 'in:present,excused,sick,absent'],
            'attendances.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['tutor_status']) || array_key_exists('topic', $validated)) {
            $record->update(array_filter([
                'tutor_status' => $validated['tutor_status'] ?? $record->tutor_status,
                'topic' => $validated['topic'] ?? $record->topic,
                'status' => ClassSession::STATUS_COMPLETED,
            ], fn ($v) => $v !== null));
        }

        $validStudentIds = Student::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', collect($validated['attendances'])->pluck('student_id'))
            ->pluck('id')
            ->all();

        foreach ($validated['attendances'] as $row) {
            if (! in_array((int) $row['student_id'], $validStudentIds, true)) {
                continue;
            }

            StudentAttendance::withoutGlobalScopes()->updateOrCreate(
                [
                    'class_session_id' => $record->id,
                    'student_id' => (int) $row['student_id'],
                ],
                [
                    'tenant_id' => $tenant->id,
                    'status' => $row['status'],
                    'notes' => $row['notes'] ?? null,
                ],
            );
        }

        return back()->with('status', 'Absensi sesi berhasil disimpan.');
    }

    /**
     * Store a new student grade entry for a classroom taught by the tutor.
     */
    public function storeGrade(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);
        $tutor = $this->resolveTutor($request, $tenant);

        if (! $tutor || ! $tenant) {
            abort(403);
        }

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'subject' => ['required', 'string', 'max:120'],
            'assessment_title' => ['required', 'string', 'max:255'],
            'assessment_type' => ['required', 'in:quiz,assignment,exam,tryout'],
            'score' => ['required', 'numeric', 'min:0'],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'assessed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((float) $validated['score'] > (float) $validated['max_score']) {
            return back()->withErrors(['score' => 'Nilai tidak boleh melebihi skor maksimal.']);
        }

        $classroom = Classroom::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('tutor_id', $tutor->id)
            ->findOrFail($validated['classroom_id']);

        $student = $classroom->students()
            ->where('students.tenant_id', $tenant->id)
            ->where('students.id', $validated['student_id'])
            ->firstOrFail();

        StudentGrade::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'classroom_id' => $classroom->id,
            'student_id' => $student->id,
            'tutor_id' => $tutor->id,
            'subject' => $validated['subject'],
            'assessment_title' => $validated['assessment_title'],
            'assessment_type' => $validated['assessment_type'],
            'score' => $validated['score'],
            'max_score' => $validated['max_score'],
            'assessed_at' => $validated['assessed_at'] ?? now()->toDateString(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('status', 'Nilai siswa berhasil disimpan.');
    }

    /**
     * Delete a grade record created by the tutor.
     */
    public function destroyGrade(Request $request, int $grade): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);
        $tutor = $this->resolveTutor($request, $tenant);

        if (! $tutor || ! $tenant) {
            abort(403);
        }

        $record = StudentGrade::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($tutor): void {
                $query->where('tutor_id', $tutor->id)
                    ->orWhereHas('classroom', fn ($q) => $q->where('tutor_id', $tutor->id));
            })
            ->findOrFail($grade);

        $record->delete();

        return back()->with('status', 'Nilai siswa berhasil dihapus.');
    }

    /**
     * Upload a learning material file or link for a classroom taught by the tutor.
     */
    public function storeMaterial(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);
        $tutor = $this->resolveTutor($request, $tenant);

        if (! $tutor || ! $tenant) {
            abort(403);
        }

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp', 'max:10240'],
            'external_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        if (! $request->hasFile('file') && empty($validated['external_url'])) {
            return back()->withErrors(['file' => 'Unggah file materi atau isi tautan eksternal.']);
        }

        $classroom = Classroom::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('tutor_id', $tutor->id)
            ->findOrFail($validated['classroom_id']);

        $filePath = null;
        $originalFilename = null;

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $filePath = $uploaded->store('materials', 'local');
            $originalFilename = $uploaded->getClientOriginalName();
        }

        LearningMaterial::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $filePath,
            'original_filename' => $originalFilename,
            'external_url' => $validated['external_url'] ?? null,
        ]);

        return back()->with('status', 'Materi pembelajaran berhasil diunggah.');
    }

    /**
     * Delete a learning material uploaded by the tutor.
     */
    public function destroyMaterial(Request $request, int $material): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);
        $tutor = $this->resolveTutor($request, $tenant);

        if (! $tutor || ! $tenant) {
            abort(403);
        }

        $record = LearningMaterial::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($tutor): void {
                $query->where('tutor_id', $tutor->id)
                    ->orWhereHas('classroom', fn ($q) => $q->where('tutor_id', $tutor->id));
            })
            ->findOrFail($material);

        if ($record->file_path && Storage::disk('local')->exists($record->file_path)) {
            Storage::disk('local')->delete($record->file_path);
        }

        $record->delete();

        return back()->with('status', 'Materi berhasil dihapus.');
    }

    private function resolveTenant(Request $request): ?Tenant
    {
        return app(TenantContext::class)->get() ?? $request->user()?->tenant;
    }

    private function resolveTutor(Request $request, ?Tenant $tenant): ?Tutor
    {
        $user = $request->user();
        if (! $user || ! $tenant) {
            return null;
        }

        return Tutor::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->first();
    }
}
