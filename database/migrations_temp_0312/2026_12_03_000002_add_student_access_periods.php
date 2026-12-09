<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddStudentAccessPeriods extends Migration
{
    public function up()
    {
        Schema::table('student_access_services', function (Blueprint $table) {
            $table->boolean('requires_period')->default(false);
        });
        Schema::table('student_access_decisions', function (Blueprint $table) {
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->decimal('moratorium_amount', 16, 2)->nullable();
            $table->date('moratorium_due')->nullable();
        });
        // Initial suggestion for existing services; users can correct it in the services screen.
        foreach (DB::table('student_access_services')->get() as $service) {
            $name = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $service->nom);
            $name = strtolower($name === false ? $service->nom : $name);
            if (strpos($name, 'scolar') !== false || strpos($name, 'financ') !== false) {
                DB::table('student_access_services')->where('id', $service->id)->update(array('requires_period' => true));
            }
        }
    }
    public function down()
    {
        Schema::table('student_access_decisions', function (Blueprint $table) {
            $table->dropColumn(array('valid_from', 'valid_until', 'moratorium_amount', 'moratorium_due'));
        });
        Schema::table('student_access_services', function (Blueprint $table) { $table->dropColumn('requires_period'); });
    }
}

