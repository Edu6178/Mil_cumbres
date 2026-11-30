<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\EstadoReservacion;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Persona;
use App\Models\Programacion;
use App\Models\Reservacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreReservasVigenciaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setTime(12, 0, 0));
    }

    public function test_la_solicitud_publica_guarda_un_plazo_de_24_horas(): void
    {
        $solicitud = $this->solicitud();
        $this->post('/pre-reservaciones', [
            'programacion_id' => $solicitud->programacion_id, 'numero_personas' => 1,
            'nombre' => 'Visitante', 'telefono' => '5512345678', 'edad' => 30,
        ])->assertSessionHasNoErrors()->assertRedirect('/#pre-reservacion');
        $nueva = Reservacion::latest('id')->first();
        $this->assertTrue($nueva->vence_at->equalTo(now()->addHours(24)));
        $this->get(session('ultima_pre_reserva.resumen'))->assertOk()->assertSee('Plazo de la pre-reserva')
            ->assertSee(now()->addHours(24)->timezone('America/Mexico_City')->format('d/m/Y · H:i').' hrs (hora CDMX)');
    }

    public function test_cancelar_y_ver_el_pdf_administrativo_exigen_permiso(): void
    {
        $solicitud = $this->solicitud();
        $this->post('/administracion/ventas/'.$solicitud->id.'/cancelar', $this->cancelacion())->assertRedirect('/acceso');
        $this->get('/administracion/ventas/'.$solicitud->id.'/comprobante.pdf')->assertRedirect('/acceso');
        $usuario = User::factory()->create();
        config(['administracion.usuarios' => []]);
        $this->actingAs($usuario);
        $this->post('/administracion/ventas/'.$solicitud->id.'/cancelar', $this->cancelacion())->assertForbidden();
        $this->get('/administracion/ventas/'.$solicitud->id.'/comprobante.pdf')->assertForbidden();
        $usuario->forceFill(['rol' => 'guia'])->save();
        $this->post('/administracion/ventas/'.$solicitud->id.'/cancelar', $this->cancelacion())->assertForbidden();
        $this->assertSame('Pre-reserva', $solicitud->fresh()->estado->nombre_estado);
    }

    public function test_cancelar_desactiva_ambos_enlaces_libera_cupo_y_conserva_historial(): void
    {
        $solicitud = $this->solicitud();
        $usuario = $this->administrador();
        $resumen = $this->enlace($solicitud, 'resumen');
        $pdf = $this->enlace($solicitud, 'pdf');
        $this->get('/administracion/ventas/'.$solicitud->id)->assertOk()
            ->assertSee('Revisar PDF de la solicitud')->assertSee('Cancelar y desactivar enlace');
        $this->get('/administracion/ventas/'.$solicitud->id.'/comprobante.pdf')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $ruta = '/administracion/ventas/'.$solicitud->id.'/cancelar';
        $this->post($ruta, $this->cancelacion())->assertSessionHasNoErrors()->assertRedirect('/administracion/ventas/'.$solicitud->id);
        $this->post($ruta, [...$this->cancelacion(), 'motivo_cancelacion' => 'Otro motivo'])->assertSessionHasNoErrors();
        $solicitud->refresh();
        $this->assertSame('Cancelada', $solicitud->estado->nombre_estado);
        $this->assertSame($usuario->id, $solicitud->cancelada_por);
        $this->assertSame('MOTIVO-INTERNO-PRIVADO', $solicitud->motivo_cancelacion);
        $this->assertSame(0, $solicitud->programacion->cupos_ocupados);
        $this->assertDatabaseCount('reservaciones', 1);
        $this->get('/administracion/ventas/'.$solicitud->id.'/comprobante.pdf')->assertOk();
        auth()->logout();
        foreach ([$resumen, $pdf] as $enlace) {
            $respuesta = $this->get($enlace)->assertStatus(410)->assertSee('El administrador canceló')
                ->assertSee('Crear otra pre-reservación')->assertDontSee('NOMBRE-PRIVADO')->assertDontSee('MOTIVO-INTERNO-PRIVADO');
            $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));
            $this->assertStringNotContainsString('%PDF-', $respuesta->getContent());
        }
        $this->travel(25)->hours();
        $this->get($resumen)->assertStatus(410)->assertSee('El administrador canceló');
    }

    #[DataProvider('situacionesProtegidas')]
    public function test_no_cancela_confirmadas_ni_solicitudes_con_pagos(string $situacion): void
    {
        $this->administrador();
        $solicitud = $this->solicitud($situacion === 'confirmada' ? 'Confirmada' : 'Pre-reserva');
        if ($situacion === 'fecha_confirmacion') $solicitud->update(['fecha_confirmacion' => now()]);
        if (in_array($situacion, ['pendiente', 'confirmado'])) $this->pago($solicitud, $situacion);
        $this->post('/administracion/ventas/'.$solicitud->id.'/cancelar', $this->cancelacion())->assertSessionHasErrors('cancelacion');
        $this->assertNull($solicitud->fresh()->cancelada_at);
        $this->get('/administracion/ventas/'.$solicitud->id)->assertOk()->assertDontSee('Cancelar y desactivar enlace');
    }

    public static function situacionesProtegidas(): array
    {
        return [['confirmada'], ['fecha_confirmacion'], ['pendiente'], ['confirmado']];
    }

    public function test_el_vencimiento_es_idempotente_y_no_cuenta_cupos_vencidos_aun_sin_cron(): void
    {
        $vencida = $this->solicitud();
        $vencida->update(['vence_at' => now()]);
        $futura = $this->solicitud();
        $confirmada = $this->solicitud('Confirmada');
        $confirmada->update(['vence_at' => now()->subHour()]);
        $conPago = $this->solicitud();
        $conPago->update(['vence_at' => now()->subHour()]);
        $this->pago($conPago, 'pendiente');
        $anterior = $this->solicitud();
        $anterior->update(['vence_at' => null]);
        $anulada = $this->solicitud();
        $anulada->update(['vence_at' => now()->subMinute()]);
        $this->pago($anulada, 'anulado');
        $this->assertSame(0, $vencida->programacion->fresh()->cupos_ocupados);
        $this->assertSame(0, $vencida->programacion->fresh()->load('reservaciones.estado')->cupos_ocupados);
        $this->assertSame(2, $conPago->programacion->fresh()->cupos_ocupados);
        $this->assertSame(2, $conPago->programacion->fresh()->load('reservaciones.estado')->cupos_ocupados);
        $this->artisan('pre-reservas:vencer')->expectsOutputToContain('Pre-reservas vencidas: 2.')->assertExitCode(0);
        $cerrada = $vencida->fresh()->cancelada_at;
        $this->artisan('pre-reservas:vencer')->expectsOutputToContain('Pre-reservas vencidas: 0.')->assertExitCode(0);
        $this->assertTrue($cerrada->equalTo($vencida->fresh()->cancelada_at));
        foreach ([$vencida, $anulada] as $registro) {
            $this->assertSame('Cancelada', $registro->fresh()->estado->nombre_estado);
            $this->assertSame('vencimiento', $registro->fresh()->cancelacion_tipo);
        }
        foreach ([$futura, $conPago, $anterior] as $registro) $this->assertSame('Pre-reserva', $registro->fresh()->estado->nombre_estado);
        $this->assertSame('Confirmada', $confirmada->fresh()->estado->nombre_estado);
        $this->assertDatabaseCount('pagos', 2);
    }

    public function test_un_enlace_manipulado_no_consulta_ni_cancela_y_el_autentico_vencido_muestra_el_aviso(): void
    {
        $solicitud = $this->solicitud();
        $enlace = $this->enlace($solicitud, 'resumen');
        $this->travel(25)->hours();
        $this->get($enlace.'&otra=alterada')->assertForbidden()->assertDontSee('NOMBRE-PRIVADO');
        $this->assertNull($solicitud->fresh()->cancelada_at);
        $this->get($enlace)->assertStatus(410)->assertSee('Venció el plazo')->assertSee('Crear otra pre-reservación')->assertDontSee('NOMBRE-PRIVADO');
        $this->assertSame('Cancelada', $solicitud->fresh()->estado->nombre_estado);
    }

    public function test_no_confirma_una_pre_reserva_vencida_y_no_cancela_una_confirmada_al_vencer_su_enlace(): void
    {
        $this->administrador();
        $solicitud = $this->solicitud();
        $confirmada = $this->solicitud('Confirmada');
        $enlaceConfirmada = $this->enlace($confirmada, 'resumen');
        $this->travel(25)->hours();
        $this->post('/administracion/ventas/'.$solicitud->id.'/confirmar', ['monto_total' => '1000', 'moneda' => 'MXN', 'aceptar' => 1])->assertSessionHasErrors('venta');
        $this->assertSame('Cancelada', $solicitud->fresh()->estado->nombre_estado);
        $this->get($enlaceConfirmada)->assertForbidden()->assertDontSee('NOMBRE-PRIVADO');
        $this->assertSame('Confirmada', $confirmada->fresh()->estado->nombre_estado);
    }

    private function administrador(): User
    {
        $usuario = User::factory()->create();
        config(['administracion.usuarios' => [$usuario->id]]);
        $this->actingAs($usuario);
        return $usuario;
    }

    private function cancelacion(): array
    {
        return ['motivo_cancelacion' => 'MOTIVO-INTERNO-PRIVADO', 'aceptar_cancelacion' => 1];
    }

    private function enlace(Reservacion $solicitud, string $tipo): string
    {
        return URL::temporarySignedRoute('pre-reservaciones.'.$tipo, now()->addHours(24), ['reservacion' => $solicitud->id]);
    }

    private function pago(Reservacion $solicitud, string $estado): void
    {
        $metodo = MetodoPago::firstOrCreate(['metodo' => 'Transferencia']);
        Pago::create(['reservacion_id' => $solicitud->id, 'metodo_pago_id' => $metodo->id,
            'monto' => '100', 'moneda' => 'MXN', 'estado' => $estado]);
    }

    private function solicitud(string $estado = 'Pre-reserva'): Reservacion
    {
        $categoria = DB::table('categorias')->where('nombre_categoria', 'Recorridos')->value('id')
            ?? DB::table('categorias')->insertGetId(['nombre_categoria' => 'Recorridos']);
        $servicio = DB::table('servicios')->insertGetId(['categoria_id' => $categoria, 'nombre_servicio' => 'Bosque', 'precio_base' => 500, 'estado_servicio' => 'activo']);
        $region = DB::table('regiones')->insertGetId(['nombre_region' => 'Territorio', 'disponibilidad' => true]);
        $relacion = DB::table('servicio_regiones')->insertGetId(['servicio_id' => $servicio, 'region_id' => $region, 'cupo_maximo' => 20]);
        $fecha = Programacion::create(['servicio_reg_id' => $relacion, 'cupo_maximo' => 20, 'estado' => 'programada',
            'fecha_inicio' => now()->addDays(3), 'fecha_fin' => now()->addDays(3)->addHours(2)]);
        $persona = Persona::create(['nombre' => 'NOMBRE-PRIVADO', 'apellido_paterno' => 'Apellido', 'telefono' => '5512345678']);
        $cliente = Cliente::create(['persona_id' => $persona->id, 'fecha_registro' => now()->toDateString()]);
        return Reservacion::create(['cliente_id' => $cliente->id, 'programacion_id' => $fecha->id,
            'estado_reservacion_id' => EstadoReservacion::firstOrCreate(['nombre_estado' => $estado])->id,
            'fecha_solicitud' => now(), 'vence_at' => now()->addHours(24), 'numero_personas' => 2,
            'monto_total' => 1000, 'moneda' => 'MXN']);
    }
}
