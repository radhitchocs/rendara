<?php

namespace App\Console\Commands;

use App\Actions\ExpirePendingRentals;
use Illuminate\Console\Command;

class ExpirePendingRentalsCommand extends Command
{
    protected $signature = 'rentals:expire-pending';

    protected $description = 'Batalkan rental berstatus pending_payment yang telah melewati batas waktu expires_at';

    public function handle(ExpirePendingRentals $action): int
    {
        $this->info('Memeriksa rental yang melewati batas waktu pembayaran...');

        $count = $action->execute();

        if ($count > 0) {
            $this->info("Berhasil membatalkan {$count} rental yang kedaluwarsa. Proses selesai.");
        } else {
            $this->info('Tidak ada rental yang kedaluwarsa. Proses selesai.');
        }

        return self::SUCCESS;
    }
}
