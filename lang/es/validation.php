<?php

// Solo los mensajes que usa el despacho. Para el resto, publica los ficheros de idioma completos.
return [
    'required' => 'Rellena :attribute.',
    'integer' => ':Attribute tiene que ser un número entero.',
    'boolean' => ':Attribute tiene que ser sí o no.',
    'min' => ['numeric' => ':Attribute tiene que ser como mínimo :min.'],
    'max' => [
        'numeric' => ':Attribute no puede pasar de :max.',
        'string' => ':Attribute no puede tener más de :max caracteres.',
    ],
    'unique' => ':Attribute ya está en uso.',
    'enum' => 'Elige :attribute de la lista.',
    'exists' => 'Elige :attribute de la lista.',
    'email' => 'Ese email no es válido.',
    'date' => ':Attribute no es una fecha válida.',
    'before_or_equal' => ':Attribute no puede ser posterior a hoy.',

    'attributes' => [
        'reference' => 'el número de expediente',
        'title' => 'el asunto',
        'client_id' => 'el cliente',
        'user_id' => 'el abogado responsable',
        'procedure' => 'el procedimiento',
        'court' => 'el juzgado',
        'case_number' => 'el número de autos',
        'name' => 'el nombre',
        'kind' => 'el tipo de cliente',
        'tax_id' => 'el NIF',
        'email' => 'el email',
        'phone' => 'el teléfono',
        'action' => 'el trámite',
        'notified_on' => 'la fecha de notificación',
        'days' => 'los días',
        'urgent' => 'la casilla de urgente',
        'date' => 'el día',
        'scope' => 'el ámbito',
    ],
];
