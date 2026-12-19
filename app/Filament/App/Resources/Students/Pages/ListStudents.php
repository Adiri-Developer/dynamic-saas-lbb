<?php

namespace App\Filament\App\Resources\Students\Pages;

use App\Filament\App\Resources\Students\StudentResource;
use App\Services\StudentImportService;
use App\Services\TenantContext;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_template')
                ->label('Template Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (StudentImportService $importService): StreamedResponse {
                    $binary = $importService->generateTemplateXlsx();

                    return response()->streamDownload(function () use ($binary): void {
                        echo $binary;
                    }, 'template-import-siswa.xlsx', [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ]);
                }),
            Action::make('import_students')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->form([
                    FileUpload::make('file')
                        ->label('File Excel (.xlsx) atau CSV (.csv)')
                        ->disk('local')
                        ->directory('imports')
                        ->visibility('private')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'text/csv',
                            'text/plain',
                            'application/csv',
                        ])
                        ->maxSize(5120)
                        ->required(),
                    Toggle::make('update_existing')
                        ->label('Perbarui siswa jika NIS sudah ada')
                        ->default(false),
                ])
                ->action(function (array $data, StudentImportService $importService): void {
                    $tenant = app(TenantContext::class)->get() ?? auth()->user()?->tenant;
                    if (! $tenant) {
                        Notification::make()
                            ->title('Tenant aktif tidak ditemukan.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $relativePath = (string) ($data['file'] ?? '');
                    $disk = Storage::disk('local');
                    $fullPath = $disk->path($relativePath);

                    try {
                        $result = $importService->importFromPath(
                            $tenant,
                            $fullPath,
                            (bool) ($data['update_existing'] ?? false),
                        );

                        $summary = "Ditambah: {$result['created']}, Diperbarui: {$result['updated']}, Dilewati: {$result['skipped']}.";
                        $body = empty($result['errors'])
                            ? $summary
                            : $summary."\n".implode("\n", array_slice($result['errors'], 0, 5));

                        Notification::make()
                            ->title('Import siswa selesai')
                            ->body($body)
                            ->color($result['created'] > 0 || $result['updated'] > 0 ? 'success' : 'warning')
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Import gagal')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        if ($relativePath !== '' && $disk->exists($relativePath)) {
                            $disk->delete($relativePath);
                        }
                    }
                }),
            CreateAction::make(),
        ];
    }
}
