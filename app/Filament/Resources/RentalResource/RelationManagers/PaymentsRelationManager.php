<?php

namespace App\Filament\Resources\RentalResource\RelationManagers;

use App\Actions\RejectPayment;
use App\Actions\VerifyPayment;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Riwayat Pembayaran';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(fn ($state) => $state instanceof PaymentType ? $state->label() : PaymentType::from($state)->label())
                    ->badge()
                    ->color('gray'),

                TextColumn::make('sender_name')
                    ->label('Nama Pengirim'),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR', locale: 'id')
                    ->weight('bold'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof PaymentStatus ? $state->label() : PaymentStatus::from($state)->label())
                    ->color(fn ($state) => $state instanceof PaymentStatus ? $state->color() : PaymentStatus::from($state)->color()),

                TextColumn::make('verified_at')
                    ->label('Waktu Verifikasi')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),

                TextColumn::make('rejection_note')
                    ->label('Catatan Penolakan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Action::make('view_proof')
                    ->label('Lihat Bukti')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->visible(fn ($record) => ! empty($record->proof_path))
                    ->url(fn ($record) => $record->proof_url, shouldOpenInNewTab: true),

                Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi Pembayaran')
                    ->modalDescription('Apakah Anda yakin ingin memverifikasi bukti transfer ini? Status rental akan otomatis berubah menjadi Terkonfirmasi.')
                    ->visible(fn ($record) => $record->status === PaymentStatus::Pending)
                    ->action(function ($record) {
                        try {
                            app(VerifyPayment::class)->execute($record, auth()->user());
                            Notification::make()->title('Pembayaran berhasil diverifikasi!')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === PaymentStatus::Pending)
                    ->form([
                        Textarea::make('rejection_note')
                            ->label('Alasan Penolakan')
                            ->placeholder('Contoh: Nominal tidak sesuai dengan tagihan / Bukti mutasi tidak valid')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            app(RejectPayment::class)->execute($record, auth()->user(), $data['rejection_note']);
                            Notification::make()->title('Pembayaran ditolak. Rental kembali ke status belum dibayar.')->warning()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal: '.$e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }
}
