<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class CreateStudentAccessServices extends Migration
{
    public function up()
    {
        Schema::create('student_access_services', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_campus')->index();
            $table->string('nom', 255);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(array('id_campus', 'nom'));
        });
        Schema::create('student_access_decisions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_campus');
            $table->integer('id_eleve');
            $table->integer('id_service');
            $table->string('annee_scolaire', 32);
            $table->integer('decision');
            $table->text('motif');
            $table->text('livrable');
            $table->date('legacy_start')->nullable();
            $table->date('legacy_end')->nullable();
            $table->integer('id_creator');
            $table->timestamp('created_at');
            $table->index(array('id_campus', 'id_eleve', 'annee_scolaire', 'id_service'), 'student_access_lookup');
            $table->index(array('id_campus', 'created_at'), 'student_access_period');
        });
        // Preserve the last known legacy decision without inventing its history.
        $campuses = \DB::table('campus')->orderBy('id')->get();
        $defaultCampus = count($campuses) ? $campuses[0]->id : null;
        $services = array();
        foreach (\DB::table('acces_eleves')->orderBy('id')->get() as $old) {
            $campus = $old->id_campus ? $old->id_campus : $defaultCampus;
            if (!$campus || !in_array((int) $old->decision, array(1, 2))) { continue; }
            if (!isset($services[$campus])) {
                $services[$campus] = \DB::table('student_access_services')->insertGetId(array(
                    'id_campus' => $campus, 'nom' => 'Decisions historiques',
                    'description' => 'Reprise des decisions du systeme precedent',
                    'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
            }
            \DB::table('student_access_decisions')->insert(array(
                'id_campus' => $campus, 'id_eleve' => $old->id_eleve,
                'id_service' => $services[$campus], 'annee_scolaire' => $old->annee_scolaire,
                'decision' => $old->decision, 'motif' => 'Decision reprise de l ancien systeme',
                'livrable' => 'Non renseigne dans l ancien systeme',
                'legacy_start' => $old->date_debut, 'legacy_end' => $old->date_fin,
                'id_creator' => $old->id_last_editor ?: 0, 'created_at' => date('Y-m-d H:i:s')));
        }
    }

    public function down()
    {
        Schema::dropIfExists('student_access_decisions');
        Schema::dropIfExists('student_access_services');
    }
}

