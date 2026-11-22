<?php

namespace App\Exceptions;

use RuntimeException;

class ScheduleOverlapException extends RuntimeException
{
    protected $message = 'Jadwal kendaraan atau sopir yang Anda pilih telah terisi untuk tanggal tersebut. Silakan pilih tanggal atau kendaraan lain.';
}
