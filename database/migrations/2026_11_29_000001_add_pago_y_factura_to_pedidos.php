<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            if (! Schema::hasColumn('pedidos', 'estado_pago')) {
                $table->string('estado_pago', 20)->default('pendiente')->after('forma_pago');
            }
            if (! Schema::hasColumn('pedidos', 'pago_referencia')) {
                $table->string('pago_referencia', 60)->nullable()->index()->after('estado_pago');
            }
            if (! Schema::hasColumn('pedidos', 'pago_transaccion_id')) {
                $table->string('pago_transaccion_id', 60)->nullable()->after('pago_referencia');
            }
            if (! Schema::hasColumn('pedidos', 'pago_metodo')) {
                $table->string('pago_metodo', 40)->nullable()->after('pago_transaccion_id');
            }
            if (! Schema::hasColumn('pedidos', 'pago_fecha')) {
                $table->dateTime('pago_fecha')->nullable()->after('pago_metodo');
            }
            if (! Schema::hasColumn('pedidos', 'factura_numero')) {
                $table->string('factura_numero', 20)->nullable()->unique()->after('pago_fecha');
            }
            if (! Schema::hasColumn('pedidos', 'factura_fecha')) {
                $table->dateTime('factura_fecha')->nullable()->after('factura_numero');
            }
            if (! Schema::hasColumn('pedidos', 'factura_enviada_at')) {
                $table->dateTime('factura_enviada_at')->nullable()->after('factura_fecha');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            foreach (['factura_enviada_at', 'factura_fecha', 'factura_numero', 'pago_fecha', 'pago_metodo', 'pago_transaccion_id', 'pago_referencia', 'estado_pago'] as $col) {
                if (Schema::hasColumn('pedidos', $col)) {
                    if ($col === 'factura_numero') {
                        $table->dropUnique(['factura_numero']);
                    }
                    if ($col === 'pago_referencia') {
                        $table->dropIndex(['pago_referencia']);
                    }
                    $table->dropColumn($col);
                }
            }
        });
    }
};