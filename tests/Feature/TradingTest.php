<?php

use App\Models\CashEntry;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Services\Spreadsheet;
use App\Services\UploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('a sale updates stock and accounting using server prices', function () {
    $product = Product::factory()->create(['sell_price' => 10000, 'stock' => 10]);
    signIn($this->admin)->post(route('pos.open'), ['opening_cash' => 50000]);

    signIn($this->admin)->postJson(route('pos.store'), [
        'items' => [['product_id' => $product->id, 'quantity' => 3, 'price' => 1]],
        'discount' => 5000, 'payment_method' => 'cash', 'paid' => 30000,
    ])->assertCreated()->assertJson(['change' => 2250]);

    $sale = Sale::query()->sole();
    // (30.000 - 5.000) + 11% = 27.750
    expect($sale->total)->toBe(27750)->and($sale->tax)->toBe(2750)->and($product->fresh()->stock)->toBe(7);
    expect(CashEntry::query()->sole()->only('type', 'total', 'sale_id'))->toBe(['type' => 'in', 'total' => 27750, 'sale_id' => $sale->id]);
    signIn($this->admin)->get(route('sales.show', $sale))->assertOk()->assertSee($sale->number);

    signIn($this->admin)->post(route('pos.close'), ['closing_cash' => 77750]);
    expect(CashShift::query()->sole()->only('expected_cash', 'closing_cash'))->toBe(['expected_cash' => 77750, 'closing_cash' => 77750]);
});

test('an invalid sale changes nothing', function (array $input, bool $open) {
    $product = Product::factory()->create(['stock' => 2]);

    if ($open) {
        signIn($this->admin)->post(route('pos.open'), ['opening_cash' => 0]);
    }

    signIn($this->admin)->postJson(route('pos.store'), [
        'items' => [['product_id' => $product->id, 'quantity' => 1]], 'payment_method' => 'cash', 'paid' => 100000, ...$input,
        ...(isset($input['quantity']) ? ['items' => [['product_id' => $product->id, 'quantity' => $input['quantity']]]] : []),
    ])->assertUnprocessable();

    expect(Sale::query()->count())->toBe(0)->and($product->fresh()->stock)->toBe(2)->and(CashEntry::query()->count())->toBe(0);
})->with([
    'register closed' => [[], false],
    'more than the stock' => [['quantity' => 3], true],
    'not enough cash' => [['paid' => 1000], true],
    'discount above subtotal' => [['discount' => 10001], true],
]);

test('deleting a sale returns the stock and removes its accounting entry', function () {
    $product = Product::factory()->create(['stock' => 5]);
    signIn($this->admin)->post(route('pos.open'), ['opening_cash' => 0]);
    signIn($this->admin)->postJson(route('pos.store'), ['items' => [['product_id' => $product->id, 'quantity' => 2]], 'payment_method' => 'qris']);

    signIn($this->admin)->delete(route('sales.destroy', Sale::query()->sole()));

    expect($product->fresh()->stock)->toBe(5)->and(Sale::query()->count())->toBe(0)->and(CashEntry::query()->count())->toBe(0);
});

test('receiving a purchase adds stock, creates new products, and books the payment once', function () {
    $product = Product::factory()->create(['name' => 'Gula', 'stock' => 1]);
    signIn($this->admin)->post(route('purchases.store'), [
        'code' => 'PB-1', 'vendor_name' => 'Vendor', 'ppn' => '1',
        'items' => [
            ['name' => 'Gula', 'quantity' => 4, 'unit' => 'kg', 'price' => 10000],
            ['name' => 'Garam', 'quantity' => 2, 'unit' => 'pak', 'price' => 5000],
        ],
    ])->assertSessionHasNoErrors();
    $purchase = Purchase::query()->sole();
    expect($purchase->total)->toBe(55500)->and($product->fresh()->stock)->toBe(1);

    signIn($this->admin)->post(route('purchases.receive', $purchase));
    signIn($this->admin)->post(route('purchases.receive', $purchase))->assertSessionHasErrors('status');

    expect($product->fresh()->stock)->toBe(5)
        ->and(Product::query()->where('name', 'Garam')->sole()->stock)->toBe(2)
        ->and(CashEntry::query()->sole()->only('type', 'total'))->toBe(['type' => 'out', 'total' => 55500]);
    signIn($this->admin)->get(route('purchases.show', $purchase))->assertOk();
});

