<?php

namespace App\Filament\Resources;

use App\Enums\Role;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Master & Pelanggan';

    protected static ?string $navigationLabel = 'Pengguna Sistem';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna Sistem';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Akun Pengguna')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Alamat Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),

                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create'),

                        Select::make('role')
                            ->label('Peran / Hak Akses')
                            ->options([
                                Role::Admin->value => 'Admin (Akses Penuh)',
                                Role::Staff->value => 'Staff (Operasional Rendara)',
                                Role::Partner->value => 'Staff Mitra (Operasional Mitra)',
                            ])
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($state !== Role::Partner->value) {
                                    $set('partner_id', null);
                                }
                            })
                            ->required(),

                        Select::make('partner_id')
                            ->label('Mitra Rental')
                            ->relationship('partner', 'name')
                            ->searchable()
                            ->preload()
                            ->required(fn ($get) => $get('role') === Role::Partner->value)
                            ->visible(fn ($get) => $get('role') === Role::Partner->value),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof Role ? $state->label() : Role::from($state)->label())
                    ->color(fn ($state) => $state instanceof Role ? $state->color() : Role::from($state)->color())
                    ->sortable(),

                TextColumn::make('partner.name')
                    ->label('Mitra')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
