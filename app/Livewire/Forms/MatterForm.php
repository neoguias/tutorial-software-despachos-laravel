<?php

namespace App\Livewire\Forms;

use App\Enums\ProcedureType;
use App\Models\Matter;
use Illuminate\Validation\Rule;
use Livewire\Form;

class MatterForm extends Form
{
    public string $reference = '';

    public string $title = '';

    public ?int $client_id = null;

    public ?int $user_id = null;

    public string $procedure = 'ordinary';

    public string $court = '';

    public string $case_number = '';

    protected function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:20', Rule::unique('matters', 'reference')],
            'title' => ['required', 'string', 'max:160'],
            'client_id' => ['required', Rule::exists('clients', 'id')],
            'user_id' => ['required', Rule::exists('users', 'id')],
            'procedure' => ['required', Rule::enum(ProcedureType::class)],
            'court' => ['nullable', 'string', 'max:120'],
            'case_number' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * El número que toca: el año y el siguiente de la serie, como 2026/046.
     */
    public static function nextReference(): string
    {
        $year = now()->year;
        $last = Matter::where('reference', 'like', "{$year}/%")->max('reference');
        $sequence = $last ? (int) str($last)->after('/')->toString() + 1 : 1;

        return sprintf('%d/%03d', $year, $sequence);
    }

    public function store(): Matter
    {
        $matter = Matter::create($this->validate());

        $this->reset();

        return $matter;
    }
}
