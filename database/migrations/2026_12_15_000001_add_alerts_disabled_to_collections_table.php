<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('collections', 'alerts_disabled')) {
            Schema::table('collections', function (Blueprint $table) {
                $table->boolean('alerts_disabled')->default(false)->after('notified_at');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('collections', 'alerts_disabled')) {
            Schema::table('collections', function (Blueprint $table) {
                $table->dropColumn('alerts_disabled');
            });
        }
    }
};
