<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformeUsoEquipo extends Model
{
    public const COMPONENTES = [
        'mouse',
        'teclado',
        'monitor_pantalla',
        'cable_poder_video',
        'gabinete_chasis',
        'cargador_cables',
        'cargador_adaptador',
        'bateria',
        'pantalla_bisagras',
        'teclado_touchpad',
        'chasis_puertos',
        'equipos_computo_aula',
        'video_beam_pantalla',
        'aire_acondicionado',
        'cableado_red',
        'mobiliario_llaves',
        'otro',
    ];

    public const ETIQUETAS_COMPONENTES = [
        'mouse' => 'Mouse',
        'teclado' => 'Teclado',
        'monitor_pantalla' => 'Monitor / Pantalla',
        'cable_poder_video' => 'Cable de poder / Video',
        'gabinete_chasis' => 'Gabinete / Chasis',
        'cargador_cables' => 'Cargador / Cables',
        'cargador_adaptador' => 'Cargador / Adaptador',
        'bateria' => 'Batería',
        'pantalla_bisagras' => 'Pantalla / Bisagras',
        'teclado_touchpad' => 'Teclado / Touchpad',
        'chasis_puertos' => 'Chasis / Puertos',
        'equipos_computo_aula' => 'Equipos de cómputo del aula',
        'video_beam_pantalla' => 'Video Beam / Pantalla',
        'aire_acondicionado' => 'Aire acondicionado',
        'cableado_red' => 'Cableado / Red',
        'mobiliario_llaves' => 'Mobiliario / Llaves',
        'otro' => 'Otro',
    ];

    public const COMPONENTES_POR_TIPO = [
        'escritorio' => [
            'mouse',
            'teclado',
            'monitor_pantalla',
            'cable_poder_video',
            'gabinete_chasis',
            'otro',
        ],
        'portatil' => [
            'cargador_adaptador',
            'bateria',
            'pantalla_bisagras',
            'teclado_touchpad',
            'mouse',
            'chasis_puertos',
            'otro',
        ],
        'aula' => [
            'equipos_computo_aula',
            'video_beam_pantalla',
            'aire_acondicionado',
            'cableado_red',
            'mobiliario_llaves',
            'otro',
        ],
    ];

    public const TIPOS_NOVEDAD = [
        'faltante_perdida' => 'Faltante / Pérdida de componente',
        'dano_hardware' => 'Daño físico o hardware',
        'uso_indebido_software' => 'Uso indebido / software',
        'entrega_tardia_abandono' => 'Entrega tardía o abandono',
    ];

    public const NIVELES_GRAVEDAD = [
        'leve' => 'Leve (equipo operativo)',
        'moderado' => 'Moderado (requiere reposición o revisión)',
        'critico' => 'Crítico (fuera de servicio / mantenimiento)',
    ];

    public static function tipoComponenteParaReserva(Reserva $reserva): string
    {
        if ($reserva->aula_id !== null) {
            return 'aula';
        }

        return $reserva->computador?->tipo_equipo === 'portatil' ? 'portatil' : 'escritorio';
    }

    protected $table = 'informes_uso_equipo';

    protected $fillable = [
        'reserva_id',
        'recibido_por_user_id',
        'resultado_revision',
        'tipo_novedad',
        'nivel_gravedad',
        'componentes_novedad',
        'observaciones',
        'marcar_mantenimiento',
    ];

    protected $casts = [
        'componentes_novedad' => 'array',
        'marcar_mantenimiento' => 'boolean',
    ];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    public function recibidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recibido_por_user_id');
    }

    public function getResultadoEtiquetaAttribute(): string
    {
        return match ($this->resultado_revision) {
            'completo_sin_novedades' => 'Completo sin novedades',
            'con_novedad' => 'Con novedad o faltante',
            default => 'Sin clasificar',
        };
    }

    public function getTipoNovedadEtiquetaAttribute(): string
    {
        return self::TIPOS_NOVEDAD[$this->tipo_novedad] ?? 'No especificado';
    }

    public function getNivelGravedadEtiquetaAttribute(): string
    {
        return self::NIVELES_GRAVEDAD[$this->nivel_gravedad] ?? 'No especificado';
    }

    public function getComponentesNovedadEtiquetasAttribute(): array
    {
        return collect($this->componentes_novedad ?? [])
            ->map(fn (string $componente): string => self::ETIQUETAS_COMPONENTES[$componente] ?? $componente)
            ->all();
    }

    public function getDuracionEfectivaAttribute(): ?string
    {
        $entrega = $this->reserva?->entregado_at;
        $devolucion = $this->reserva?->devuelto_at;

        if (! $entrega || ! $devolucion) {
            return null;
        }

        $minutos = (int) abs($entrega->diffInMinutes($devolucion));
        $horas = intdiv($minutos, 60);
        $minutosRestantes = $minutos % 60;

        return $horas > 0
            ? "{$horas} h {$minutosRestantes} min"
            : "{$minutosRestantes} min";
    }
}
