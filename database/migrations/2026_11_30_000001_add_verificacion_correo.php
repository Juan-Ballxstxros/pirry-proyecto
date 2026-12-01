<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verificación de correo:
 *  - usuarios.correo_verificado_at: fecha en que el usuario confirmó que su correo es real.
 *  - verificaciones_correo: código de 6 dígitos vigente de cada usuario (solo su hash).
 *
 * Los usuarios que YA existen quedan como verificados para no dejar a nadie fuera
 * (administradores y empleados incluidos). Si quieres que todos confirmen su correo,
 * borra la línea marcada abajo antes de migrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        $columnaNueva = ! Schema::hasColumn('usuarios', 'correo_verificado_at');

        if ($columnaNueva) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->dateTime('correo_verificado_at')->nullable();
            });

            // <- BORRA ESTA LÍNEA si quieres que los usuarios existentes también verifiquen su correo.
            DB::table('usuarios')->whereNull('correo_verificado_at')->update(['correo_verificado_at' => now()]);
        }

        if (! Schema::hasTable('verificaciones_correo')) {
            Schema::create('verificaciones_correo', function (Blueprint $table) {
                $table->integer('id_usuario')->primary();
                $table->string('codigo_hash', 64);
                $table->dateTime('expira_at');
                $table->unsignedTinyInteger('intentos')->default(0);
                $table->dateTime('enviado_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('verificaciones_correo');

        if (Schema::hasColumn('usuarios', 'correo_verificado_at')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->dropColumn('correo_verificado_at');
            });
        }
    }
};
