<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservaciones', function (Blueprint $table) {
            // Las solicitudes anteriores quedan sin plazo automático para no cancelarlas retroactivamente.
            $table->dateTime('vence_at')->nullable()->index();
            $table->dateTime('cancelada_at')->nullable();
            $table->foreignId('cancelada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancelacion_tipo', 30)->nullable();
            $table->text('motivo_cancelacion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reservaciones', function (Blueprint $table) {
            $table->dropForeign(['cancelada_por']);
            $table->dropIndex(['vence_at']);
            $table->dropColumn(['vence_at', 'cancelada_at', 'cancelada_por', 'cancelacion_tipo', 'motivo_cancelacion']);
        });
    }
};
