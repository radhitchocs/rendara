<?php

namespace App\Filament\Resources;

use App\Enums\RoomType;
use App\Filament\Concerns\RoleAccess;
use App\Filament\Concerns\ScopesToManagedUnit;
use App\Filament\Imports\RoomImporter;
use App\Filament\Resources\RoomResource\Pages;
use App\Models\Room;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RoomResource extends Resource
{
    use RoleAccess;
    use ScopesToManagedUnit;

    protected static ?string $model = Room::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationGroup = 'Ruang & Aset';

    protected static ?string $modelLabel = 'Ruang';

    protected static ?string $pluralModelLabel = 'Ruang';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin', 'tu', 'laboran'];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas ruang')->columns(2)->schema([
                Forms\Components\TextInput::make('code')->label('Kode')->required()->maxLength(30)->unique(ignoreRecord: true)
                    ->helperText('Mis. GS2-101 (kode gedung + nomor).'),
                Forms\Components\TextInput::make('name')->label('Nama ruang')->required()->maxLength(255),
                Forms\Components\Select::make('floor_id')->label('Lantai')
                    ->relationship('floor', 'name', fn ($query) => $query->with('building'))
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->building->short_name} · {$record->name}")
                    ->required(),
                Forms\Components\Select::make('room_type')->label('Jenis ruang')->options(RoomType::options())->required(),
                Forms\Components\Select::make('unit_id')->label('Unit pengelola')->relationship('unit', 'name')->searchable()->preload()
                    ->requiredIf('is_bookable', true),
                Forms\Components\TextInput::make('capacity')->label('Kapasitas (orang)')->numeric()->minValue(1)->requiredIf('is_bookable', true),
            ]),
            Forms\Components\Section::make('Peminjaman')->columns(3)->schema([
                Forms\Components\Toggle::make('is_bookable')->label('Bisa dipinjam')->live()->default(true),
                Forms\Components\Select::make('approval_levels')->label('Tingkat persetujuan')
                    ->options([1 => '1 tingkat (pengelola)', 2 => '2 tingkat (pengelola → Wakil Dekan II)'])->default(1)->required(),
                Forms\Components\Toggle::make('is_verified')->label('Data sudah diverifikasi lapangan'),
                Forms\Components\CheckboxList::make('facilities')->label('Fasilitas')->relationship('facilities', 'name')->columns(3)->columnSpanFull(),
                Forms\Components\FileUpload::make('photo_path')->label('Foto')->image()->disk(config('filesystems.media_disk'))->directory('rooms')->columnSpanFull(),
                Forms\Components\Textarea::make('description')->label('Keterangan')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->sortable()->fontFamily('mono'),
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('floor.name')->label('Lantai')->sortable(),
                Tables\Columns\TextColumn::make('room_type')->label('Jenis')->badge()->formatStateUsing(fn (RoomType $state) => $state->label()),
                Tables\Columns\TextColumn::make('capacity')->label('Kapasitas')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('unit.name')->label('Pengelola')->toggleable(),
                Tables\Columns\IconColumn::make('is_bookable')->label('Bisa dipinjam')->boolean(),
                Tables\Columns\TextColumn::make('approval_levels')->label('Persetujuan')->formatStateUsing(fn ($state) => "{$state} tingkat"),
                Tables\Columns\IconColumn::make('is_verified')->label('Terverifikasi')->boolean(),
            ])
            ->defaultSort('code')
            ->filters([
                Tables\Filters\SelectFilter::make('floor')->label('Lantai')->relationship('floor', 'name'),
                Tables\Filters\SelectFilter::make('room_type')->label('Jenis')->options(RoomType::options()),
                Tables\Filters\TernaryFilter::make('is_bookable')->label('Bisa dipinjam'),
                Tables\Filters\TernaryFilter::make('is_verified')->label('Terverifikasi'),
            ])
            ->headerActions([
                Tables\Actions\ImportAction::make()->label('Import CSV')->importer(RoomImporter::class)
                    ->visible(fn () => in_array(auth()->user()?->role->value, ['superadmin', 'tu'], true)),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRooms::route('/'),
            'create' => Pages\CreateRoom::route('/create'),
            'edit' => Pages\EditRoom::route('/{record}/edit'),
        ];
    }
}
