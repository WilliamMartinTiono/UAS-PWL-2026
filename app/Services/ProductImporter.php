<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProductImporter
{
    /** The export uses the same headings, so an exported file can be edited and imported again. */
    public const HEADINGS = ['Kode', 'Barcode', 'Nama', 'Kategori', 'Satuan', 'Harga Jual', 'Stok', 'Batas Stok', 'Kadaluarsa'];

    /** Columns a file may leave out, with the product field each one fills. */
    private const OPTIONAL = [
        'barcode' => 'barcode', 'kategori' => 'category_id', 'satuan' => 'unit', 'harga jual' => 'sell_price',
        'stok' => 'stock', 'batas stok' => 'min_stock', 'kadaluarsa' => 'expires_at',
    ];

    public function __construct(private Spreadsheet $spreadsheet, private StockService $stock) {}

    /**
     * All rows are imported, or none when one row is invalid.
     */
    public function import(string $path): int
    {
        try {
            $rows = $this->spreadsheet->read($path);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($rows === [] || ! array_key_exists('kode', $rows[0]) || ! array_key_exists('nama', $rows[0])) {
            throw ValidationException::withMessages(['file' => __('Kolom tidak cocok. Unduh Excel barang dan pakai formatnya.')]);
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $index => $row) {
                $this->importRow($row, $index + 2);
            }
        });

        return count($rows);
    }

    /**
     * @param  array<string, string>  $row
     */
    private function importRow(array $row, int $line): void
    {
        $data = [
            'code' => $row['kode'],
            'barcode' => ($row['barcode'] ?? '') ?: $row['kode'],
            'name' => $row['nama'],
            'unit' => ($row['satuan'] ?? '') ?: 'pcs',
            'sell_price' => ($row['harga jual'] ?? '') ?: '0',
            'stock' => ($row['stok'] ?? '') ?: '0',
            'min_stock' => ($row['batas stok'] ?? '') ?: '0',
            'expires_at' => $this->date($row['kadaluarsa'] ?? '', $line),
        ];
        $validator = Validator::make($data, [
            'code' => ['required', 'max:50', 'regex:/^[\x21-\x7E]+$/'],
            'barcode' => ['required', 'max:50', 'regex:/^[\x21-\x7E]+$/'],
            'name' => ['required', 'max:255'],
            'unit' => ['max:30'],
            'sell_price' => ['integer', 'min:0', 'max:999999999999'],
            'stock' => ['integer', 'min:0', 'max:1000000000'],
            'min_stock' => ['integer', 'min:0', 'max:1000000000'],
        ]);

        if ($validator->fails()) {
            $this->fail($line, $validator->errors()->first());
        }

        $product = Product::query()->where('code', $data['code'])->lockForUpdate()->first() ?? new Product;

        $category = trim($row['kategori'] ?? '');
        $data['category_id'] = $category === '' ? null : $this->categoryId($category);

        if ($product->exists) {
            // An existing product keeps its value for every column the file does not have.
            $data = Arr::except($data, array_values(array_diff_key(self::OPTIONAL, $row)));
        }

        if (isset($data['barcode']) && Product::query()->where('barcode', $data['barcode'])->when($product->exists, fn ($q) => $q->whereKeyNot($product->id))->exists()) {
            $this->fail($line, __('Barcode sudah dipakai barang lain.'));
        }

        $product->fill($data)->save();

        if (isset($data['stock'])) {
            $this->stock->move($product, (int) $data['stock'] - $product->stock, 'import');
        }
    }

    private function categoryId(string $name): int
    {
        return Category::query()->where('name', $name)->value('id')
            ?? Category::create(['name' => mb_substr($name, 0, 255), 'code' => sprintf('KTG-%04d', (int) Category::query()->max('id') + 1).'-'.random_int(10, 99)])->id;
    }

    private function date(string $value, int $line): ?string
    {
        if ($value === '') {
            return null;
        }

        try {
            // Excel stores real dates as the number of days since 1899-12-30.
            return is_numeric($value)
                ? CarbonImmutable::create(1899, 12, 30)->addDays((int) $value)->toDateString()
                : CarbonImmutable::parse($value)->toDateString();
        } catch (Throwable) {
            $this->fail($line, __('Tanggal kadaluarsa tidak valid. Gunakan format YYYY-MM-DD.'));
        }
    }

    private function fail(int $line, string $message): never
    {
        throw ValidationException::withMessages(['file' => __('Baris :line: :message', ['line' => $line, 'message' => $message])]);
    }
}
