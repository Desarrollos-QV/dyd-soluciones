<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('gastos', function (Blueprint $table) {
            if (!Schema::hasColumn('gastos', 'is_recurring')) {
                $table->boolean('is_recurring')->default(false)->after('tipo');
            }
            if (!Schema::hasColumn('gastos', 'frecuencia')) {
                $table->string('frecuencia', 30)->nullable()->after('is_recurring');
            }
            if (!Schema::hasColumn('gastos', 'proxima_fecha')) {
                $table->date('proxima_fecha')->nullable()->after('frecuencia');
            }
            if (!Schema::hasColumn('gastos', 'recurring_active')) {
                $table->boolean('recurring_active')->default(true)->after('proxima_fecha');
            }
            if (!Schema::hasColumn('gastos', 'parent_gasto_id')) {
                $table->unsignedBigInteger('parent_gasto_id')->nullable()->after('recurring_active');
            }
        });
    }

    public function down()
    {
        Schema::table('gastos', function (Blueprint $table) {
            $cols = ['parent_gasto_id', 'recurring_active', 'proxima_fecha', 'frecuencia', 'is_recurring'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('gastos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
