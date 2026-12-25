<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Exports the application's data as SQL (one statement per line) and restores files it produced.
 */
class DatabaseBackup
{
    public const HEADER = '-- UAS-PWL-POS BACKUP v1';

    /** Parents come before children. Sessions, cache, jobs, and one-time codes are not backed up. */
    public const TABLES = [
        'employees', 'users', 'trusted_ips', 'settings', 'event_logs', 'suppliers', 'categories', 'products',
        'stock_movements', 'purchases', 'purchase_items', 'cash_shifts', 'sales', 'sale_items', 'cash_entries',
    ];

    public function export(): void
    {
        echo self::HEADER."\n-- ".now()->toDateTimeString()."\nSET FOREIGN_KEY_CHECKS=0;\n";

        foreach (array_reverse(self::TABLES) as $table) {
            echo "DELETE FROM `{$table}`;\n";
        }

        $pdo = DB::connection()->getPdo();

        foreach (self::TABLES as $table) {
            foreach (DB::table($table)->orderBy($table === 'settings' ? 'key' : 'id')->lazy(500) as $row) {
                $values = array_map(
                    fn ($value): string => $value === null ? 'NULL' : $pdo->quote((string) $value),
                    (array) $row,
                );
                echo "INSERT INTO `{$table}` (`".implode('`,`', array_keys($values)).'`) VALUES ('.implode(',', $values).");\n";
            }
        }

        echo "SET FOREIGN_KEY_CHECKS=1;\n";
    }

    public function import(string $path): int
    {
        $file = fopen($path, 'r');

        if (trim((string) fgets($file)) !== self::HEADER) {
            fclose($file);
            throw new RuntimeException(__('File ini bukan hasil ekspor dari aplikasi ini.'));
        }

        $tables = implode('|', self::TABLES);
        // One complete statement per line: only quoted strings, NULL, and commas are allowed as values.
        $insert = "/^INSERT INTO `(?:{$tables})` \\((?:`[a-z_]+`,?)+\\) VALUES \\((?:(?:NULL|'(?:[^'\\\\]|\\\\.|'')*+'),?)++\\);$/s";
        $delete = "/^DELETE FROM `(?:{$tables})`;$/";
        $count = 0;

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($file, $insert, $delete, &$count): void {
                while (($line = fgets($file)) !== false) {
                    $line = rtrim($line, "\r\n");

                    if ($line === '' || str_starts_with($line, '--') || str_starts_with($line, 'SET FOREIGN_KEY_CHECKS=')) {
                        continue;
                    }

                    if (! preg_match($insert, $line) && ! preg_match($delete, $line)) {
                        throw new RuntimeException(__('Isi file cadangan rusak atau tidak dikenali.'));
                    }

                    DB::connection()->getPdo()->exec($line);
                    $count++;
                }

                // The restored accounts can have other owners, so nobody stays signed in.
                DB::table('sessions')->delete();
                DB::table('one_time_codes')->delete();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
            fclose($file);
        }

        return $count;
    }
}
