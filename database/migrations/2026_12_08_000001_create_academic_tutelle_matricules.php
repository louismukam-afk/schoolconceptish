<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAcademicTutelleMatricules extends Migration {
    public function up()
    {
        Schema::create('academic_tutelle_matricules', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_campus')->unsigned();
            $table->integer('id_tutelle')->unsigned();
            $table->integer('id_niveau')->unsigned();
            $table->integer('id_classe')->unsigned();
            $table->integer('id_cycle')->unsigned();
            $table->integer('id_nniveau')->unsigned();
            $table->integer('id_eleve')->unsigned();
            $table->string('annee_academique', 20);
            $table->string('matricule', 100);
            $table->timestamps();
            $table->unique(array('id_campus', 'id_tutelle', 'id_classe', 'id_cycle', 'id_nniveau', 'id_eleve', 'annee_academique'), 'tutelle_matricule_student_context_unique');
            $table->unique(array('id_tutelle', 'annee_academique', 'matricule'), 'tutelle_matricule_code_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('academic_tutelle_matricules');
    }
}
