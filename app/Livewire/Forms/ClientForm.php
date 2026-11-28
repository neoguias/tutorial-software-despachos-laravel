<?php

namespace App\Livewire\Forms;

use App\Enums\ClientKind;
use App\Models\Client;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ClientForm extends Form
{
    public string $name = '';

    public string $kind = 'person';

    public string $tax_id = '';

    public string $email = '';

    public string $phone = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'kind' => ['required', Rule::enum(ClientKind::class)],
            'tax_id' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function store(): Client
    {
        $client = Client::create($this->validate());

        $this->reset();

        return $client;
    }
}
