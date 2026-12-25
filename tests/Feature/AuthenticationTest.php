<?php

use App\Mail\NoticeMail;
use App\Models\Employee;
use App\Models\EventLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('a first login asks for a new PIN before any page opens', function () {
    $user = User::factory()->create(['pin' => null]);

    $this->post(route('login'), ['login' => $user->username, 'password' => 'Rahasia#123'])->assertRedirect(route('pin.show'));
    $this->get(route('dashboard'))->assertRedirect(route('pin.show'));
    $this->post(route('pin.store'), ['pin' => '654321', 'pin_confirmation' => '654321'])->assertRedirect();
    $this->get(route('dashboard'))->assertOk();

    expect(Hash::check('654321', $user->fresh()->pin))->toBeTrue();
});

test('three wrong passwords lock the account for five minutes', function () {
    $user = User::factory()->create();
    $login = fn (string $name, string $password) => $this->post(route('login'), ['login' => $name, 'password' => $password]);

    $login($user->username, 'salah')->assertSessionHasErrors(['login' => 'Username atau password salah. Sisa percobaan: 2.']);
    $login($user->email, 'salah');
    $login($user->username, 'salah')->assertSessionHasErrors(['login' => 'Terlalu banyak percobaan. Tunggu 5 menit sebelum login lagi.']);
    $login($user->username, 'Rahasia#123');
    $this->assertGuest();

    $this->travel(301)->seconds();
    $login($user->username, 'Rahasia#123');
    $this->assertAuthenticatedAs($user);
});

test('a pending account never gets an authenticated session', function () {
    $user = User::factory()->pending()->create();

    $this->post(route('login'), ['login' => $user->username, 'password' => 'Rahasia#123'])
        ->assertSessionHasErrors(['login' => 'Akun kamu masih menunggu persetujuan admin.']);

    $this->assertGuest();
});

test('an account suspended while signed in is signed out on its next request', function () {
    $user = User::factory()->create();
    signIn($user)->get(route('dashboard'))->assertOk();
    $user->forceFill(['status' => 'suspended'])->save();

    $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('three wrong PINs end the session', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    foreach (range(1, 3) as $_) {
        $this->post(route('pin.store'), ['pin' => '000000']);
    }

    $this->assertGuest();
    $this->actingAs($user)->post(route('pin.store'), ['pin' => '123456'])->assertSessionHasErrors('pin');
});

test('an admin on a new IP must enter the emailed code', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $admin->trustedIps()->create(['ip' => '10.0.0.1']);

    $this->post(route('login'), ['login' => $admin->username, 'password' => 'Rahasia#123'])->assertRedirect(route('admin-verification.show'));
    $this->assertGuest();
    expect(EventLog::query()->where('action', 'login-anomaly')->exists())->toBeTrue();

    $code = Mail::sent(NoticeMail::class)->first()->code;
    $this->post(route('admin-verification.store'), ['code' => $code === '111111' ? '222222' : '111111'])->assertSessionHasErrors('code');
    $this->post(route('admin-verification.store'), ['code' => $code])->assertRedirect(route('pin.show'));
    $this->assertAuthenticatedAs($admin);
});

test('the same computer over IPv4 and IPv6 is not a new IP', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $admin->trustedIps()->create(['ip' => '::1']);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->post(route('login'), ['login' => $admin->username, 'password' => 'Rahasia#123'])->assertRedirect(route('pin.show'));

    Mail::assertNothingSent();
});

test('registration stores a pending account and emails the admin', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->post(route('register'), registration(['employee_code' => $employee->code]))->assertRedirect(route('login'));

    $user = User::query()->where('username', 'budi_kasir')->sole();
    expect($user->status)->toBe('pending')->and($user->role)->toBe('user')->and($user->employee_id)->toBe($employee->id);
    Mail::assertSent(NoticeMail::class, fn (NoticeMail $mail) => $mail->hasTo($admin->email));
    $this->assertGuest();
});

test('registration rejects invalid input', function (array $input, string $field) {
    User::factory()->create(['username' => 'dipakai', 'email' => 'dipakai@example.com']);
    $employee = Employee::factory()->create();

    $this->post(route('register'), registration(['employee_code' => $employee->code, ...$input]))->assertSessionHasErrors($field);
})->with([
    'username taken' => [['username' => 'dipakai'], 'username'],
    'email taken' => [['email' => 'dipakai@example.com'], 'email'],
    'unknown employee ID' => [['employee_code' => 'TIDAK-ADA'], 'employee_code'],
    'password without symbol' => [['password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123'], 'password'],
    'password without uppercase' => [['password' => 'rahasia#123', 'password_confirmation' => 'rahasia#123'], 'password'],
    'password not repeated' => [['password_confirmation' => 'Lain#12345'], 'password'],
]);

test('an employee ID can only be used once', function () {
    $user = User::factory()->create();

    $this->post(route('register'), registration(['employee_code' => $user->employee->code]))->assertSessionHasErrors('employee_code');
});

test('the emailed OTP opens the new password page', function () {
    Mail::fake();
    $user = User::factory()->create();

    $this->get(route('password.edit'))->assertRedirect(route('password.request'));
    $this->post(route('password.send'), ['email' => $user->email])->assertRedirect(route('password.code'));
    $code = Mail::sent(NoticeMail::class)->first()->code;
    $this->post(route('password.verify'), ['email' => $user->email, 'code' => $code])->assertRedirect(route('password.edit'));
    $this->put(route('password.update'), ['password' => 'Baru#98765', 'password_confirmation' => 'Baru#98765'])->assertRedirect(route('login'));

    expect(Hash::check('Baru#98765', $user->fresh()->password))->toBeTrue()->and($user->fresh()->pin)->toBeNull();
});

test('an OTP stops working after five wrong guesses', function () {
    Mail::fake();
    $user = User::factory()->create();
    $this->post(route('password.send'), ['email' => $user->email]);
    $code = Mail::sent(NoticeMail::class)->first()->code;

    foreach (range(1, 5) as $_) {
        $this->post(route('password.verify'), ['email' => $user->email, 'code' => $code === '111111' ? '222222' : '111111']);
    }

    $this->post(route('password.verify'), ['email' => $user->email, 'code' => $code])->assertSessionHasErrors('code');
});

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function registration(array $overrides): array
{
    return [
        'name' => 'Budi', 'username' => 'budi_kasir', 'email' => 'budi@example.com',
        'password' => 'Rahasia#123', 'password_confirmation' => 'Rahasia#123', ...$overrides,
    ];
}
