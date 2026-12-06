<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reserva extends Model
{
    public const ESTADOS = ['pendiente', 'entregada', 'devuelta', 'cancelada', 'no_show'];

    public const ACTIVAS = ['pendiente', 'entregada'];

    protected $fillable = [
        'user_id', 'computador_id', 'aula_id', 'bloque_horario_id', 'fecha',
        'estado', 'motivo', 'entregado_at', 'entregado_por_user_id', 'devuelto_at', 'clave_unica',
    ];

    protected $casts = [
        'fecha' => 'date',
        'entregado_at' => 'datetime',
        'devuelto_at' => 'datetime',
        'recordatorio_inicio_enviado_at' => 'datetime',
        'recordatorio_fin_enviado_at' => 'datetime',
        'recordatorio_fin_10_enviado_at' => 'datetime',
        'recordatorio_fin_5_enviado_at' => 'datetime',
        'recordatorio_uso_enviado_at' => 'datetime',
    ];

    public function getEstadoEtiquetaAttribute(): string
    {
        return match ($this->estado) {
            'pendiente' => 'Reservada',
            'entregada' => 'En uso',
            'devuelta' => 'Devuelta',
            'cancelada' => 'Cancelada',
            'no_show' => 'No se presentó',
            default => ucfirst((string) $this->estado),
        };
    }

    public function getEstadoColorAttribute(): string
    {
        return match ($this->estado) {
            'pendiente' => 'pending',
            'entregada' => 'in-use',
            'devuelta' => 'returned',
            'cancelada', 'no_show' => 'cancelled',
            default => 'muted',
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function computador()
    {
        return $this->belongsTo(Computador::class);
    }

    public function aula()
    {
        return $this->belongsTo(Aula::class);
    }

    public function bloque()
    {
        return $this->belongsTo(BloqueHorario::class, 'bloque_horario_id');
    }

    public function entregadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregado_por_user_id');
    }

    public function informeUso(): HasOne
    {
        return $this->hasOne(InformeUsoEquipo::class);
    }

    public function scopeActivas($query)
    {
        return $query->whereIn('estado', self::ACTIVAS);
    }

    public function esDeAula(): bool
    {
        return $this->aula_id !== null;
    }

    /** Cierra la reserva y libera su clave única. */
    public function liberar(string $estado): void
    {
        $this->update(['estado' => $estado, 'clave_unica' => null]);
    }

    public static function claveEquipo(int $id, string $fecha, int $bloque): string
    {
        return "pc:{$id}:{$fecha}:{$bloque}";
    }

    public static function claveAula(int $id, string $fecha, int $bloque): string
    {
        return "aula:{$id}:{$fecha}:{$bloque}";
    }
}
