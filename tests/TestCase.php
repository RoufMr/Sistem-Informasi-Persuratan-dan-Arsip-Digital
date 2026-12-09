<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * Lindungi database produksi/dev dari test yang tidak sengaja mengubah data.
     * Test HANYA boleh berjalan terhadap database bernama "sipadu_test".
     * Pemeriksaan dilakukan sebelum RefreshDatabase aktif.
     */
    protected function setUp(): void
    {
        // Boot aplikasi lebih dulu tanpa menjalankan RefreshDatabase,
        // agar nama database bisa diperiksa SEBELUM data tersentuh.
        if (! $this->app) {
            $this->refreshApplication();
        }

        $dbName = DB::connection()->getDatabaseName();
        if ($dbName !== 'sipadu_test') {
            fwrite(STDERR, PHP_EOL
                . "=== TEST DIHENTIKAN SEBELUM MENYENTUH DATA ===" . PHP_EOL
                . "Database aktif untuk test adalah '{$dbName}', bukan 'sipadu_test'." . PHP_EOL
                . "Periksa env DB_DATABASE (phpunit.xml / .env.testing) sebelum menjalankan test." . PHP_EOL);
            exit(1);
        }

        parent::setUp();
    }
}

