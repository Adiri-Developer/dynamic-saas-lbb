<?php

namespace App\Filament\App\Resources\ClassSessions\RelationManagers;

use App\Models\ClassSession;
use App\Models\StudentAttendance;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;

class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    protected static ?string $title = 'Absensi Siswa';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Siswa')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('status')
                    ->label('Status Kehadiran')
                    ->options(StudentAttendance::STATUS_LABELS)
                    ->default(StudentAttendance::STATUS_PRESENT)
                    ->required(),
                TextInput::make('notes')
                    ->label('Keterangan')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('student'))
            ->columns([
                TextColumn::make('student.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->placeholder('-'),
                SelectColumn::make('status')
                    ->label('Kehadiran')
                    ->options(StudentAttendance::STATUS_LABELS)
                    ->selectablePlaceholder(false),
                TextInputColumn::make('notes')
                    ->label('Keterangan'),
            ])
            ->headerActions([
                Action::make('sync_classroom_students')
                    ->label('Muat Siswa Kelas')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(function (): void {
                        /** @var ClassSession $session */
                        $session = $this->getOwnerRecord();
                        $created = $session->syncStudentAttendances();

                        Notification::make()
                            ->title("{$created} siswa baru ditambahkan ke absensi.")
                            ->success()
                            ->send();
                    }),
                CreateAction::make()
                    ->label('Tambah Siswa')
                    ->mutateDataUsing(function (array $data): array {
                        /** @var ClassSession $session */
                        $session = $this->getOwnerRecord();
                        $data['tenant_id'] = $session->tenant_id;

                        return $data;
                    }),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
