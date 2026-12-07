<?php

namespace App\Database;

use Illuminate\Database\SQLiteConnection;
use Throwable;

/** [Bersama] Paksa transaksi IMMEDIATE di bawah PHP 8.4 agar tulis serentak tidak galat. */
class KoneksiSqlite extends SQLiteConnection
{
    protected function executeBeginTransactionStatement()
    {
        parent::executeBeginTransactionStatement();

        if (PHP_VERSION_ID >= 80400 || strtoupper((string) $this->getConfig('transaction_mode')) !== 'IMMEDIATE') {
            return;
        }

        // [Bersama] Ganti transaksi PDO dengan yang langsung mengunci tulis.
        $pdo = $this->getPdo();
        $pdo->exec('ROLLBACK');

        try {
            $pdo->exec('BEGIN IMMEDIATE');
        } catch (Throwable $galat) {
            $pdo->exec('BEGIN');
            $pdo->rollBack();

            throw $galat;
        }
    }
}
