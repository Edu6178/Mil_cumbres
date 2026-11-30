# Pre-reservas: cancelación y plazo

Las solicitudes públicas nuevas vencen a las 24 horas si siguen en `Pre-reserva`, sin fecha de confirmación y sin pagos pendientes o confirmados. Los pagos anulados no bloquean la cancelación. Las solicitudes anteriores a esta actualización conservan su plazo vacío: pueden cancelarse manualmente, pero no se vencen retroactivamente.

En **Solicitudes y ventas → Revisar**, un administrador puede abrir el PDF, confirmar la venta o desplegar **Cancelar pre-reserva**. La cancelación solicita un motivo interno y confirmación; libera el cupo y conserva la solicitud en el historial. Una reserva confirmada o con pagos queda protegida también en el servidor.

El enlace público original pasa a mostrar el aviso de cancelación o vencimiento y el botón **Crear otra pre-reservación**, sin datos personales ni motivo interno. Los enlaces manipulados no permiten consultar ningún folio. Una copia del PDF que ya se descargó no puede retirarse del dispositivo del cliente; el estado vigente se consulta en el enlace.

## Activación en el VPS

Después de publicar el código y completar los pasos normales de despliegue:

```bash
cd /var/www/milcumbres
php artisan migrate --force
php artisan optimize:clear
```

En `.env`, `PRE_RESERVA_HORAS_VIGENCIA=24` controla el plazo de las solicitudes nuevas. Los enlaces de descarga y resumen mantienen sus 24 horas de vigencia.

La aplicación registra `pre-reservas:vencer` cada minuto en el programador de Laravel. El usuario que ya ejecuta PHP para este sitio debe tener una sola entrada de cron para este proyecto:

```cron
* * * * * cd /var/www/milcumbres && php artisan schedule:run >> /dev/null 2>&1
```

Si ya existe esa entrada, se conserva y no se duplica. Consulta previa: `crontab -l`. La configuración del VPS no se modifica desde el proyecto local.

```bash
php artisan schedule:list
php artisan pre-reservas:vencer
```

El segundo comando aplica los vencimientos que ya correspondan y muestra solamente la cantidad. Además, consultar un enlace auténtico o entrar al módulo de solicitudes comprueba los vencimientos pendientes. La disponibilidad deja de contar una pre-reserva vencida y sin pagos aunque el programador todavía no haya ejecutado su siguiente minuto.

El aviso del enlace no envía un segundo WhatsApp. Los envíos automáticos siguen dependiendo de la conexión empresarial y las plantillas aprobadas configuradas previamente.
