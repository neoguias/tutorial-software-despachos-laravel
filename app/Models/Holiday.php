<?php

namespace App\Models;

use App\Enums\HolidayScope;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['date', 'name', 'scope'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'scope' => HolidayScope::class,
        ];
    }
}
