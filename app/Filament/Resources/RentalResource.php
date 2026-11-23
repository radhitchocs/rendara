<?php

namespace App\Filament\Resources;

use App\Actions\CancelRental;
use App\Actions\ReturnRental;
use App\Actions\StartRental;
use App\Enums\PenaltyType;
use App\Enums\RentalStatus;
use App\Filament\Resources\RentalResource\Pages;
use App\Filament\Resources\RentalResource\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\RentalResource\RelationManagers\PenaltiesRelationManager;
use App\Models\Rental;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RentalResource extends Resource
{
    protected static ?string $model = Rental::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Operasional Rental';

    protected static ?string $navigationLabel = 'Daftar Rental';

    protected static ?string $modelLabel = 'Rental';

    protected static ?string $pluralModelLabel = 'Daftar Rental';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && $user->isPartner()) {
            $query->whereHas('vehicle', fn (Builder $q) => $q->where('partner_id', $user->partner_id));
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('customer_id')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->required(),

                Select::make('vehicle_id')
                    ->label('Kendaraan')
                    ->relationship(
                        'vehicle',
                        'plate_number',
                        modifyQueryUsing: fn (Builder $query) => auth()->user()?->isPartner()
                            ? $query->where('partner_id', auth()->user()->partner_id)
                            : $query
                    )
                    ->searchable()
                    ->required(),

                Select::make('driver_id')
                    ->label('Sopir (Opsional)')
                    ->relationship(
                        'driver',
                        'name',
                        modifyQueryUsing: fn (Builder $query) => auth()->user()?->isPartner()
                            ? $query->where('partner_id', auth()->user()->partner_id)
                            : $query
                    )
                    ->searchable()
                    ->nullable(),

                DatePicker::make('start_date')
                    ->label('Tanggal Mulai')
                    ->required(),

                DatePicker::make('end_date')
                    ->label('Tanggal Selesai')
                    ->required(),

                Select::make('status')
                    ->label('Status Rental')
                    ->options([
                        RentalStatus::PendingPayment->value => 'Menunggu Pembayaran',
                        RentalStatus::AwaitingVerification->value => 'Menunggu Verifikasi',
                        RentalStatus::Confirmed->value => 'Terkonfirmasi',
                        RentalStatus::Active->value => 'Sedang Berjalan',
                        RentalStatus::Completed->value => 'Selesai',
                        RentalStatus::Cancelled->value => 'Dibatalkan',
                    ])
                    ->required(),

                TextInput::make('daily_rate_snapshot')
                    ->label('Tarif Sewa Harian (Snapshot)')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),

                TextInput::make('driver_fee_snapshot')
                    ->label('Tarif Sopir Harian (Snapshot)')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0),

                TextInput::make('total_amount')
                    ->label('Total Biaya')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),

                TextInput::make('odometer_start')
                    ->label('Odometer Awal')
                    ->numeric()
                    ->nullable(),

                TextInput::make('odometer_end')
                    ->label('Odometer Akhir')
                    ->numeric()
                    ->nullable(),

                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_code')
                    ->label('Kode Booking')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->description(fn ($record) => $record->customer?->phone),

                TextColumn::make('vehicle.plate_number')
                    ->label('Kendaraan')
                    ->description(fn ($record) => "{$record->vehicle?->brand} {$record->vehicle?->model}"),

                TextColumn::make('vehicle.partner.name')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable()
                    ->visible(fn () => ! auth()->user()?->isPartner()),

                TextColumn::make('driver.name')
                    ->label('Sopir')
                    ->placeholder('Tanpa Sopir')
                    ->toggleable(),

                TextColumn::make('start_date')
                    ->label('Jadwal Sewa')
                    ->formatStateUsing(fn ($record) => $record->start_date->format('d M').' - '.$record->end_date->format('d M Y'))
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof RentalStatus ? $state->label() : RentalStatus::from($state)->label())
                    ->color(fn ($state) => $state instanceof RentalStatus ? $state->color() : RentalStatus::from($state)->color())
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('Total Tagihan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('balance.total_paid')
                    ->label('Terbayar')
                    ->money('IDR', locale: 'id')
                    ->color('success')
                    ->placeholder('Rp 0')
                    ->toggleable(),

                TextColumn::make('balance.balance_due')
                    ->label('Sisa Tagihan')
                    ->money('IDR', locale: 'id')
                    ->color(fn ($state) => (float) $state > 0 ? 'danger' : 'gray')
                    ->placeholder('Lunas')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Rental')
                    ->options([
                        RentalStatus::PendingPayment->value => 'Menunggu Pembayaran',
                        RentalStatus::AwaitingVerification->value => 'Menunggu Verifikasi',
                        RentalStatus::Confirmed->value => 'Terkonfirmasi',
                        RentalStatus::Active->value => 'Sedang Berjalan',
                        RentalStatus::Completed->value => 'Selesai',
                        RentalStatus::Cancelled->value => 'Dibatalkan',
                    ]),

                Filter::make('active_today')
                    ->label('Aktif / Jatuh Tempo Hari Ini')
                    ->query(fn (Builder $query) => $query->where('status', RentalStatus::Active)),
            ])
            ->actions([
                // Aksi Mulai Sewa (Start Rental)
                Action::make('start_rental')
                    ->label('Mulai Sewa')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (Rental $record) => $record->status === RentalStatus::Confirmed)
                    ->form([
                        TextInput::make('odometer_start')
                            ->label('Odometer Awal (KM)')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->helperText('Masukkan angka odometer di speedometer kendaraan saat serah terima.'),

                        Textarea::make('notes')
                            ->label('Catatan Kondisi Awal')
                            ->placeholder('Contoh: Bodi lecet halus di bumper belakang, toolkit lengkap'),
                    ])
                    ->action(function (Rental $record, array $data) {
                        try {
                            app(StartRental::class)->execute($record, (int) $data['odometer_start'], $data['notes'] ?? null);
                            Notification::make()->title('Sewa kendaraan berhasil dimulai! Status kendaraan kini disewa.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),

                // Aksi Kembalikan (Return Rental)
                Action::make('return_rental')
                    ->label('Kembalikan')
                    ->icon('heroicon-o-check-badge')
                    ->color('primary')
                    ->visible(fn (Rental $record) => $record->status === RentalStatus::Active)
                    ->form(fn (Rental $record) => [
                        TextInput::make('odometer_end')
                            ->label('Odometer Akhir (KM)')
                            ->numeric()
                            ->minValue($record->odometer_start ?? 0)
                            ->required()
                            ->helperText('Odometer awal tercatat: '.($record->odometer_start ? number_format($record->odometer_start, 0, ',', '.').' KM' : '-')),

                        DateTimePicker::make('returned_at')
                            ->label('Waktu Pengembalian')
                            ->default(now())
                            ->required(),

                        Toggle::make('has_damage')
                            ->label('Ada Denda Kerusakan?')
                            ->live(),

                        TextInput::make('damage_amount')
                            ->label('Nominal Denda Kerusakan')
                            ->numeric()
                            ->prefix('Rp')
                            ->visible(fn ($get) => $get('has_damage')),

                        TextInput::make('damage_notes')
                            ->label('Rincian Kerusakan')
                            ->visible(fn ($get) => $get('has_damage')),

                        Toggle::make('has_fuel')
                            ->label('Ada Denda Bahan Bakar?')
                            ->live(),

                        TextInput::make('fuel_amount')
                            ->label('Nominal Denda BBM')
                            ->numeric()
                            ->prefix('Rp')
                            ->visible(fn ($get) => $get('has_fuel')),
                    ])
                    ->action(function (Rental $record, array $data) {
                        try {
                            $additionalPenalties = [];
                            if (! empty($data['has_damage']) && ! empty($data['damage_amount'])) {
                                $additionalPenalties[] = [
                                    'type' => PenaltyType::Damage,
                                    'amount' => (float) $data['damage_amount'],
                                    'notes' => $data['damage_notes'] ?? 'Denda kerusakan fisik kendaraan',
                                ];
                            }
                            if (! empty($data['has_fuel']) && ! empty($data['fuel_amount'])) {
                                $additionalPenalties[] = [
                                    'type' => PenaltyType::Fuel,
                                    'amount' => (float) $data['fuel_amount'],
                                    'notes' => 'Penggantian kekurangan bahan bakar saat pengembalian',
                                ];
                            }

                            $returnedAt = ! empty($data['returned_at']) ? Carbon::parse($data['returned_at']) : now();

                            app(ReturnRental::class)->execute(
                                $record,
                                (int) $data['odometer_end'],
                                $returnedAt,
                                $additionalPenalties
                            );

                            Notification::make()->title('Pengembalian berhasil dicatat! Status kendaraan kini kembali tersedia.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),

                // Aksi Batalkan (Cancel Rental)
                Action::make('cancel_rental')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (Rental $record) => $record->status->canTransitionTo(RentalStatus::Cancelled))
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Sewa Kendaraan')
                    ->modalDescription('Apakah Anda yakin ingin membatalkan booking ini? Slot jadwal kendaraan akan segera dilepaskan.')
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Pembatalan')
                            ->required(),
                    ])
                    ->action(function (Rental $record, array $data) {
                        try {
                            app(CancelRental::class)->execute($record, $data['reason']);
                            Notification::make()->title('Rental berhasil dibatalkan. Slot jadwal telah dilepas.')->warning()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),

                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
            PenaltiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRentals::route('/'),
            'create' => Pages\CreateRental::route('/create'),
            'edit' => Pages\EditRental::route('/{record}/edit'),
        ];
    }
}
