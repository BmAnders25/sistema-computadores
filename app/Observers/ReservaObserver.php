<?php

namespace App\Observers;

use App\Models\Reserva;
use App\Notifications\ReservaEstadoActualizado;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class ReservaObserver implements ShouldHandleEventsAfterCommit
{
    public function updated(Reserva $reserva): void
    {
        if (! $reserva->wasChanged('estado')
            || ! in_array($reserva->estado, ['entregada', 'devuelta', 'cancelada', 'no_show'], true)) {
            return;
        }

        $reserva->loadMissing(['user', 'aula', 'bloque', 'computador.aula']);

        if (! $reserva->user) {
            return;
        }

        try {
            Notification::sendNow(
                $reserva->user,
                new ReservaEstadoActualizado($reserva)
            );
        } catch (Throwable $exception) {
            Log::warning('No se pudo notificar al usuario sobre el cambio de estado de su reserva.', [
                'reserva_id' => $reserva->getKey(),
                'user_id' => $reserva->user->getKey(),
                'estado' => $reserva->estado,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
