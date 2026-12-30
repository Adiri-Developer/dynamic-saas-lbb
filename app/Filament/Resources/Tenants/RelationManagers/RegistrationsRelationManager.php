<?php

namespace App\Filament\Resources\Tenants\RelationManagers;

use App\Models\StudentRegistration;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Pendaftaran Siswa';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedClipboardDocumentList;

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->registrations()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('student_name')
                    ->label('Nama Lengkap Calon Siswa')
                    ->placeholder('Contoh: Ahmad Rizky')
                    ->required()
                    ->maxLength(255),
                Select::make('program_id')
                    ->label('Pilihan Program')
                    ->options(fn (RegistrationsRelationManager $livewire): array => $livewire->getOwnerRecord()->programs()->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                Select::make('status')
                    ->label('Status Pendaftaran')
                    ->options(StudentRegistration::STATUS_LABELS)
                    ->default(StudentRegistration::STATUS_NEW)
                    ->required(),
                TextInput::make('phone')
                    ->label('Nomor WhatsApp / HP Siswa')
                    ->tel()
                    ->required()
                    ->maxLength(50),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
                Select::make('gender')
                    ->label('Jenis Kelamin')
                    ->options([
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                    ]),
                TextInput::make('school')
                    ->label('Asal Sekolah')
                    ->placeholder('Contoh: SMAN 1 Kota')
                    ->maxLength(255),
                TextInput::make('grade')
                    ->label('Kelas')
                    ->placeholder('Contoh: 12 SMA')
                    ->maxLength(50),
                TextInput::make('parent_name')
                    ->label('Nama Orang Tua / Wali')
                    ->maxLength(255),
                TextInput::make('parent_phone')
                    ->label('Nomor WhatsApp Orang Tua')
                    ->tel()
                    ->maxLength(50),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(2)
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Catatan Pendaftar')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('student_name')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('student_name')
                    ->label('Nama Calon Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('program.name')
                    ->label('Program Diminati')
                    ->placeholder('-')
                    ->badge()
                    ->color('info'),
                TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->searchable(),
                TextColumn::make('school')
                    ->label('Asal Sekolah')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('grade')
                    ->label('Kelas')
                    ->placeholder('-'),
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
                    ->formatStateUsing(fn (string $state): string => StudentRegistration::STATUS_LABELS[$state] ?? $state),
                TextColumn::make('created_at')
                    ->label('Tanggal Daftar')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pendaftaran')
                    ->options(StudentRegistration::STATUS_LABELS),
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
