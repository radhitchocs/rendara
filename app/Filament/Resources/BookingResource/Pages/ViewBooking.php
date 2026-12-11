<?php

namespace App\Filament\Resources\BookingResource\Pages;

use App\Enums\ApprovalDecision;
use App\Enums\BookingStatus;
use App\Filament\Resources\BookingResource;
use App\Models\AuditLog;
use App\Models\Booking;
use Filament\Actions;
use Filament\Infolists\Components;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return array_map(function (array $definition) {
            $action = Actions\Action::make($definition['name'])->label($definition['label'])->icon($definition['icon'])
                ->color($definition['color'])->visible(fn () => ($definition['visible'])($this->record))
                ->form($definition['form'])->requiresConfirmation($definition['confirm'] ?? false);

            return isset($definition['url'])
                ? $action->url(fn () => ($definition['url'])($this->record), shouldOpenInNewTab: true)
                : $action->action(function (array $data) use ($definition) {
                    BookingResource::runAction($definition, $this->record, $data);
                    $this->record->refresh();
                });
        }, BookingResource::actionDefinitions());
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Components\Section::make('Pengajuan')->columns(3)->schema([
                Components\TextEntry::make('code')->label('Kode')->fontFamily('mono'),
                Components\TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
                Components\TextEntry::make('period')->label('Waktu')->formatStateUsing(fn (Booking $record) => $record->periodLabel()),
                Components\TextEntry::make('purpose')->label('Kegiatan'),
                Components\TextEntry::make('participants')->label('Peserta'),
                Components\TextEntry::make('user.name')->label('Pemohon')->helperText(fn (Booking $record) => $record->organization),
                Components\TextEntry::make('unit.name')->label('Unit pengelola'),
                Components\TextEntry::make('required_levels')->label('Tingkat persetujuan')->suffix(' tingkat'),
                Components\TextEntry::make('expires_at')->label('Batas persetujuan')->dateTime('j M Y H.i', 'Asia/Jakarta')->placeholder('-'),
                Components\TextEntry::make('description')->label('Keterangan')->columnSpanFull()->placeholder('-'),
                Components\TextEntry::make('cancel_reason')->label('Alasan tolak/batal')->columnSpanFull()->visible(fn (Booking $record) => filled($record->cancel_reason)),
            ]),
            Components\Section::make('Ruang & alat')->schema([
                Components\RepeatableEntry::make('items')->hiddenLabel()->columns(2)->schema([
                    Components\TextEntry::make('label')->label('Item')->state(fn ($record) => $record->label()),
                    Components\TextEntry::make('item_type')->label('Jenis')->formatStateUsing(fn ($state) => $state->label()),
                ]),
            ]),
            Components\Section::make('Persetujuan')->schema([
                Components\RepeatableEntry::make('approvals')->hiddenLabel()->columns(4)->schema([
                    Components\TextEntry::make('level')->label('Tingkat'),
                    Components\TextEntry::make('decision')->label('Keputusan')->badge()
                        ->formatStateUsing(fn (ApprovalDecision $state) => $state->label())->color(fn (ApprovalDecision $state) => $state->color()),
                    Components\TextEntry::make('approver.name')->label('Oleh')->placeholder('-'),
                    Components\TextEntry::make('decided_at')->label('Waktu')->dateTime('j M Y H.i', 'Asia/Jakarta')->placeholder('-'),
                    Components\TextEntry::make('note')->label('Catatan')->columnSpanFull()->placeholder('-'),
                ]),
            ]),
            Components\Section::make('Serah-terima')->columns(3)->visible(fn (Booking $record) => $record->handover !== null)->schema([
                Components\TextEntry::make('handover.checked_out_at')->label('Diserahkan')->dateTime('j M Y H.i', 'Asia/Jakarta'),
                Components\TextEntry::make('handover.checked_in_at')->label('Dikembalikan')->dateTime('j M Y H.i', 'Asia/Jakarta')->placeholder('Belum'),
                Components\TextEntry::make('handover.late_minutes')->label('Terlambat')->suffix(' menit'),
                Components\IconEntry::make('handover.is_damaged')->label('Rusak')->boolean(),
                Components\TextEntry::make('handover.damage_note')->label('Rincian kerusakan')->placeholder('-'),
                Components\ImageEntry::make('handover.photo_in_path')->label('Foto pengembalian')->disk(config('filesystems.default'))->visibility('private'),
            ]),
            Components\Section::make('Jejak audit')->collapsed()->schema([
                Components\TextEntry::make('audit')->hiddenLabel()->html()->state(fn (Booking $record) => AuditLog::where('table_name', 'bookings')
                    ->where('record_id', $record->id)->orderBy('id')->get()
                    ->map(fn (AuditLog $log) => e($log->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i')).' · '.e($log->action).' '.e((string) $log->old_status).' → '.e((string) $log->new_status))
                    ->implode('<br>')),
            ]),
        ]);
    }
}
