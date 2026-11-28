<?php

namespace Database\Seeders;

use App\Enums\HolidayScope;
use App\Models\Holiday;
use Illuminate\Database\Seeder;

/**
 * Los festivos de Sevilla en 2026 y 2027.
 *
 * Los nacionales y el Día de Andalucía son la columna de Andalucía en las resoluciones de la
 * Dirección General de Trabajo (BOE-A-2025-21667 para 2026 y BOE-A-2026-21254 para 2027). Los
 * locales de 2026 están en el BOJA núm. 197, de 14 de octubre de 2025. Los locales de 2027 aún
 * no se han publicado y se añaden desde la pantalla de festivos cuando salgan.
 */
class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $national = [
            '2026-01-01' => 'Año Nuevo',
            '2026-01-06' => 'Epifanía del Señor',
            '2026-04-02' => 'Jueves Santo',
            '2026-04-03' => 'Viernes Santo',
            '2026-05-01' => 'Fiesta del Trabajo',
            '2026-08-15' => 'Asunción de la Virgen',
            '2026-10-12' => 'Fiesta Nacional de España',
            '2026-11-02' => 'Día siguiente a Todos los Santos',
            '2026-12-07' => 'Lunes siguiente al Día de la Constitución Española',
            '2026-12-08' => 'Inmaculada Concepción',
            '2026-12-25' => 'Natividad del Señor',
            '2027-01-01' => 'Año Nuevo',
            '2027-01-06' => 'Epifanía del Señor',
            '2027-03-25' => 'Jueves Santo',
            '2027-03-26' => 'Viernes Santo',
            '2027-05-01' => 'Fiesta del Trabajo',
            '2027-08-16' => 'Lunes siguiente a la Asunción de la Virgen',
            '2027-10-12' => 'Fiesta Nacional de España',
            '2027-11-01' => 'Todos los Santos',
            '2027-12-06' => 'Día de la Constitución Española',
            '2027-12-08' => 'Inmaculada Concepción',
            '2027-12-25' => 'Natividad del Señor',
        ];

        $regional = [
            '2026-02-28' => 'Día de Andalucía',
            '2027-03-01' => 'Día de Andalucía',
        ];

        $local = [
            '2026-04-22' => 'Miércoles de Feria',
            '2026-06-04' => 'Corpus Christi',
        ];

        foreach ([HolidayScope::National->value => $national, HolidayScope::Regional->value => $regional, HolidayScope::Local->value => $local] as $scope => $holidays) {
            foreach ($holidays as $date => $name) {
                Holiday::create(['date' => $date, 'name' => $name, 'scope' => $scope]);
            }
        }
    }
}
