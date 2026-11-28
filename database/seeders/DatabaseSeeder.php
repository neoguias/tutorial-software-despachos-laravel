<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Matter;
use App\Models\User;
use App\Support\JudicialCalendar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Arcos Abogados, un despacho inventado de Sevilla: tres abogados, seis clientes y sus
 * expedientes. Las notificaciones se fechan contando hacia atrás desde hoy, así que la agenda
 * siempre tiene plazos que enseñar.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(HolidaySeeder::class);

        [$lucia, $javier, $marta] = collect([
            ['name' => 'Lucía Arcos', 'email' => 'lucia@arcosabogados.test'],
            ['name' => 'Javier Ortega', 'email' => 'javier@arcosabogados.test'],
            ['name' => 'Marta Ruiz', 'email' => 'marta@arcosabogados.test'],
        ])->map(fn (array $lawyer) => User::create([...$lawyer, 'password' => Str::random(32)]))->all();

        $giralda = Client::create(['name' => 'Talleres Giralda, S.L.', 'kind' => 'company', 'email' => 'administracion@talleresgiralda.test', 'phone' => '954 000 101']);
        $community = Client::create(['name' => 'Comunidad de Propietarios Calle Feria 14', 'kind' => 'company', 'email' => 'presidencia@feria14.test']);
        $aljarafe = Client::create(['name' => 'Aceitunas del Aljarafe, S.A.', 'kind' => 'company', 'email' => 'legal@aceitunasaljarafe.test', 'phone' => '954 000 202']);
        $rocio = Client::create(['name' => 'Rocío Márquez Delgado', 'kind' => 'person', 'tax_id' => '00000001R', 'email' => 'rocio.marquez@correo.test', 'phone' => '600 000 301']);
        $antonio = Client::create(['name' => 'Antonio Benítez Ruiz', 'kind' => 'person', 'tax_id' => '00000002W', 'phone' => '600 000 302']);
        $carmen = Client::create(['name' => 'Carmen Velasco Ortiz', 'kind' => 'person', 'tax_id' => '00000003A', 'email' => 'carmen.velasco@correo.test']);

        $calendar = JudicialCalendar::fromDatabase();

        // Cada expediente con sus plazos: el trámite, hace cuántos días se notificó y los días hábiles.
        $matters = [
            [$giralda, $lucia, '2026/031', 'Reclamación de cantidad a Construcciones Itálica', 'ordinary', 'Juzgado de Primera Instancia n.º 11 de Sevilla', '1458/2026', [
                ['Recurso de reposición contra la diligencia de ordenación', 2, 5],
            ]],
            [$community, $javier, '2026/034', 'Monitorio por cuotas impagadas del 2.º B', 'payment_order', 'Juzgado de Primera Instancia n.º 2 de Sevilla', '2210/2026', [
                ['Alegaciones requeridas por diligencia de ordenación', 6, 5],
            ]],
            [$antonio, $marta, '2026/036', 'Daños en vehículo por la colisión en la SE-30', 'verbal', 'Juzgado de Primera Instancia n.º 7 de Sevilla', '1877/2026', [
                ['Contestación a la demanda (juicio verbal)', 8, 10],
            ]],
            [$rocio, $lucia, '2026/038', 'Vicios ocultos en la compraventa de una vivienda en Triana', 'ordinary', 'Juzgado de Primera Instancia n.º 4 de Sevilla', '1590/2026', [
                ['Recurso de apelación', 12, 20],
            ]],
            [$aljarafe, $javier, '2026/040', 'Ejecución de sentencia contra Distribuciones Bética', 'enforcement', 'Juzgado de Primera Instancia n.º 11 de Sevilla', '640/2026', [
                ['Alegaciones a la oposición a la ejecución', 4, 5],
            ]],
            [$carmen, $marta, '2026/041', 'Oposición a un monitorio de una entidad financiera', 'payment_order', 'Juzgado de Primera Instancia n.º 2 de Sevilla', '2350/2026', [
                ['Pago u oposición en el monitorio', 1, 20],
            ]],
            [$giralda, $lucia, '2026/043', 'Reclamación a la aseguradora por el incendio del taller', 'ordinary', null, null, []],
            [$aljarafe, $javier, '2026/044', 'Demanda de un distribuidor por resolución del contrato', 'ordinary', 'Juzgado de Primera Instancia n.º 9 de Sevilla', '2412/2026', [
                ['Contestación a la demanda (juicio ordinario)', 20, 20],
            ]],
        ];

        foreach ($matters as [$client, $lawyer, $reference, $title, $procedure, $court, $caseNumber, $deadlines]) {
            $matter = Matter::create([
                'reference' => $reference,
                'title' => $title,
                'client_id' => $client->id,
                'user_id' => $lawyer->id,
                'procedure' => $procedure,
                'court' => $court,
                'case_number' => $caseNumber,
            ]);

            foreach ($deadlines as [$action, $daysAgo, $days]) {
                $notifiedOn = today()->subDays($daysAgo);

                $matter->deadlines()->create([
                    'action' => $action,
                    'notified_on' => $notifiedOn,
                    'days' => $days,
                    'due_on' => $calendar->dueDate($notifiedOn, $days),
                ]);
            }
        }

        // Un asunto del año pasado, ya archivado, con su plazo presentado.
        $closed = Matter::create([
            'reference' => '2025/112',
            'title' => 'Reclamación por el accidente de tráfico en la A-49',
            'client_id' => $antonio->id,
            'user_id' => $marta->id,
            'procedure' => 'verbal',
            'court' => 'Juzgado de Primera Instancia n.º 7 de Sevilla',
            'case_number' => '3015/2025',
            'status' => 'closed',
        ]);

        $closed->deadlines()->create([
            'action' => 'Recurso de apelación',
            'notified_on' => '2025-10-14',
            'days' => 20,
            'due_on' => $calendar->dueDate(Carbon::parse('2025-10-14'), 20),
            'completed_at' => '2025-11-05 12:30:00',
        ]);
    }
}
