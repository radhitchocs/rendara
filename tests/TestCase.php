<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Feature test memakai data Giri Santika II hasil seeder (sekali per proses, lalu tiap test di transaksi). */
    protected bool $seed = true;
}
