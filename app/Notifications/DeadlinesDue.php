<?php

namespace App\Notifications;

use App\Enums\DeadlineState;
use App\Models\Deadline;
use App\Support\JudicialCalendar;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * El correo de cada mañana para un abogado: sus plazos que vencen en los próximos días hábiles,
 * los que vencen hoy y los que aún se pueden presentar en el día de gracia.
 */
class DeadlinesDue extends Notification
{
    /**
     * @param  Collection<int, Deadline>  $deadlines
     */
    public function __construct(public Collection $deadlines, public JudicialCalendar $calendar) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $count = $this->deadlines->count();

        $message = (new MailMessage)
            ->subject($count > 1 ? "Tienes {$count} plazos a punto de vencer" : 'Tienes un plazo a punto de vencer')
            ->greeting("Buenos días, {$notifiable->name}:");

        foreach ($this->deadlines as $deadline) {
            $dueOn = $deadline->due_on->isoFormat('dddd D [de] MMMM');
            $filing = $deadline->filingDeadline($this->calendar)->isoFormat('dddd D [a las] HH:mm');

            $when = match ($deadline->state($this->calendar)) {
                DeadlineState::GraceDay => "Venció el {$dueOn}. Aún se puede presentar hasta el {$filing}.",
                DeadlineState::DueToday => "Vence hoy. Se puede presentar hasta el {$filing}.",
                default => "Vence el {$dueOn}.",
            };

            $message->line("**{$deadline->matter->reference}** · {$deadline->action} ({$deadline->matter->client->name}). {$when}");
        }

        return $message
            ->action('Abrir la agenda', route('agenda', ['lawyer' => $notifiable->id]))
            ->salutation("Un saludo,\n\n".config('firm.name'));
    }
}
