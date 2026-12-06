<?php

namespace App\Notifications;

class RecordatorioUsoReserva extends RecordatorioReserva
{
    protected function tipo(): string
    {
        return 'uso';
    }

    protected function titulo(): string
    {
        return 'Recordatorio de reserva en uso';
    }

    protected function accion(): string
    {
        return 'continúa en uso';
    }

    protected function instruccion(): ?string
    {
        return 'Te quedan '.$this->tiempoRestante($this->momentoBloque('hora_fin')).' de uso.';
    }
}
