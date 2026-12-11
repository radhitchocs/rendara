<?php

use App\Http\Middleware\ApplyDatabaseContext;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Jalankan $callback sebagai pengguna aplikasi: role database sipinjam_app + konteks RLS,
 * persis seperti middleware ApplyDatabaseContext.
 */
function asDatabaseUser(?User $user, callable $callback): mixed
{
    return DB::transaction(function () use ($user, $callback) {
        DB::statement('SET LOCAL ROLE sipinjam_app');
        DB::select(
            "select set_config('app.role', ?, true), set_config('app.user_id', ?, true), set_config('app.unit_ids', ?, true)",
            [$user?->role->value ?? 'publik', (string) ($user?->id ?? ''), implode(',', $user?->managedUnitIds() ?? [])],
        );

        try {
            return $callback();
        } finally {
            ApplyDatabaseContext::reset();
        }
    });
}

function demoUser(string $local): User
{
    return User::where('email', "{$local}@sipinjam.test")->firstOrFail();
}

/**
 * @return array{type: string, id: int}
 */
function roomItem(string $code): array
{
    return ['type' => 'ruang', 'id' => Room::where('code', $code)->value('id')];
}
