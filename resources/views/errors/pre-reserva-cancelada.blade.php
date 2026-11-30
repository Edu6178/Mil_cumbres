@extends('layouts.acceso')
@section('titulo', $vencida ? 'Plazo de pre-reserva vencido' : 'Pre-reserva cancelada')
@section('contenido')
    <p class="antetitulo"><span></span> Tu pre-reservación</p>
    <h2 id="titulo-formulario">{{ $vencida ? 'El plazo de tu' : 'Esta pre-reserva' }}<br><em>{{ $vencida ? 'pre-reserva terminó.' : 'fue cancelada.' }}</em></h2>
    <p class="acceso-introduccion">{{ $vencida ? 'Venció el plazo de la pre-reserva sin confirmación ni pagos registrados.' : ($porAdministrador ? 'El administrador canceló esta pre-reserva antes de su confirmación.' : 'Esta pre-reserva ya no está vigente.') }} Este enlace y su PDF ya no están disponibles.</p>
    <p class="acceso-introduccion">Para continuar, crea una nueva pre-reservación y elige una de las fechas disponibles.</p>
    <a class="boton boton-bosque boton-formulario" href="{{ route('inicio') }}#pre-reservacion">Crear otra pre-reservación <x-icono nombre="flecha" /></a>
@endsection
