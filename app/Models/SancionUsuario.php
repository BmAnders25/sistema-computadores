<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SancionUsuario extends Model
{
    protected $table = 'sanciones_usuario';

    protected $fillable = [
        'user_id',
        'reserva_id',
        'informe_uso_equipo_id',
        'aplicada_por_user_id',
        'levantada_por_user_id',
        'tipo',
        'dias',
        'motivo',
        'aplicada_at',
        'vence_at',
        'levantada_at',
    ];

    protected $casts = [
        'dias' => 'integer',
        'aplicada_at' => 'datetime',
        'vence_at' => 'datetime',
        'levantada_at' => 'datetime',
    ];

    public function scopeVigente(Builder $query): Builder
    {
        return $query->whereNull('levantada_at')
            ->where(function (Builder $query) {
                $query->where('tipo', 'definitiva')
                    ->orWhere(function (Builder $query) {
                        $query->where('tipo', 'temporal')
                            ->where(function (Builder $query) {
                                $query->whereNull('vence_at')
                                    ->orWhere('vence_at', '>', now(config('app.timezone')));
                            });
                    });
            });
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    public function informeUso(): BelongsTo
    {
        return $this->belongsTo(InformeUsoEquipo::class, 'informe_uso_equipo_id');
    }

    public function aplicadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aplicada_por_user_id');
    }

    public function levantadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'levantada_por_user_id');
    }

    public function estaVigente(): bool
    {
        if ($this->levantada_at !== null) {
            return false;
        }

        return $this->tipo === 'definitiva'
            || ($this->tipo === 'temporal' && (! $this->vence_at || $this->vence_at->isFuture()));
    }

    public function getTipoEtiquetaAttribute(): string
    {
        return $this->tipo === 'definitiva' ? 'Definitiva' : 'Temporal';
    }

    public function getEstadoEtiquetaAttribute(): string
    {
        if ($this->levantada_at !== null) {
            return 'Levantada por Administración';
        }

        return $this->estaVigente() ? 'Vigente' : 'Vencida automáticamente';
    }

    public function mensajeParaUsuario(): string
    {
        if ($this->tipo === 'temporal') {
            $fechaFin = $this->vence_at
                ?->copy()
                ->timezone(config('app.timezone'))
                ->locale('es')
                ->translatedFormat('d \d\e F \d\e Y \a \l\a\s H:i');

            $vigencia = $this->dias
                ? "por {$this->dias} días".($fechaFin ? ", hasta el {$fechaFin}" : '')
                : 'temporalmente, con fecha de vencimiento pendiente de verificación';

            return "Tu cuenta fue suspendida {$vigencia}. Motivo: {$this->motivo}";
        }

        return "Tu cuenta fue suspendida de forma definitiva hasta que Administración levante la sanción. Motivo: {$this->motivo}";
    }
}
