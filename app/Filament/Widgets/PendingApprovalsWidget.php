<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ApprovalResource;
use App\Filament\Resources\BookingResource;
use App\Models\Approval;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingApprovalsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Antrean persetujuan saya';

    public function table(Table $table): Table
    {
        return $table
            ->query(ApprovalResource::actionableQuery(Approval::query())->orderBy('created_at'))
            ->columns([
                Tables\Columns\TextColumn::make('booking.code')->label('Kode')->fontFamily('mono'),
                Tables\Columns\TextColumn::make('booking.purpose')->label('Kegiatan')->description(fn (Approval $r) => $r->booking->user->name),
                Tables\Columns\TextColumn::make('booking.period')->label('Waktu')->formatStateUsing(fn (Approval $r) => $r->booking->periodLabel()),
                Tables\Columns\TextColumn::make('level')->label('Tingkat'),
                Tables\Columns\TextColumn::make('created_at')->label('Menunggu sejak')->since('Asia/Jakarta'),
            ])
            ->recordUrl(fn (Approval $record) => BookingResource::getUrl('view', ['record' => $record->booking]))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada yang menunggu Anda');
    }
}
