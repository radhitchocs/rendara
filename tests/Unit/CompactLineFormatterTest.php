<?php

use App\Logging\CompactLineFormatter;
use Monolog\Level;
use Monolog\LogRecord;

test('compact formatter writes a single line with the exception but no stack trace', function () {
    $exception = new RuntimeException("Koneksi database gagal\nbaris kedua");

    $line = (new CompactLineFormatter)->format(new LogRecord(
        datetime: new DateTimeImmutable,
        channel: 'production',
        level: Level::Error,
        message: $exception->getMessage(),
        context: ['exception' => $exception],
    ));

    expect(substr_count(rtrim($line), "\n"))->toBe(0)
        ->and($line)->toStartWith('ERROR: Koneksi database gagal')
        ->and($line)->toContain('RuntimeException')
        ->and($line)->toContain(basename(__FILE__))
        ->and($line)->not->toContain('[stacktrace]')
        ->and($line)->not->toContain('#0 ');
});
