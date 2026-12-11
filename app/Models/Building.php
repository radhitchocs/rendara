<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'short_name', 'address', 'opens_at', 'closes_at', 'is_verified'];

    protected function casts(): array
    {
        return ['is_verified' => 'boolean'];
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class)->orderBy('number');
    }

    /**
     * Data denah untuk komponen <x-denah.viewer>: lantai + bentuk ruang, dan metadata ruang.
     *
     * @return array{building: array<string, mixed>, floors: array<int, array<string, mixed>>, rooms: array<string, array<string, mixed>>, facilities: array<int, array<string, string>>}
     */
    public function denahConfig(): array
    {
        $this->loadMissing(['floors.rooms' => fn ($query) => $query->with(['unit', 'facilities', 'assets', 'assetStocks'])->orderBy('code')]);

        $rooms = [];
        foreach ($this->floors as $floor) {
            foreach ($floor->rooms as $room) {
                $rooms[$room->code] = [
                    'id' => $room->id,
                    'code' => $room->code,
                    'name' => $room->name,
                    'floor' => $floor->number,
                    'type' => $room->room_type->value,
                    'type_label' => $room->room_type->label(),
                    'capacity' => $room->capacity,
                    'is_bookable' => $room->is_bookable,
                    'is_verified' => $room->is_verified,
                    'approval_levels' => $room->approval_levels,
                    'unit' => $room->unit?->name,
                    'description' => $room->description,
                    'facilities' => $room->facilities->map(fn (Facility $facility) => [
                        'code' => $facility->code, 'name' => $facility->name, 'quantity' => $facility->pivot->quantity,
                    ])->values()->all(),
                    'assets' => [
                        ...$room->assets->map(fn (Asset $asset) => $asset->name)->all(),
                        ...$room->assetStocks->map(fn (AssetStock $stock) => "{$stock->name} ({$stock->quantity} {$stock->unit_label})")->all(),
                    ],
                ];
            }
        }

        return [
            'building' => ['code' => $this->code, 'name' => $this->name, 'short_name' => $this->short_name],
            'floors' => $this->floors->map(fn (Floor $floor) => [
                'id' => $floor->id, 'number' => $floor->number, 'name' => $floor->name, 'plan' => $floor->plan_json,
            ])->values()->all(),
            'rooms' => $rooms,
            'facilities' => Facility::orderBy('name')->get(['code', 'name'])->toArray(),
        ];
    }
}
