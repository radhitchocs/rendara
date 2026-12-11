<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Akses resource per peran (lapisan aplikasi). Lapisan database tetap RLS.
 * Resource mendefinisikan static $viewRoles dan $manageRoles berisi nilai App\Enums\Role.
 */
trait RoleAccess
{
    protected static function currentRole(): ?string
    {
        return auth()->user()?->role->value;
    }

    public static function canViewAny(): bool
    {
        return in_array(static::currentRole(), static::$viewRoles, true);
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return in_array(static::currentRole(), static::$manageRoles, true);
    }

    public static function canEdit(Model $record): bool
    {
        return in_array(static::currentRole(), static::$manageRoles, true);
    }

    public static function canDelete(Model $record): bool
    {
        return in_array(static::currentRole(), static::$manageRoles, true);
    }

    public static function canDeleteAny(): bool
    {
        return in_array(static::currentRole(), static::$manageRoles, true);
    }
}
