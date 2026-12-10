<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Laboran/TU hanya melihat data unitnya di panel (lapisan kedua setelah RLS database).
 */
trait ScopesToManagedUnit
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && $user->role->isUnitManager()) {
            $query->whereIn($query->getModel()->qualifyColumn('unit_id'), $user->managedUnitIds());
        }

        return $query;
    }
}
