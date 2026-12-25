<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Default administrator (change the password and email after the first login) and a few sample products.
     * Safe to run again: existing rows are left alone.
     */
    public function run(StockService $stock): void
    {
        $employee = Employee::query()->firstOrCreate(['code' => 'ADM-0001'], ['position' => 'Administrator', 'hired_at' => today()]);

        if (! User::query()->where('role', 'admin')->exists()) {
            $admin = new User([
                'name' => 'Administrator',
                'username' => 'admin',
                'email' => 'admin@example.com',
                'password' => 'Admin#12345',
                'employee_id' => $employee->id,
            ]);
            $admin->forceFill(['role' => 'admin', 'status' => 'active'])->save();
        }

        if (Product::query()->exists()) {
            return;
        }

        Supplier::query()->firstOrCreate(['code' => 'SUP-001'], ['name' => 'CV Sumber Rejeki', 'registered_at' => today(), 'address' => 'Jl. Contoh No. 1', 'phone' => '0800-0000-000']);
        $food = Category::query()->firstOrCreate(['code' => 'MKN'], ['name' => 'Makanan']);
        $drink = Category::query()->firstOrCreate(['code' => 'MNM'], ['name' => 'Minuman']);

        foreach ([
            ['Beras 5 kg', $food, 'karung', 78000, 70000, 25, 5, 300],
            ['Mi instan goreng', $food, 'pcs', 3500, 2900, 120, 24, 150],
            ['Biskuit kelapa', $food, 'pak', 9500, 7800, 4, 6, 18],
            ['Air mineral 600 ml', $drink, 'botol', 4000, 2700, 96, 24, 400],
            ['Susu UHT 1 liter', $drink, 'kotak', 19500, 16800, 14, 6, 9],
            ['Kopi bubuk 165 g', $drink, 'pak', 16500, 13900, 30, 8, 220],
        ] as [$name, $category, $unit, $sell, $buy, $quantity, $minimum, $days]) {
            $code = Product::nextCode();
            $product = Product::create([
                'code' => $code, 'barcode' => $code, 'name' => $name, 'category_id' => $category->id, 'unit' => $unit,
                'sell_price' => $sell, 'buy_price' => $buy, 'min_stock' => $minimum, 'expires_at' => today()->addDays($days),
            ]);
            $stock->move($product, $quantity, 'initial');
        }
    }
}