test('manual accounting entries calculate PPN and keep the proof private', function () {
    Storage::fake('local');
    signIn($this->admin)->post(route('accounting.store'), [
        'type' => 'out', 'date' => '2026-12-01', 'time' => '09:30', 'amount' => 100000, 'ppn' => '1', 'action' => 'continue',
        'proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
    ])->assertRedirect(route('accounting.create', ['type' => 'out']));

    $entry = CashEntry::query()->sole();
    expect($entry->total)->toBe(111000);
    Storage::disk('local')->assertExists($entry->proof);
    $url = UploadService::url($entry->proof);
    signIn($this->admin)->get($url)->assertOk();
    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('the accounting period filter limits the totals', function () {
    foreach (['2026-12-01 10:00' => 1000, '2026-12-20 10:00' => 500, '2025-12-20 10:00' => 70] as $date => $total) {
        CashEntry::create(['type' => 'in', 'occurred_at' => $date, 'amount' => $total, 'total' => $total]);
    }

    $received = fn (string $period): int => signIn($this->admin)->get(route('accounting.index', ['period' => $period, 'date' => '2026-12-20']))->viewData('received');

    expect(array_map($received, ['daily', 'monthly', 'yearly', 'all']))->toBe([500, 1500, 1500, 1570]);
});

test('products survive an Excel export and import', function () {
    $product = Product::factory()->create(['name' => 'Teh <manis> & "kental"', 'stock' => 7, 'expires_at' => '2027-01-31']);
    $file = signIn($this->admin)->get(route('products.export'))->assertOk()->getContent();
    $product->delete();

    signIn($this->admin)->post(route('products.import'), ['file' => UploadedFile::fake()->createWithContent('barang.xlsx', $file)])->assertSessionHasNoErrors();

    expect(Product::query()->sole())
        ->name->toBe('Teh <manis> & "kental"')->stock->toBe(7)->sell_price->toBe(10000)->expires_at->toDateString()->toBe('2027-01-31');
});

test('one bad row cancels the whole product import', function () {
    $file = app(Spreadsheet::class)->write(['Kode', 'Nama', 'Stok'], [['A1', 'Bagus', 3], ['A2', 'Rusak', 'banyak']]);

    signIn($this->admin)->post(route('products.import'), ['file' => UploadedFile::fake()->createWithContent('barang.xlsx', $file)])->assertSessionHasErrors('file');

    expect(Product::query()->count())->toBe(0);
});

test('downloads, labels, and reports work with data', function () {
    $product = Product::factory()->create();
    signIn($this->admin)->post(route('pos.open'), ['opening_cash' => 0]);
    signIn($this->admin)->postJson(route('pos.store'), ['items' => [['product_id' => $product->id, 'quantity' => 1]], 'payment_method' => 'debit']);

    signIn($this->admin)->get(route('reports.index'))->assertOk()->assertSee('Rp11.100');
    signIn($this->admin)->get(route('reports.index', ['from' => '2026-01-01', 'to' => '2026-12-31']))->assertOk();
    expect(signIn($this->admin)->get(route('sales.export', ['format' => 'pdf']))->assertOk()->getContent())->toStartWith('%PDF');
    signIn($this->admin)->get(route('reports.export'))->assertOk();
    signIn($this->admin)->get(route('products.history.export'))->assertOk();
    signIn($this->admin)->get(route('purchases.export'))->assertOk();

    foreach (['barcode', 'qr'] as $type) {
        signIn($this->admin)->get(route('products.labels', ['ids' => [$product->id], 'type' => $type]))->assertOk()->assertSee('<svg', false);
    }
});

test('editing a product keeps sales made while the form was open', function () {
    $product = Product::factory()->create(['stock' => 7]);

    signIn($this->admin)->put(route('products.update', $product), [
        ...$product->only('code', 'barcode', 'name', 'unit', 'sell_price', 'min_stock'), 'original_stock' => 10, 'stock' => 15,
    ])->assertSessionHasNoErrors();

    expect($product->fresh()->stock)->toBe(12);
});

test('purchase codes count up in order, also when two forms are open at once', function () {
    $this->travelTo('2026-12-23 10:00');
    $save = fn (string $code) => signIn($this->admin)->post(route('purchases.store'), [
        'code' => $code, 'vendor_name' => 'Vendor', 'items' => [['name' => 'Gula', 'quantity' => 1, 'unit' => 'kg', 'price' => 1000]],
    ])->assertSessionHasNoErrors();

    expect(Purchase::nextCode())->toBe('PB-20261223-0001');
    $save('PB-20261223-0001');
    $save('PB-20261223-0001');
    $save('NOTA-VENDOR-9');
    $this->travelTo('2026-12-24 10:00');

    expect(Purchase::query()->orderBy('id')->pluck('code')->all())->toBe(['PB-20261223-0001', 'PB-20261223-0002', 'NOTA-VENDOR-9'])
        ->and(Purchase::nextCode())->toBe('PB-20261224-0003');
});

test('the item name list saves and changes the category', function () {
    [$food, $drink] = Category::factory()->count(2)->create();
    $item = ['code' => 'BRG-1', 'name' => 'Garam'];

    signIn($this->admin)->post(route('master.product-names.store'), [...$item, 'category_id' => $food->id])->assertSessionHasNoErrors();
    $product = Product::query()->sole();
    expect($product->category_id)->toBe($food->id);

    signIn($this->admin)->put(route('master.product-names.update', $product), [...$item, 'category_id' => $drink->id])->assertSessionHasNoErrors();
    expect($product->fresh()->category_id)->toBe($drink->id);
    signIn($this->admin)->get(route('master.product-names.index'))->assertOk()->assertSee($drink->name);

    signIn($this->admin)->put(route('master.product-names.update', $product), [...$item, 'category_id' => 999999])->assertSessionHasErrors('category_id');
    expect($product->fresh()->category_id)->toBe($drink->id);
});

test('the home page shows sales for today and the last seven days', function () {
    $product = Product::factory()->create(['sell_price' => 10000, 'stock' => 10]);
    signIn($this->admin)->post(route('pos.open'), ['opening_cash' => 0]);
    $sell = fn (int $quantity) => signIn($this->admin)->postJson(route('pos.store'), [
        'items' => [['product_id' => $product->id, 'quantity' => $quantity]], 'payment_method' => 'debit',
    ])->assertCreated();

    $this->travel(-7)->days();
    $sell(1);
    $this->travelBack();
    $this->travel(-6)->days();
    $sell(2);
    $this->travelBack();
    $sell(3);

    $response = signIn($this->admin)->get(route('dashboard'))->assertOk()->assertViewHas('salesTotal', 33300)->assertViewHas('salesCount', 1);
    expect($response->viewData('week')->pluck('total')->all())->toBe([22200, 0, 0, 0, 0, 0, 33300]);
});

test('an import file without some columns keeps those values on existing products', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'code' => 'A1', 'barcode' => '899123', 'unit' => 'pak', 'sell_price' => 5000, 'stock' => 8, 'min_stock' => 3, 'category_id' => $category->id, 'expires_at' => '2027-01-31',
    ]);
    $file = app(Spreadsheet::class)->write(['Kode', 'Nama'], [['A1', 'Nama baru'], ['A2', 'Barang baru']]);

    signIn($this->admin)->post(route('products.import'), ['file' => UploadedFile::fake()->createWithContent('barang.xlsx', $file)])->assertSessionHasNoErrors();

    expect($product->fresh()->only('name', 'barcode', 'unit', 'sell_price', 'stock', 'min_stock', 'category_id'))
        ->toBe(['name' => 'Nama baru', 'barcode' => '899123', 'unit' => 'pak', 'sell_price' => 5000, 'stock' => 8, 'min_stock' => 3, 'category_id' => $category->id])
        ->and($product->fresh()->expires_at->toDateString())->toBe('2027-01-31')
        ->and(Product::query()->where('code', 'A2')->sole()->only('barcode', 'unit', 'stock'))->toBe(['barcode' => 'A2', 'unit' => 'pcs', 'stock' => 0]);
});

