<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OneTimeCode extends Model
{
    protected $fillable = ['user_id', 'purpose', 'code', 'attempts', 'expires_at'];

    protected $hidden = ['code'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['code' => 'hashed', 'expires_at' => 'datetime'];
    }
}
