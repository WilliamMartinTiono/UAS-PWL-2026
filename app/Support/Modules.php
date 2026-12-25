<?php

namespace App\Support;

class Modules
{
    /** @var array<string, string> Actions an administrator can grant on each module. */
    public const ACTIONS = [
        'view' => 'Lihat',
        'create' => 'Tambah',
        'update' => 'Edit',
        'delete' => 'Hapus',
    ];

    /** @var array<string, string> */
    public const ALL = [
        'pos' => 'Point of Sale',
        'products' => 'Manajemen Gudang',
        'master' => 'Master Data',
        'purchases' => 'Pembelian',
        'sales' => 'Riwayat Transaksi',
        'accounting' => 'Akuntansi',
        'reports' => 'Laporan Keuangan',
        'logs' => 'Log Events',
        'settings' => 'Pengaturan',
    ];

    /**
     * Keep only known modules and actions. Any granted action implies "view".
     *
     * @param  array<string, mixed>|null  $input
     * @return array<string, list<string>>
     */
    public static function sanitize(?array $input): array
    {
        $permissions = [];

        foreach (array_keys(self::ALL) as $module) {
            $actions = array_values(array_intersect(array_keys(self::ACTIONS), (array) ($input[$module] ?? [])));

            if ($actions !== []) {
                $permissions[$module] = array_values(array_unique(['view', ...$actions]));
            }
        }

        return $permissions;
    }
}
