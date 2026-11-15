<?php

namespace App\Filament\Resources\Tenants\Schemas;

use App\Models\Tenant;
use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class TenantInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Lembaga Bimbingan Belajar')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                ImageEntry::make('logo_path')
                                    ->label('Logo Lembaga')
                                    ->disk('public')
                                    ->circular()
                                    ->size(80),
                                TextEntry::make('name')
                                    ->label('Nama Lembaga (LBB)')
                                    ->weight('bold')
                                    ->size('lg'),
                                IconEntry::make('is_active')
                                    ->label('Status Aktif')
                                    ->boolean(),
                            ]),
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('slug')
                                    ->label('Subdomain / Slug')
                                    ->badge()
                                    ->color('info'),
                                TextEntry::make('domain')
                                    ->label('Custom Domain')
                                    ->placeholder('Tidak ada custom domain'),
                                TextEntry::make('phone')
                                    ->label('WhatsApp / Telepon')
                                    ->placeholder('-'),
                                ColorEntry::make('primary_color')
                                    ->label('Warna Branding'),
                            ]),
                        TextEntry::make('address')
                            ->label('Alamat Lembaga')
                            ->placeholder('Belum diatur')
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->label('Deskripsi / Profil Lembaga')
                            ->placeholder('Belum ada deskripsi')
                            ->columnSpanFull(),
                    ]),
                Section::make('Ringkasan Data Akademik')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->schema([
                        Grid::make(6)
                            ->schema([
                                TextEntry::make('tutors_count')
                                    ->label('Total Tentor')
                                    ->state(fn (Tenant $record): int => $record->tutors()->count())
                                    ->badge()
                                    ->color('primary'),
                                TextEntry::make('schedules_count')
                                    ->label('Total Jadwal')
                                    ->state(fn (Tenant $record): int => $record->schedules()->count())
                                    ->badge()
                                    ->color('info'),
                                TextEntry::make('classrooms_count')
                                    ->label('Total Kelas')
                                    ->state(fn (Tenant $record): int => $record->classrooms()->count())
                                    ->badge()
                                    ->color('success'),
                                TextEntry::make('students_count')
                                    ->label('Total Siswa')
                                    ->state(fn (Tenant $record): int => $record->students()->count())
                                    ->badge()
                                    ->color('warning'),
                                TextEntry::make('programs_count')
                                    ->label('Program Belajar')
                                    ->state(fn (Tenant $record): int => $record->programs()->count())
                                    ->badge()
                                    ->color('gray'),
                                TextEntry::make('registrations_count')
                                    ->label('Pendaftar Baru')
                                    ->state(fn (Tenant $record): int => $record->registrations()->count())
                                    ->badge()
                                    ->color('danger'),
                            ]),
                    ]),
            ]);
    }
}
