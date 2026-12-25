<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'position', 'hired_at', 'permissions'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['hired_at' => 'date', 'permissions' => 'array'];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }
}
