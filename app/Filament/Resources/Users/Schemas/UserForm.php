<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

final class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun & Identitas')
                    ->description('Data identitas utama pengguna LENTERA (Admin Akademik, Dosen/Instruktur, dan Taruna).')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->columnSpanFull()
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Lengkap')
                                    ->maxLength(255)
                                    ->required()
                                    ->placeholder('contoh: Capt. Ahmad Fauzan, M.Mar.'),
                                TextInput::make('email')
                                    ->label('Alamat Email')
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->email()
                                    ->required()
                                    ->placeholder('contoh: nama@lentera.com'),
                                TextInput::make('identity_number')
                                    ->label('NIT / NRP / NIP')
                                    ->maxLength(50)
                                    ->unique(ignoreRecord: true)
                                    ->placeholder('contoh: 2026.DKP.001 atau 198501012010121001'),
                                TextInput::make('phone')
                                    ->label('Nomor Telepon / WhatsApp')
                                    ->tel()
                                    ->maxLength(30)
                                    ->placeholder('contoh: 081234567890'),
                                TextInput::make('rank_or_unit')
                                    ->label('Pangkat / Jabatan / Unit Kerja')
                                    ->maxLength(120)
                                    ->placeholder('contoh: Instruktur Nautika atau Taruna Angkatan XI')
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Section::make('Hak Akses & Keamanan')
                    ->description('Atur peran pengguna dan kata sandi akses portal.')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->columnSpanFull()
                            ->schema([
                                Select::make('roles')
                                    ->label('Peran Pengguna (Role)')
                                    ->relationship('roles', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->getOptionLabelFromRecordUsing(
                                        fn (Role $record): string => UserRole::tryFrom($record->name)?->getLabel() ?? Str::headline($record->name)
                                    )
                                    ->helperText('Menentukan akses panel Admin, Dosen, atau Taruna.'),
                                TextInput::make('password')
                                    ->label('Kata Sandi')
                                    ->password()
                                    ->required(fn ($livewire): bool => $livewire instanceof CreateUser)
                                    ->revealable(filament()->arePasswordsRevealable())
                                    ->rule(Password::default())
                                    ->autocomplete('new-password')
                                    ->dehydrated(fn ($state): bool => filled($state))
                                    ->dehydrateStateUsing(fn ($state): string => Hash::make($state))
                                    ->helperText(fn ($livewire): ?string => $livewire instanceof CreateUser
                                        ? null
                                        : 'Kosongkan jika tidak ingin mengubah kata sandi.'),
                            ]),
                    ]),
            ]);
    }
}
