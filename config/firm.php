<?php

return [

    // El despacho de ejemplo del tutorial. Es inventado, igual que sus clientes y sus asuntos.
    'name' => 'Arcos Abogados',

    // Dónde tiene su sede. Los festivos autonómicos y locales que cuentan para los plazos son
    // los de aquí, porque son los del juzgado en el que se presentan los escritos.
    'region' => 'Andalucía',
    'locality' => 'Sevilla',

    // Cuántos días naturales enseña la agenda y con cuántos días hábiles de margen avisa el
    // correo de cada mañana.
    'agenda_days' => 15,
    'reminder_business_days' => 3,

    // Los trámites más habituales de un despacho de civil, con su plazo en días hábiles y el
    // artículo de la Ley de Enjuiciamiento Civil que lo fija.
    'presets' => [
        ['action' => 'Contestación a la demanda (juicio ordinario)', 'days' => 20, 'article' => '404.1'],
        ['action' => 'Contestación a la demanda (juicio verbal)', 'days' => 10, 'article' => '438.1'],
        ['action' => 'Pago u oposición en el monitorio', 'days' => 20, 'article' => '815.1'],
        ['action' => 'Recurso de reposición', 'days' => 5, 'article' => '452.1'],
        ['action' => 'Recurso de apelación', 'days' => 20, 'article' => '458.1'],
        ['action' => 'Oposición a la ejecución', 'days' => 10, 'article' => '556.1'],
    ],

];
