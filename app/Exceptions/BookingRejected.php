<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use RuntimeException;

/**
 * Penolakan dari aturan database (constraint/trigger) yang diterjemahkan menjadi pesan ramah.
 * $reason: bentrok, stok, diblokir, kapasitas, status, unit, tidak_tersedia, lewat, kosong, wewenang, jam, lainnya.
 */
class BookingRejected extends RuntimeException
{
    private const REASONS = [
        '23P01' => 'bentrok',
        'SPJ01' => 'stok',
        'SPJ02' => 'diblokir',
        'SPJ03' => 'kapasitas',
        'SPJ04' => 'status',
        'SPJ05' => 'unit',
        'SPJ06' => 'tidak_tersedia',
        'SPJ07' => 'lewat',
        'SPJ08' => 'kosong',
        'SPJ09' => 'wewenang',
    ];

    public function __construct(string $message, public readonly string $reason = 'lainnya')
    {
        parent::__construct($message);
    }

    public static function fromQueryException(QueryException $exception): self
    {
        $state = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $reason = self::REASONS[$state] ?? null;

        if ($state === '23514' && str_contains($exception->getMessage(), 'operating_hours')) {
            return new self('Peminjaman hanya pada jam operasional gedung 07.00–21.00, dalam satu hari, dengan kelipatan 30 menit.', 'jam');
        }

        if ($reason === null) {
            report($exception);

            return new self('Pengajuan tidak dapat diproses. Silakan coba lagi.');
        }

        return new self(self::databaseMessage($exception), $reason);
    }

    /** Ambil pesan RAISE EXCEPTION dari error PostgreSQL (tanpa prefix SQLSTATE & SQL). */
    private static function databaseMessage(QueryException $exception): string
    {
        $message = $exception->errorInfo[2] ?? $exception->getMessage();
        $message = preg_replace('/^ERROR:\s*/', '', (string) $message);
        $message = strtok($message, "\n");

        if (str_contains($message, 'occupancies_no_overlap') || str_contains($message, 'conflicting key value')) {
            return 'Jadwal bentrok dengan pemakaian lain pada waktu tersebut.';
        }

        return trim((string) preg_replace('/\s*\(SQL:.*$/s', '', $message));
    }
}
