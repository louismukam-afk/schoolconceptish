<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIdCodeToClasseMatiere extends Migration
{
    public function up()
    {
        // The PostgreSQL schema builder in Laravel 5.0 checks all schemas;
        // resolve the actual table on the current search path instead.
        if (DB::connection()->getDriverName() === 'pgsql') {
            $result = DB::selectOne("SELECT EXISTS (SELECT 1 FROM pg_attribute WHERE attrelid = to_regclass(?) AND attname = ? AND NOT attisdropped) AS present", array('classe_matiere', 'id_code'));
            $exists = $result->present;
        } else {
            $exists = Schema::hasColumn('classe_matiere', 'id_code');
        }

        if (!$exists) {
            Schema::table('classe_matiere', function (Blueprint $table) {
                $table->integer('id_code')->nullable();
            });
        }
    }

    public function down()
    {
        // The column may have existed before this migration; keep its data.
    }
}
