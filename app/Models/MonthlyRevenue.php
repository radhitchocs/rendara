<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Read-only model mapping to the PostgreSQL database view: v_monthly_revenue
 */
class MonthlyRevenue extends Model
{
    protected $table = 'v_monthly_revenue';

    protected $primaryKey = 'month';

    public $incrementing = false;

    public $keyType = 'string';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'total_transactions' => 'integer',
            'total_revenue' => 'decimal:2',
        ];
    }
}
