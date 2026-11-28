<?php

namespace App\Models;

use App\Enums\ClientKind;
use EduLazaro\Larasearch\Concerns\HasSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasSearch;

    protected $fillable = ['name', 'kind', 'tax_id', 'email', 'phone'];

    // Los campos que encuentra el buscador de clientes.
    protected array $searchable = ['name', 'tax_id', 'email'];

    protected function casts(): array
    {
        return [
            'kind' => ClientKind::class,
        ];
    }

    public function matters(): HasMany
    {
        return $this->hasMany(Matter::class);
    }
}
