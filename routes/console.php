<?php

use Illuminate\Support\Facades\Schedule;

// De lunes a viernes, antes de que abra el despacho, cada abogado recibe sus plazos más cercanos.
Schedule::command('deadlines:remind')->weekdays()->at('08:00');
