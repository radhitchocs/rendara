<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PartnerResource\Pages;
use App\Models\Partner;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Mitra Rental';

    protected static ?string $navigationLabel = 'Daftar Mitra';

    protected static ?string $modelLabel = 'Mitra Rental';

    protected static ?string $pluralModelLabel = 'Daftar Mitra';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Informasi Mitra')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Usaha / Mitra')
                                ->placeholder('Contoh: Rendara Rungkut Mandiri')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),

                            TextInput::make('slug')
                                ->label('Slug URL')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),
                        ]),

                        Textarea::make('description')
                            ->label('Deskripsi Singkat')
                            ->placeholder('Rincian profil usaha dan keunggulan rental')
                            ->rows(3)
                            ->columnSpanFull(),

                        Textarea::make('address')
                            ->label('Alamat Lengkap (Outlet)')
                            ->required()
                            ->rows(2)
                            ->columnSpanFull(),

                        Grid::make(2)->schema([
                            TextInput::make('latitude')
                                ->label('Latitude')
                                ->numeric()
                                ->step('0.000001')
                                ->placeholder('Contoh: -7.319520')
                                ->minValue(-90)
                                ->maxValue(90)
                                ->required(),

                            TextInput::make('longitude')
                                ->label('Longitude')
                                ->numeric()
                                ->step('0.000001')
                                ->placeholder('Contoh: 112.782350')
                                ->minValue(-180)
                                ->maxValue(180)
                                ->required(),
                        ]),
                    ]),

                Section::make('Kontak & Media Sosial')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('phone')
                                ->label('Nomor Telepon')
                                ->tel()
                                ->required(),

                            TextInput::make('whatsapp')
                                ->label('WhatsApp')
                                ->tel()
                                ->required(),

                            TextInput::make('instagram')
                                ->label('Instagram')
                                ->placeholder('@namarental')
                                ->nullable(),
                        ]),
                    ]),

                Section::make('Rekening Pembayaran Langsung')
                    ->description('Pembayaran pelanggan akan langsung ditransfer ke rekening bank mitra ini.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('bank_name')
                                ->label('Nama Bank')
                                ->placeholder('Contoh: BCA / Mandiri / BRI')
                                ->required(),

                            TextInput::make('bank_account_no')
                                ->label('Nomor Rekening')
                                ->required(),

                            TextInput::make('bank_account_holder')
                                ->label('Atas Nama Rekening')
                                ->required(),
                        ]),
                    ]),

                Section::make('Jam Operasional & Status')
                    ->schema([
                        KeyValue::make('opening_hours')
                            ->label('Jam Operasional Harian')
                            ->helperText('Contoh Key: senin, selasa, rabu, kamis, jumat, sabtu, minggu. Value: 08:00 - 20:00 atau Tutup')
                            ->keyLabel('Hari')
                            ->valueLabel('Jam Buka'),

                        Toggle::make('is_active')
                            ->label('Mitra Aktif')
                            ->helperText('Jika nonaktif, armada mitra tidak muncul di pencarian dan peta.')
                            ->default(true)
                            ->required(),
                    ]),

                Section::make('Branding')
                    ->schema([
                        Grid::make(2)->schema([
                            FileUpload::make('logo_path')
                                ->disk(config('filesystems.media_disk'))
                                ->visibility('public')
                                ->label('Logo Usaha')
                                ->image()
                                ->directory('partners/logos')
                                ->maxSize(2048),

                            FileUpload::make('cover_path')
                                ->disk(config('filesystems.media_disk'))
                                ->visibility('public')
                                ->label('Foto Sampul / Outlet')
                                ->image()
                                ->directory('partners/covers')
                                ->maxSize(4096),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')
                    ->disk(config('filesystems.media_disk'))
                    ->label('Logo')
                    ->circular()
                    ->defaultImageUrl(asset('images/partner-placeholder.svg')),

                TextColumn::make('name')
                    ->label('Nama Mitra')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('address')
                    ->label('Alamat')
                    ->limit(35)
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('Telepon')
                    ->searchable(),

                TextColumn::make('bank_name')
                    ->label('Bank')
                    ->description(fn (Partner $record) => "{$record->bank_account_no} a.n {$record->bank_account_holder}"),

                TextColumn::make('vehicles_count')
                    ->label('Unit Armada')
                    ->counts('vehicles')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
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
            'index' => Pages\ListPartners::route('/'),
            'create' => Pages\CreatePartner::route('/create'),
            'edit' => Pages\EditPartner::route('/{record}/edit'),
        ];
    }
}
