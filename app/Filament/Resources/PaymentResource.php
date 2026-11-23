<?php

namespace App\Filament\Resources;

use App\Actions\RejectPayment;
use App\Actions\VerifyPayment;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'Operasional Rental';

    protected static ?string $navigationLabel = 'Verifikasi Pembayaran';

    protected static ?string $modelLabel = 'Pembayaran';

    protected static ?string $pluralModelLabel = 'Verifikasi Pembayaran';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && $user->isPartner()) {
            $query->whereHas('rental.vehicle', fn (Builder $q) => $q->where('partner_id', $user->partner_id));
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        $query = Payment::where('status', PaymentStatus::Pending);

        if ($user && $user->isPartner()) {
            $query->whereHas('rental.vehicle', fn (Builder $q) => $q->where('partner_id', $user->partner_id));
        }

        $pendingCount = $query->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('rental.booking_code')
                    ->label('Kode Booking')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('rental.vehicle.partner.name')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable()
                    ->visible(fn () => ! auth()->user()?->isPartner()),

                TextColumn::make('rental.customer.name')
                    ->label('Pelanggan')
                    ->searchable(),

                TextColumn::make('sender_name')
                    ->label('Rekening Pengirim')
                    ->searchable(),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof PaymentType ? $state->label() : PaymentType::from($state)->label())
                    ->color('gray'),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR', locale: 'id')
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof PaymentStatus ? $state->label() : PaymentStatus::from($state)->label())
                    ->color(fn ($state) => $state instanceof PaymentStatus ? $state->color() : PaymentStatus::from($state)->color())
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Tanggal Transfer')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('verifier.name')
                    ->label('Diverifikasi Oleh')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Action::make('view_proof')
                    ->label('Bukti Transfer')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->visible(fn (Payment $record) => ! empty($record->proof_path))
                    ->url(fn (Payment $record) => $record->proof_url, shouldOpenInNewTab: true),

                Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Payment $record) => $record->status === PaymentStatus::Pending)
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi Pembayaran')
                    ->modalDescription('Konfirmasi pembayaran ini dan perbarui status rental menjadi Terkonfirmasi?')
                    ->action(function (Payment $record) {
                        try {
                            app(VerifyPayment::class)->execute($record, auth()->user());
                            Notification::make()->title('Pembayaran berhasil diverifikasi! Rental terkonfirmasi.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Payment $record) => $record->status === PaymentStatus::Pending)
                    ->form([
                        Textarea::make('rejection_note')
                            ->label('Alasan Penolakan')
                            ->placeholder('Contoh: Mutasi rekening tidak ditemukan atau nominal transfer kurang')
                            ->required(),
                    ])
                    ->action(function (Payment $record, array $data) {
                        try {
                            app(RejectPayment::class)->execute($record, auth()->user(), $data['rejection_note']);
                            Notification::make()->title('Pembayaran ditolak. Pelanggan dapat mengunggah bukti baru.')->warning()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
        ];
    }
}
