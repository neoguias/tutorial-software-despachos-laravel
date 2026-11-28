<?php

namespace App\Console\Commands;

use App\Enums\DeadlineState;
use App\Models\Deadline;
use App\Notifications\DeadlinesDue;
use App\Support\JudicialCalendar;
use Illuminate\Console\Command;

class RemindDeadlines extends Command
{
    protected $signature = 'deadlines:remind';

    protected $description = 'Avisa por email a cada abogado de sus plazos a punto de vencer';

    public function handle(): int
    {
        $calendar = JudicialCalendar::fromDatabase();
        $urgentStates = [DeadlineState::Soon, DeadlineState::DueToday, DeadlineState::GraceDay];

        // Los plazos abiertos que están en sus últimos días hábiles, vencen hoy o siguen en el
        // día de gracia, agrupados por el abogado responsable del expediente.
        $byLawyer = Deadline::pending()
            ->with(['matter.client', 'matter.lawyer'])
            ->orderBy('due_on')
            ->get()
            ->filter(fn (Deadline $deadline) => in_array($deadline->state($calendar), $urgentStates, true))
            ->groupBy(fn (Deadline $deadline) => $deadline->matter->user_id);

        foreach ($byLawyer as $deadlines) {
            $deadlines->first()->matter->lawyer->notify(new DeadlinesDue($deadlines, $calendar));
        }

        $this->info("Avisos enviados: {$byLawyer->count()}.");

        return self::SUCCESS;
    }
}
