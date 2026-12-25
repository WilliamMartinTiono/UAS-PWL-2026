<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'registered_at', 'address', 'phone'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['registered_at' => 'date'];
    }
}
