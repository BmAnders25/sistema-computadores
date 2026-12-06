<?php

namespace App\Notifications;

use App\Models\Reserva;

class RecordatorioFinReserva extends RecordatorioReserva
{
    public function __construct(Reserva $reserva, private ?int $minutosHito = null)
    {
        parent::__construct($reserva);
    }

    protected function tipo(): string
    {
        return $this->minutosHito ? 'fin_'.$this->minutosHito : 'fin';
    }

    protected function titulo(): string
    {
        return $this->minutosHito
            ? "Tu reserva finaliza en {$this->minutosHito} minutos"
            : 'Tu reserva está por finalizar';
    }

    protected function accion(): string
    {
        return 'finaliza en '.$this->tiempoRestante($this->momentoBloque('hora_fin'));
    }

    protected function instruccion(): ?string
    {
        return 'Recuerda liberar el aula o devolver el equipo al celador al terminar.';
    }
}
