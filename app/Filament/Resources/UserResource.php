<?php

namespace App\Filament\Resources;

use App\Enums\Role;
use App\Filament\Concerns\RoleAccess;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    use RoleAccess;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?int $navigationSort = 2;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin'];

    public static function form(Form $form): Form
    {
        $roles = collect(Role::cases())->mapWithKeys(fn (Role $role) => [$role->value => $role->label()]);

        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(255),
                Forms\Components\TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true),
                Forms\Components\Select::make('role')->label('Peran')->options($roles)->required()->live(),
                Forms\Components\Select::make('unit_id')->label('Unit (wajib untuk laboran/TU)')->relationship('unit', 'name')->searchable()->preload()
                    ->required(fn (Forms\Get $get) => in_array($get('role'), ['laboran', 'tu'], true)),
                Forms\Components\TextInput::make('identity_number')->label('NIM / NIP')->maxLength(30),
                Forms\Components\TextInput::make('phone')->label('Telepon')->tel()->maxLength(20),
                Forms\Components\TextInput::make('password')->label('Kata sandi')->password()->revealable()
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->required(fn (string $context) => $context === 'create'),
                Forms\Components\DateTimePicker::make('blocked_until')->label('Diblokir sampai')->seconds(false)->timezone('Asia/Jakarta')
                    ->helperText('Diisi otomatis oleh sistem sanksi; kosongkan untuk membuka blokir.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\TextColumn::make('role')->label('Peran')->badge()->formatStateUsing(fn (Role $state) => $state->label()),
                Tables\Columns\TextColumn::make('unit.name')->label('Unit')->placeholder('-'),
                Tables\Columns\TextColumn::make('blocked_until')->label('Diblokir sampai')->dateTime('j M Y H.i', 'Asia/Jakarta')->placeholder('-')->color('danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')->label('Peran')->options(collect(Role::cases())->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
