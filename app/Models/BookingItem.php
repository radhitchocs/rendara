<?php

namespace App\Models;

use App\Enums\ItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    protected $fillable = ['booking_id', 'item_type', 'room_id', 'asset_id', 'asset_stock_id', 'quantity'];

    protected function casts(): array
    {
        return ['item_type' => ItemType::class, 'quantity' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function assetStock(): BelongsTo
    {
        return $this->belongsTo(AssetStock::class);
    }

    public function label(): string
    {
        return match ($this->item_type) {
            ItemType::Ruang => $this->room?->name ?? 'Ruang',
            ItemType::Aset => $this->asset?->name ?? 'Alat',
            ItemType::Stok => ($this->assetStock?->name ?? 'Alat').' ×'.$this->quantity,
        };
    }
}
