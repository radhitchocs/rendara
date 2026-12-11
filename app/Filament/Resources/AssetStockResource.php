<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleAccess;
use App\Filament\Concerns\ScopesToManagedUnit;
use App\Filament\Imports\AssetStockImporter;
use App\Filament\Resources\AssetStockResource\Pages;
use App\Models\AssetStock;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AssetStockResource extends Resource
{
    use RoleAccess;
    use ScopesToManagedUnit;

    protected static ?string $model = AssetStock::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'Ruang & Aset';

    protected static ?string $modelLabel = 'Stok alat';

    protected static ?string $pluralModelLabel = 'Stok alat';

    protected static ?int $navigationSort = 6;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin', 'tu', 'laboran'];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('code')->label('Kode')->required()->maxLength(40)->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('name')->label('Nama alat')->required()->maxLength(255),
                Forms\Components\TextInput::make('category')->label('Kategori')->required()->maxLength(40),
                Forms\Components\Select::make('unit_id')->label('Unit pengelola')->relationship('unit', 'name')->required()->searchable()->preload()
                    ->default(fn () => auth()->user()?->unit_id),
                Forms\Components\Select::make('room_id')->label('Lokasi simpan')->relationship('room', 'name')->searchable()->preload(),
                Forms\Components\TextInput::make('quantity')->label('Jumlah stok')->numeric()->minValue(0)->required(),
                Forms\Components\TextInput::make('unit_label')->label('Satuan')->default('buah')->required()->maxLength(20),
                Forms\Components\Select::make('approval_levels')->label('Tingkat persetujuan')->options([1 => '1 tingkat', 2 => '2 tingkat'])->default(1)->required(),
                Forms\Components\Toggle::make('is_verified')->label('Data sudah diverifikasi'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->fontFamily('mono'),
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable(),
                Tables\Columns\TextColumn::make('quantity')->label('Stok')->numeric()->formatStateUsing(fn ($state, $record) => "{$state} {$record->unit_label}"),
                Tables\Columns\TextColumn::make('unit.name')->label('Pengelola'),
                Tables\Columns\IconColumn::make('is_verified')->label('Terverifikasi')->boolean(),
            ])
            ->headerActions([
                Tables\Actions\ImportAction::make()->label('Import CSV')->importer(AssetStockImporter::class),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssetStocks::route('/'),
            'create' => Pages\CreateAssetStock::route('/create'),
            'edit' => Pages\EditAssetStock::route('/{record}/edit'),
        ];
    }
}
