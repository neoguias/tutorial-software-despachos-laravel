<?php

namespace Tests\Feature;

use App\Livewire\Forms\MatterForm;
use App\Models\Client;
use App\Models\Matter;
use App\Models\User;
use App\Notifications\DeadlinesDue;
use Database\Seeders\HolidaySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LawFirmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Las páginas usan @vite: sin esto los tests pedirían haber compilado antes los assets.
        $this->withoutVite();

        // Un sábado de noviembre de 2026, con los festivos de Sevilla de verdad.
        $this->travelTo('2026-11-28 10:00');
        $this->seed(HolidaySeeder::class);
    }

    private function lawyer(string $name = 'Lucía Arcos'): User
    {
        return User::create(['name' => $name, 'email' => Str::slug($name).'@arcosabogados.test', 'password' => Str::random(32)]);
    }

    private function matter(array $overrides = []): Matter
    {
        return Matter::create($overrides + [
            'reference' => '2026/001',
            'title' => 'Reclamación de cantidad',
            'client_id' => Client::create(['name' => 'Talleres Giralda, S.L.', 'kind' => 'company'])->id,
            'user_id' => (User::first() ?? $this->lawyer())->id,
            'procedure' => 'ordinary',
        ]);
    }

    public function test_a_usual_deadline_fills_the_form_and_saves_its_due_date(): void
    {
        $matter = $this->matter();

        Livewire::test('pages::matter', ['matter' => $matter])
            ->set('form.preset', '4')
            ->assertSet('form.action', 'Recurso de apelación')
            ->assertSet('form.days', 20)
            ->set('form.notified_on', '2026-11-27')
            ->call('save')
            ->assertHasNoErrors();

        // Veinte días desde el 27 de noviembre: se saltan el 7 y el 8 de diciembre y la Navidad.
        $this->assertSame('2027-01-12', $matter->deadlines()->first()->due_on->toDateString());
    }

    public function test_a_notification_cannot_be_in_the_future(): void
    {
        Livewire::test('pages::matter', ['matter' => $this->matter()])
            ->set('form.action', 'Recurso de reposición')
            ->set('form.days', 5)
            ->set('form.notified_on', '2026-11-30')
            ->call('save')
            ->assertHasErrors(['form.notified_on']);
    }

    public function test_a_new_local_holiday_moves_the_open_deadlines_that_cross_it(): void
    {
        $matter = $this->matter();
        $open = $matter->deadlines()->create(['action' => 'Recurso de reposición', 'notified_on' => '2026-11-27', 'days' => 5, 'due_on' => '2026-12-04']);
        $done = $matter->deadlines()->create(['action' => 'Recurso de reposición', 'notified_on' => '2026-11-27', 'days' => 5, 'due_on' => '2026-12-04', 'completed_at' => now()]);

        Livewire::test('pages::holidays')
            ->set('date', '2026-12-02')
            ->set('name', 'Fiesta local de prueba')
            ->set('scope', 'local')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('2026-12-09', $open->fresh()->due_on->toDateString());
        $this->assertSame('2026-12-04', $done->fresh()->due_on->toDateString());
    }

    public function test_the_agenda_shows_the_pending_deadlines_of_the_coming_days(): void
    {
        $matter = $this->matter();
        $matter->deadlines()->create(['action' => 'Plazo de esta semana', 'notified_on' => '2026-11-27', 'days' => 5, 'due_on' => '2026-12-04']);
        $matter->deadlines()->create(['action' => 'Plazo de enero', 'notified_on' => '2026-11-27', 'days' => 20, 'due_on' => '2027-01-12']);
        $matter->deadlines()->create(['action' => 'Plazo ya presentado', 'notified_on' => '2026-11-27', 'days' => 5, 'due_on' => '2026-12-04', 'completed_at' => now()]);

        Livewire::test('pages::agenda')
            ->assertSee('Plazo de esta semana')
            ->assertDontSee('Plazo de enero')
            ->assertDontSee('Plazo ya presentado');
    }

    public function test_a_deadline_can_be_marked_as_filed_from_the_agenda(): void
    {
        $deadline = $this->matter()->deadlines()->create(['action' => 'Recurso de reposición', 'notified_on' => '2026-11-27', 'days' => 5, 'due_on' => '2026-12-04']);

        Livewire::test('pages::agenda')->call('complete', $deadline->id);

        $this->assertNotNull($deadline->fresh()->completed_at);
    }

    public function test_matters_are_found_by_client_name(): void
    {
        $this->matter();
        $this->matter([
            'reference' => '2026/002',
            'title' => 'Desahucio por falta de pago',
            'client_id' => Client::create(['name' => 'Rocío Márquez Delgado', 'kind' => 'person'])->id,
        ]);

        Livewire::test('pages::matters')
            ->set('search', 'rocio')
            ->assertSee('Desahucio por falta de pago')
            ->assertDontSee('Reclamación de cantidad');
    }

    public function test_new_matters_take_the_next_number_of_the_year(): void
    {
        $this->assertSame('2026/001', MatterForm::nextReference());

        $this->matter(['reference' => '2026/045']);

        $this->assertSame('2026/046', MatterForm::nextReference());
    }

    public function test_each_lawyer_gets_an_email_with_the_deadlines_about_to_expire(): void
    {
        Notification::fake();

        $lucia = $this->lawyer('Lucía Arcos');
        $javier = $this->lawyer('Javier Ortega');
        $clientId = Client::create(['name' => 'Aceitunas del Aljarafe, S.A.', 'kind' => 'company'])->id;

        // El de Lucía vence el martes 1: le quedan dos días hábiles. El de Javier vence en enero.
        $this->matter(['reference' => '2026/010', 'client_id' => $clientId, 'user_id' => $lucia->id])->deadlines()
            ->create(['action' => 'Alegaciones', 'notified_on' => '2026-11-24', 'days' => 5, 'due_on' => '2026-12-01']);
        $this->matter(['reference' => '2026/011', 'client_id' => $clientId, 'user_id' => $javier->id])->deadlines()
            ->create(['action' => 'Recurso de apelación', 'notified_on' => '2026-11-27', 'days' => 20, 'due_on' => '2027-01-12']);

        $this->artisan('deadlines:remind')->assertSuccessful();

        Notification::assertSentTo($lucia, DeadlinesDue::class, fn (DeadlinesDue $notification) => $notification->deadlines->count() === 1);
        Notification::assertNotSentTo($javier, DeadlinesDue::class);
    }
}
