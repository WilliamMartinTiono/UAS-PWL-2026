<?php

use App\Models\EventLog;
use App\Models\OneTimeCode;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->restore = fn (string $sql, string $password = 'Rahasia#123') => signIn($this->admin)->post(route('backup.import'), [
        'file' => UploadedFile::fake()->createWithContent('cadangan.sql', $sql), 'current_password' => $password,
    ]);
});

test('an exported database can be restored', function () {
    $product = Product::factory()->create(['name' => "Kopi 'Asli'; \\ 165 g", 'stock' => 9]);
    $sql = signIn($this->admin)->get(route('backup.export'))->assertOk()->streamedContent();
    $product->delete();
    Product::factory()->create(['name' => 'Barang setelah cadangan']);

    ($this->restore)($sql)->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(Product::query()->sole()->only('name', 'stock'))->toBe(['name' => "Kopi 'Asli'; \\ 165 g", 'stock' => 9]);
    $this->assertGuest();
});

test('restoring a database ends every session and email code from before', function () {
    $user = User::factory()->create();
    $sql = signIn($this->admin)->get(route('backup.export'))->streamedContent();
    DB::table('sessions')->insert(['id' => 'sesi-lama', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    OneTimeCode::create(['user_id' => $user->id, 'purpose' => 'password_reset', 'code' => '123456', 'expires_at' => now()->addMinutes(10)]);

    ($this->restore)($sql)->assertSessionHasNoErrors();

    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse()->and(OneTimeCode::query()->exists())->toBeFalse();
});

test('a wrong password or an unknown file changes nothing', function (string $sql, string $password, string $field) {
    Product::factory()->create();

    ($this->restore)($sql, $password)->assertSessionHasErrors($field);

    expect(Product::query()->count())->toBe(1)->and(EventLog::query()->where('description', 'Database diimpor dari file cadangan')->exists())->toBeFalse();
})->with([
    'wrong password' => ["-- UAS-PWL-POS BACKUP v1\nDELETE FROM `products`;\n", 'Salah#12345', 'current_password'],
    'not a backup' => ["DELETE FROM `products`;\n", 'Rahasia#123', 'file'],
    'unknown statement after a valid one' => ["-- UAS-PWL-POS BACKUP v1\nDELETE FROM `products`;\nDROP TABLE `users`;\n", 'Rahasia#123', 'file'],
]);

test('only the admin can export the database', function () {
    signIn(User::factory()->create())->get(route('backup.export'))->assertForbidden();
});
