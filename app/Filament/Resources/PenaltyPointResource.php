<?php

namespace App\Filament\Resources;

use App\Enums\PenaltyReason;
use App\Filament\Concerns\RoleAccess;
use App\Filament\Resources\PenaltyPointResource\Pages;
use App\Models\PenaltyPoint;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Poin sanksi. Keterlambatan & kerusakan dicatat otomatis oleh trigger; tambahan manual bisa di sini. */
class PenaltyPointResource extends Resource
{
    use RoleAccess;

    protected static ?string $model = PenaltyPoint::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationGroup = 'Peminjaman';

    protected static ?string $modelLabel = 'Poin sanksi';

    protected static ?string $pluralModelLabel = 'Poin sanksi';

    protected static ?int $navigationSort = 6;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin', 'tu', 'laboran'];

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('user_id')->label('Peminjam')->relationship('user', 'name', fn ($q) => $q->whereIn('role', ['mahasiswa', 'ormawa', 'dosen']))->searchable()->preload()->required(),
            Forms\Components\Select::make('reason')->label('Alasan')->options(collect(PenaltyReason::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()]))->required(),
            Forms\Components\TextInput::make('points')->label('Poin')->numeric()->minValue(1)->maxValue(10)->required(),
            Forms\Components\Textarea::make('note')->label('Keterangan'),
            Forms\Components\Hidden::make('created_by')->default(fn () => auth()->id()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H.i', 'Asia/Jakarta')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('Peminjam')->searchable(),
                Tables\Columns\TextColumn::make('reason')->label('Alasan')->formatStateUsing(fn (PenaltyReason $state) => $state->label()),
                Tables\Columns\TextColumn::make('points')->label('Poin')->badge()->color('danger'),
                Tables\Columns\TextColumn::make('booking.code')->label('Peminjaman')->fontFamily('mono')->placeholder('-'),
                Tables\Columns\TextColumn::make('note')->label('Keterangan')->limit(40),
                Tables\Columns\TextColumn::make('user.blocked_until')->label('Diblokir sampai')->dateTime('j M Y', 'Asia/Jakarta')->placeholder('-')->color('danger'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPenaltyPoints::route('/'),
            'create' => Pages\CreatePenaltyPoint::route('/create'),
        ];
    }
}
