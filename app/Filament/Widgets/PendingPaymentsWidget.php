<?php

namespace App\Filament\Widgets;

use App\Actions\VerifyPayment;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingPaymentsWidget extends BaseWidget
{
    protected static ?string $heading = 'Pembayaran Menunggu Verifikasi';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $query = Payment::query()
            ->where('status', PaymentStatus::Pending);

        if ($user && $user->isPartner()) {
            $query->whereHas('rental.vehicle', fn ($q) => $q->where('partner_id', $user->partner_id));
        }

        return $table
            ->query(
                $query->latest()->take(5)
            )
            ->columns([
                TextColumn::make('rental.booking_code')
                    ->label('Booking')
                    ->weight('bold'),

                TextColumn::make('sender_name')
                    ->label('Pengirim'),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR', locale: 'id')
                    ->weight('bold'),

                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->since(),
            ])
            ->actions([
                Action::make('view_proof')
                    ->label('Bukti')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->visible(fn ($record) => ! empty($record->proof_path))
                    ->url(fn ($record) => $record->proof_url, shouldOpenInNewTab: true),

                Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        try {
                            app(VerifyPayment::class)->execute($record, auth()->user());
                            Notification::make()->title('Pembayaran berhasil diverifikasi!')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->paginated(false);
    }
}
