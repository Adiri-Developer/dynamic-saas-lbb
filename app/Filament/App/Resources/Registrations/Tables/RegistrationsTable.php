<?php

namespace App\Filament\App\Resources\Registrations\Tables;

use App\Models\StudentRegistration;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RegistrationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student_name')
                    ->label('Nama Calon Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('program.name')
                    ->label('Program Pilihan')
                    ->searchable()
                    ->placeholder('Belum memilih')
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->searchable(),
                TextColumn::make('school')
                    ->label('Sekolah')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('grade')
                    ->label('Kelas')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        StudentRegistration::STATUS_NEW => 'warning',
                        StudentRegistration::STATUS_CONTACTED => 'info',
                        StudentRegistration::STATUS_REGISTERED => 'success',
                        StudentRegistration::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => StudentRegistration::STATUS_LABELS[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Tgl Mendaftar')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(StudentRegistration::STATUS_LABELS),
                SelectFilter::make('program_id')
                    ->label('Program')
                    ->relationship('program', 'name'),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WA')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(function (StudentRegistration $record): string {
                        $clean = preg_replace('/[^0-9]/', '', $record->phone);
                        if (str_starts_with($clean, '0')) {
                            $clean = '62'.substr($clean, 1);
                        }
                        $msg = rawurlencode("Halo {$record->student_name}, kami dari tim pendaftaran LBB ingin mengonfirmasi pendaftaran Anda.");

                        return "https://wa.me/{$clean}?text={$msg}";
                    })
                    ->openUrlInNewTab(),
                Action::make('convert_to_student')
                    ->label('Jadikan Siswa')
                    ->icon('heroicon-o-academic-cap')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Konversi Menjadi Siswa Resmi')
                    ->modalDescription('Data calon siswa ini akan disalin ke daftar Siswa aktif dan status pendaftaran menjadi Terdaftar.')
                    ->visible(fn (StudentRegistration $record): bool => $record->status !== StudentRegistration::STATUS_REGISTERED)
                    ->action(function (StudentRegistration $record): void {
                        $record->convertToStudent();
                        Notification::make()
                            ->title('Berhasil dikonversi menjadi siswa!')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
