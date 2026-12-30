<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\Student;
use App\Models\Tutor;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningMaterialDownloadController extends Controller
{
    /**
     * Securely download a private learning material file with tenant and role authorization.
     */
    public function show(Request $request, int $material): StreamedResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $tenantId = $user->tenant_id ?? app(TenantContext::class)->id();

        $record = LearningMaterial::withoutGlobalScopes()
            ->when(! $user->is_super_admin, fn ($query) => $query->where('tenant_id', $tenantId))
            ->findOrFail($material);

        $authorized = $user->is_super_admin || $user->hasRole(['owner', 'admin']);

        if (! $authorized) {
            $tutor = Tutor::withoutGlobalScopes()
                ->where('tenant_id', $record->tenant_id)
                ->where('user_id', $user->id)
                ->first();

            if ($tutor && ($record->tutor_id === $tutor->id || $tutor->classrooms()->whereKey($record->classroom_id)->exists())) {
                $authorized = true;
            }
        }

        if (! $authorized) {
            $student = Student::withoutGlobalScopes()
                ->where('tenant_id', $record->tenant_id)
                ->where('user_id', $user->id)
                ->first();

            if ($student && $student->classrooms()->whereKey($record->classroom_id)->exists()) {
                $authorized = true;
            }
        }

        if (! $authorized) {
            abort(403);
        }

        if (empty($record->file_path) || ! Storage::disk('local')->exists($record->file_path)) {
            abort(404);
        }

        $downloadName = $record->original_filename ?: basename($record->file_path);

        return Storage::disk('local')->download(
            $record->file_path,
            $downloadName,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}
