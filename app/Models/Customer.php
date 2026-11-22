<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'nik',
        'driver_license_no',
        'address',
    ];

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }
}