test('a product keeps its photo when the edit is refused', function () {
    Storage::fake('local');
    $photo = UploadedFile::fake()->create('lama.jpg', 1, 'image/jpeg')->store('uploads/products', 'local');
    $product = Product::factory()->create(['stock' => 7, 'photo' => $photo]);

    signIn($this->admin)->put(route('products.update', $product), [
        ...$product->only('code', 'barcode', 'name', 'unit', 'sell_price', 'min_stock'), 'original_stock' => 10, 'stock' => 0, 'photo' => UploadedFile::fake()->create('baru.jpg', 1, 'image/jpeg'),
    ])->assertSessionHasErrors('items');

    expect($product->fresh()->photo)->toBe($photo);
    Storage::disk('local')->assertExists($photo);
});

test('a code cannot be the barcode of another product', function () {
    Product::factory()->create(['code' => 'A1', 'barcode' => '899123']);
    $product = Product::factory()->create(['stock' => 0]);

    signIn($this->admin)->put(route('master.product-names.update', $product), ['code' => '899123', 'name' => 'Garam'])->assertSessionHasErrors('code');
    signIn($this->admin)->put(route('products.update', $product), [
        ...$product->only('name', 'unit', 'sell_price', 'min_stock', 'stock'), 'code' => '899123', 'barcode' => 'A1',
    ])->assertSessionHasErrors(['code', 'barcode']);
});
