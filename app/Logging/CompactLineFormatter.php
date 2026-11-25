<?php

namespace App\Logging;

use Monolog\Formatter\LineFormatter;

/**
 * Format log satu baris tanpa stack trace untuk platform serverless (Vercel).
 *
 * Log runtime Vercel memecah pesan panjang sehingga awal error (kelas, pesan,
 * file:baris) tertutup ratusan baris stack trace. Formatter ini menyisakan bagian
 * terpenting saja, mis.:
 * ERROR: SQLSTATE[42P01]: Undefined table ... {"exception":"[object] (Illuminate\Database\QueryException(code: 42P01): ... at /var/task/user/vendor/.../Connection.php:838)"}
 */
class CompactLineFormatter extends LineFormatter
{
    public function __construct()
    {
        parent::__construct(
            format: "%level_name%: %message% %context% %extra%\n",
            allowInlineLineBreaks: false,
            ignoreEmptyContextAndExtra: true,
            includeStacktraces: false,
        );
    }
}
