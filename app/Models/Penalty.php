<?php

namespace App\Models;

use App\Enums\PenaltyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penalty extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_id',
        'type',
        'amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => PenaltyType::class,
            'amount' => 'decimal:2',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }
}
