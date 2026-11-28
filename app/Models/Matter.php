<?php

namespace App\Models;

use App\Enums\MatterStatus;
use App\Enums\ProcedureType;
use EduLazaro\Larasearch\Concerns\HasSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Un expediente: el asunto de un cliente que lleva un abogado del despacho, con el juzgado y
 * el número de autos cuando ya está en los tribunales.
 */
class Matter extends Model
{
    use HasSearch;

    protected $fillable = ['reference', 'title', 'client_id', 'user_id', 'procedure', 'court', 'case_number', 'status'];

    // Un expediente nuevo nace abierto, también antes de guardarlo.
    protected $attributes = ['status' => 'open'];

    // Los campos que encuentra el buscador de expedientes, incluido el nombre del cliente.
    protected array $searchable = ['reference', 'title', 'case_number', 'client.name'];

    protected function casts(): array
    {
        return [
            'procedure' => ProcedureType::class,
            'status' => MatterStatus::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lawyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function deadlines(): HasMany
    {
        return $this->hasMany(Deadline::class)->orderBy('due_on');
    }

    /**
     * El próximo plazo sin presentar, el que importa en el listado.
     */
    public function nextDeadline(): HasOne
    {
        return $this->hasOne(Deadline::class)->ofMany(['due_on' => 'min'], fn ($query) => $query->whereNull('completed_at'));
    }
}
