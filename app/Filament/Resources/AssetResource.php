<?php

namespace App\Filament\Resources;

use App\Enums\AssetStatus;
use App\Filament\Concerns\RoleAccess;
use App\Filament\Concerns\ScopesToManagedUnit;
use App\Filament\Imports\AssetImporter;
use App\Filament\Resources\AssetResource\Pages;
use App\Models\Asset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AssetResource extends Resource
{
    use RoleAccess;
    use ScopesToManagedUnit;

    protected static ?string $model = Asset::class;

    protected static ?string $navigationIcon = 'heroicon-o-video-camera';

    protected static ?string $navigationGroup = 'Ruang & Aset';

    protected static ?string $modelLabel = 'Aset (nomor seri)';

    protected static ?string $pluralModelLabel = 'Aset';

    protected static ?int $navigationSort = 5;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin', 'tu', 'laboran'];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('code')->label('Kode inventaris')->required()->maxLength(40)->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('name')->label('Nama alat')->required()->maxLength(255),
                Forms\Components\TextInput::make('category')->label('Kategori')->required()->maxLength(40)->datalist(['Proyektor', 'Kamera', 'Laptop', 'Audio', 'VR', 'Tablet']),
                Forms\Components\TextInput::make('brand')->label('Merek')->maxLength(60),
                Forms\Components\TextInput::make('serial_number')->label('Nomor seri')->maxLength(80),
                Forms\Components\Select::make('unit_id')->label('Unit pengelola')->relationship('unit', 'name')->required()->searchable()->preload()
                    ->default(fn () => auth()->user()?->unit_id),
                Forms\Components\Select::make('room_id')->label('Lokasi simpan')->relationship('room', 'name')->searchable()->preload(),
                Forms\Components\Select::make('status')->label('Status')
                    ->options(collect(AssetStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))->default('tersedia')->required()
                    ->helperText('Status dipinjam/perawatan diubah otomatis oleh sistem.'),
                Forms\Components\Select::make('approval_levels')->label('Tingkat persetujuan')
                    ->options([1 => '1 tingkat', 2 => '2 tingkat (bernilai tinggi)'])->default(1)->required(),
                Forms\Components\TextInput::make('estimated_value')->label('Perkiraan nilai')->numeric()->prefix('Rp'),
                Forms\Components\Toggle::make('is_bookable')->label('Bisa dipinjam')->default(true),
                Forms\Components\Toggle::make('is_verified')->label('Data sudah diverifikasi'),
                Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->fontFamily('mono'),
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category')->label('Kategori')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('unit.name')->label('Pengelola')->toggleable(),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (AssetStatus $state) => $state->label())->color(fn (AssetStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('approval_levels')->label('Persetujuan')->formatStateUsing(fn ($state) => "{$state} tingkat"),
                Tables\Columns\TextColumn::make('estimated_value')->label('Nilai')->money('IDR', locale: 'id')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_verified')->label('Terverifikasi')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(collect(AssetStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\SelectFilter::make('unit')->label('Pengelola')->relationship('unit', 'name'),
            ])
            ->headerActions([
                Tables\Actions\ImportAction::make()->label('Import CSV')->importer(AssetImporter::class),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssets::route('/'),
            'create' => Pages\CreateAsset::route('/create'),
            'edit' => Pages\EditAsset::route('/{record}/edit'),
        ];
    }
}
