<?php

use App\Models\Employee;
use App\Models\Product;
use App\Models\User;
use App\Services\UploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

$pages = [
    'dashboard', 'pos.index', 'products.index', 'products.create', 'products.history', 'purchases.index', 'purchases.create', 'sales.index',
    'accounting.index', 'accounting.create', 'reports.index', 'master.suppliers.index', 'master.categories.index', 'master.product-names.index',
    'master.employees.index', 'users.index', 'users.create', 'logs.index', 'settings.edit', 'profile.edit',
];

test('guests are sent to the login page', function (string $page) {
    $this->get(route($page))->assertRedirect(route('login'));
})->with($pages);

test('the admin can open every page in both languages', function (string $page) {
    $admin = User::factory()->admin()->create();
    Product::factory()->create(['min_stock' => 20, 'expires_at' => today()]);

    signIn($admin)->get(route($page))->assertOk();
    $admin->update(['locale' => 'en']);
    signIn($admin)->get(route($page))->assertOk();
})->with($pages);

test('a user without access rights is refused', function (string $page) {
    signIn(User::factory()->create())->get(route($page))->assertForbidden();
})->with(array_values(array_diff($pages, ['dashboard', 'profile.edit'])));

test('each action needs its own right', function () {
    $product = Product::factory()->create();
    $viewer = User::factory()->withAccess(['products' => ['view']])->create();

    signIn($viewer)->get(route('products.index'))->assertOk();
    signIn($viewer)->delete(route('products.destroy', $product))->assertForbidden();
    $this->assertModelExists($product);

    $deleter = User::factory()->withAccess(['products' => ['view', 'delete']])->create();
    signIn($deleter)->delete(route('products.destroy', $product))->assertRedirect();
    $this->assertModelMissing($product);
});

test('the admin approves a pending account', function () {
    $user = User::factory()->pending()->create();

    signIn(User::factory()->admin()->create())->patch(route('users.status', $user->employee), ['status' => 'active']);

    expect($user->fresh()->status)->toBe('active')->and($user->employee->fresh()->hired_at->isToday())->toBeTrue();
});

test('rejecting a registration frees the employee ID', function () {
    $user = User::factory()->pending()->create();

    signIn(User::factory()->admin()->create())->delete(route('users.reject', $user->employee));

    $this->assertModelMissing($user);
    $this->assertModelExists($user->employee);
});

test('unknown modules and actions are not stored as access rights', function () {
    signIn(User::factory()->admin()->create())->post(route('users.store'), [
        'code' => 'KRY-9', 'permissions' => ['products' => ['update', 'terbang'], 'users' => ['view']],
    ]);

    expect(Employee::query()->where('code', 'KRY-9')->sole()->permissions)->toBe(['products' => ['view', 'update']]);
});

test('the admin account cannot be suspended or deleted', function () {
    $admin = User::factory()->admin()->create();

    signIn($admin)->patch(route('users.status', $admin->employee), ['status' => 'suspended'])->assertForbidden();
    signIn($admin)->delete(route('users.destroy', $admin->employee))->assertForbidden();
});

test('purchase and accounting files need access to their module', function (string $folder, string $module) {
    Storage::fake('local');
    $url = UploadService::url(UploadedFile::fake()->create('bukti.jpg', 1, 'image/jpeg')->store("uploads/{$folder}", 'local'));
    $cashier = User::factory()->withAccess(['pos' => ['view']])->create();
    $clerk = User::factory()->withAccess([$module => ['view']])->create();

    signIn($cashier)->get($url)->assertForbidden();
    signIn($clerk)->get($url)->assertOk();
})->with([['purchases', 'purchases'], ['accounting', 'accounting']]);
