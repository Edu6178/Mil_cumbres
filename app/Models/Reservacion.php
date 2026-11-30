<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservacion extends Model
{
    use HasFactory;

    protected $table = 'reservaciones';

    protected $fillable = [
        'cliente_id',
        'programacion_id',
        'estado_reservacion_id',
        'fecha_solicitud',
        'numero_personas',
        'edad_responsable',
        'tipo_grupo',
        'proposito_visita',
        'personalizacion',
        'monto_total',
        'moneda',
        'fecha_confirmacion',
        'confirmada_por',
        'tarifa_publicada', 'importe_publicado', 'unidad_cobro', 'tipo_precio', 'moneda_publicada',
        'vence_at',
    ];

    protected $casts = [
        'fecha_solicitud' => 'datetime',
        'numero_personas' => 'integer',
        'edad_responsable' => 'integer',
        'monto_total' => 'decimal:2',
        'tarifa_publicada' => 'decimal:2',
        'importe_publicado' => 'decimal:2',
        'cobrado' => 'decimal:2',
        'fecha_confirmacion' => 'datetime',
        'vence_at' => 'datetime',
        'cancelada_at' => 'datetime',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function programacion()
    {
        return $this->belongsTo(Programacion::class, 'programacion_id');
    }

    public function estado()
    {
        return $this->belongsTo(
            EstadoReservacion::class,
            'estado_reservacion_id'
        );
    }

    // Relación con el módulo de Ventas y Pagos
    public function pagos()
    {
        return $this->hasMany(Pago::class, 'reservacion_id');
    }

    public function pagosVigentes()
    {
        // Un comprobante pendiente también requiere revisión antes de cancelar.
        return $this->pagos()->where(fn ($q) => $q->whereNull('estado')->orWhere('estado', '!=', 'anulado'));
    }

    public function getPuedeCancelarAttribute(): bool
    {
        if ($this->estado?->nombre_estado !== 'Pre-reserva' || $this->fecha_confirmacion !== null) {
            return false;
        }

        return $this->relationLoaded('pagos')
            ? !$this->pagos->contains(fn ($pago) => $pago->estado !== 'anulado')
            : !$this->pagosVigentes()->exists();
    }

    public function getPlazoAgotadoAttribute(): bool
    {
        return $this->vence_at !== null && $this->vence_at->lte(now()) && $this->puede_cancelar;
    }

    public function getPlazoLocalAttribute(): ?string
    {
        return $this->vence_at?->copy()->timezone(config('pre-reservas.zona_horaria'))->format('d/m/Y · H:i');
    }

    public function getOcupaCupoAttribute(): bool
    {
        return $this->estado?->nombre_estado === 'Confirmada'
            || ($this->estado?->nombre_estado === 'Pre-reserva' && !$this->plazo_agotado);
    }

    public function scopeQueOcupanCupo($consulta)
    {
        return $consulta->where(fn ($q) => $q
            ->whereHas('estado', fn ($estado) => $estado->where('nombre_estado', 'Confirmada'))
            ->orWhere(fn ($pre) => $pre->whereHas('estado', fn ($estado) => $estado->where('nombre_estado', 'Pre-reserva'))
                ->where(fn ($vigencia) => $vigencia->whereNull('vence_at')->orWhere('vence_at', '>', now())
                    ->orWhereNotNull('fecha_confirmacion')->orWhereHas('pagosVigentes'))));
    }

    // Recupera a los acompañantes del grupo usando la relación que ya existe en la base.
    public function acompanantes()
    {
        return $this->belongsToMany(Persona::class, 'asigna_reservacion_invitados', 'reservacion_id', 'persona_id')
            ->withPivot('edad')
            ->orderBy('asigna_reservacion_invitados.id');
    }

    public function getFolioAttribute(): string
    {
        return 'MC-'.$this->fecha_solicitud->format('Y').'-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getTarifaCatalogoAttribute(): array
    {
        if ($this->moneda_publicada !== null) {
            return ['precio' => $this->tarifa_publicada, 'importe' => $this->importe_publicado,
                'unidad' => $this->unidad_cobro, 'tipo' => $this->tipo_precio, 'moneda' => $this->moneda_publicada, 'guardada' => true];
        }

        // Una solicitud anterior puede mostrar una sugerencia actual, sin inventarle un precio histórico.
        return [...\App\Services\Finanzas\TarifaReserva::calcular($this->programacion?->servicioRegion?->servicio, $this->numero_personas), 'guardada' => false];
    }

    public function scopeConCobros($consulta)
    {
        return $consulta->withSum(['pagos as cobrado' => fn ($pagos) => $pagos
            ->where('estado', 'confirmado')->whereColumn('pagos.moneda', 'reservaciones.moneda')], 'monto');
    }
}
