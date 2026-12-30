<?php

namespace App\Filament\Resources\Tenants\RelationManagers;

use App\Models\ClassSchedule;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SchedulesRelationManager extends RelationManager
{
    protected static string $relationship = 'schedules';

    protected static ?string $title = 'Jadwal Belajar';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedCalendarDays;

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->schedules()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('classroom_id')
                    ->label('Kelas Belajar')
                    ->options(fn (SchedulesRelationManager $livewire): array => $livewire->getOwnerRecord()->classrooms()->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('day_of_week')
                    ->label('Hari')
                    ->options(ClassSchedule::DAY_LABELS)
                    ->required(),
                TimePicker::make('start_time')
                    ->label('Jam Mulai')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->label('Jam Selesai')
                    ->seconds(false)
                    ->required()
                    ->after('start_time'),
                Select::make('tutor_id')
                    ->label('Tutor / Pengajar (Opsional)')
                    ->options(fn (SchedulesRelationManager $livewire): array => $livewire->getOwnerRecord()->tutors()->where('is_active', true)->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->placeholder('Gunakan tutor utama kelas'),
                TextInput::make('room')
                    ->label('Ruang (Opsional)')
                    ->placeholder('Kosongkan untuk pakai ruang kelas')
                    ->maxLength(100),
                TextInput::make('notes')
                    ->label('Catatan Jadwal')
                    ->placeholder('Contoh: Materi Try Out, Persiapan Kuis')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('day_of_week')
            ->defaultSort('day_of_week')
            ->columns([
                TextColumn::make('classroom.name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('day_of_week')
                    ->label('Hari')
                    ->formatStateUsing(fn (int $state): string => ClassSchedule::DAY_LABELS[$state] ?? '-')
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        6 => 'warning',
                        7 => 'danger',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Jam Mulai')
                    ->time('H:i')
                    ->sortable(),
                TextColumn::make('end_time')
                    ->label('Jam Selesai')
                    ->time('H:i'),
                TextColumn::make('tutor.name')
                    ->label('Tutor Pengajar')
                    ->placeholder(fn ($record) => $record->classroom?->tutor?->name ? $record->classroom->tutor->name.' (Tutor Kelas)' : 'Belum ditentukan')
                    ->sortable(),
                TextColumn::make('room')
                    ->label('Ruangan')
                    ->placeholder(fn ($record) => $record->classroom?->room ?? '-'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('day_of_week')
                    ->label('Hari')
                    ->options(ClassSchedule::DAY_LABELS),
                SelectFilter::make('classroom_id')
                    ->label('Kelas')
                    ->options(fn (SchedulesRelationManager $livewire): array => $livewire->getOwnerRecord()->classrooms()->pluck('name', 'id')->all()),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
