<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('position', 100)->nullable();
            $table->date('hired_at')->nullable();
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('username', 50)->unique();
            $table->string('role', 20)->default('user');
            $table->string('status', 20)->default('pending')->index();
            $table->string('pin')->nullable();
            $table->string('photo')->nullable();
            $table->string('locale', 5)->nullable();
        });

        Schema::create('trusted_ips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ip', 45);
            $table->timestamps();
            $table->unique(['user_id', 'ip']);
        });

        Schema::create('one_time_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 30);
            $table->string('code');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->timestamps();
            $table->unique(['user_id', 'purpose']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('event_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('level', 10)->index();
            $table->string('action', 50);
            $table->text('description');
            $table->string('device', 100)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('one_time_codes');
        Schema::dropIfExists('trusted_ips');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
            $table->dropColumn(['username', 'role', 'status', 'pin', 'photo', 'locale']);
        });
        Schema::dropIfExists('employees');
    }
};
