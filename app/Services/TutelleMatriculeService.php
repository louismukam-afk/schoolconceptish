<?php namespace gesecole\Services;

use Illuminate\Support\Facades\DB;

class TutelleMatriculeService {
    public function choices()
    {
        $assignments = array(); $ids = array();
        foreach (DB::table('specialite_tutelle')->get(array('id_classe', 'id_tutelle')) as $row) {
            $assignments[$row->id_tutelle][] = (string) $row->id_classe;
            $ids[$row->id_tutelle] = $row->id_tutelle;
        }
        return array(
            'matricule_tutelles' => DB::table('tutelles_academiques')->whereIn('id', array_values($ids))->orderBy('nom')->get(),
            'matricule_assignments' => $assignments,
        );
    }

    public function applyToAttestations(&$attestations, $context, $source, $tutelleId)
    {
        if (!in_array($source, array('inscription', 'tutelle'), true)) abort(422, 'Source du matricule invalide.');
        $ids = array();
        foreach ($attestations as $attestation) $ids[] = $attestation['eleve']->id;
        if (!$ids) return;
        if ($source === 'tutelle') {
            if (!$tutelleId || !DB::table('specialite_tutelle')->where('id_classe', $context['id_classe'])->where('id_tutelle', $tutelleId)->exists()) {
                abort(422, 'La tutelle du matricule ne correspond pas a cette specialite.');
            }
            $codes = DB::table('academic_tutelle_matricules')->where('id_campus', $context['id_campus'])
                ->where('id_tutelle', $tutelleId)->where('id_classe', $context['id_classe'])
                ->where('id_cycle', $context['id_cycle'])->where('id_nniveau', $context['id_nniveau'])
                ->where('annee_academique', $context['year'])->whereIn('id_eleve', $ids)->lists('matricule', 'id_eleve');
        } else {
            $codes = DB::table('eleve')->whereIn('id', $ids)->lists('matricule', 'id');
        }
        foreach ($attestations as &$attestation) {
            $id = $attestation['eleve']->id;
            if (empty($codes[$id])) abort(422, 'Matricule manquant pour un etudiant admis.');
            $attestation['eleve']->matricule = $codes[$id];
        }
        unset($attestation);
    }

    public function context($input, $campusId)
    {
        $context = array('id_campus' => (int) $campusId);
        if (!$context['id_campus']) abort(422, 'Selectionnez un campus.');
        foreach (array('id_tutelle', 'id_niveau', 'id_classe', 'id_cycle', 'id_nniveau') as $key) {
            if (!isset($input[$key]) || !ctype_digit((string) $input[$key]) || (int) $input[$key] <= 0) abort(422, 'Selection obligatoire : '.$key);
            $context[$key] = (int) $input[$key];
        }
        $context['year'] = isset($input['annee_academique']) ? trim($input['annee_academique']) : '';
        if (!preg_match('/^(\d{4})-(\d{4})$/', $context['year'], $years) || (int) $years[2] !== (int) $years[1] + 1) abort(422, 'Annee academique invalide. Utilisez AAAA-AAAA.');

        $classe = DB::table('classe')->where('id', $context['id_classe'])->where('id_niveau', $context['id_niveau'])->first();
        if (!$classe || !DB::table('niveau')->where('id', $context['id_niveau'])->exists()) abort(422, 'La specialite ne correspond pas a cette filiere.');
        if (!DB::table('n_niveaus')->where('id', $context['id_nniveau'])->where('id_cycle', $context['id_cycle'])->exists()) abort(422, 'Le niveau ne correspond pas au cycle.');
        if (!DB::table('cycle')->where('id', $context['id_cycle'])->exists()) abort(422, 'Cycle inconnu.');
        if (!DB::table('tutelles_academiques')->where('id', $context['id_tutelle'])->exists()) abort(422, 'Tutelle inconnue.');
        if (!DB::table('campus_specialite')->where('id_campus', $context['id_campus'])->where('id_classe', $context['id_classe'])->exists()) abort(403, 'Specialite non affectee au campus.');
        if (!DB::table('specialite_tutelle')->where('id_tutelle', $context['id_tutelle'])->where('id_classe', $context['id_classe'])->exists()) abort(403, 'Specialite non affectee a la tutelle.');
        return $context;
    }

    public function students($context)
    {
        $query = DB::table('inscription as i')->join('eleve as e', 'e.id', '=', 'i.id_eleve')
            ->leftJoin('academic_tutelle_matricules as tm', function ($join) use ($context) {
                $join->on('tm.id_eleve', '=', 'e.id')
                    ->where('tm.id_campus', '=', $context['id_campus'])
                    ->where('tm.id_tutelle', '=', $context['id_tutelle'])
                    ->where('tm.id_classe', '=', $context['id_classe'])
                    ->where('tm.id_cycle', '=', $context['id_cycle'])
                    ->where('tm.id_nniveau', '=', $context['id_nniveau'])
                    ->where('tm.annee_academique', '=', $context['year']);
            })
            ->where('i.annee_scolaire', $context['year'])
            ->where('i.id_classe', $context['id_classe'])
            ->where('i.id_cycle', $context['id_cycle'])
            ->where('i.id_nniveau', $context['id_nniveau'])
            ->where(function ($q) { $q->where('i.desinscrire', 0)->orWhereNull('i.desinscrire'); });
        (new AcademicDocumentService)->campus($query, 'i.id_campus', $context);
        return $query->select('e.id', 'e.nom', 'e.prenom', 'e.matricule as matricule_inscription', 'tm.id as matricule_id', 'tm.matricule as matricule_tutelle')
            ->distinct()->orderBy('e.nom')->orderBy('e.prenom')->get();
    }

    public function generate($context, $initiales)
    {
        $parts = array();
        foreach (array('tutelle', 'specialite', 'campus') as $key) {
            $value = isset($initiales[$key]) ? strtoupper(trim($initiales[$key])) : '';
            if ($value !== '' && !preg_match('/^[A-Z0-9]{1,12}$/', $value)) abort(422, 'Initiales invalides. Utilisez au plus 12 lettres ou chiffres par champ.');
            if ($value !== '') $parts[] = $value;
        }
        $prefix = $parts ? implode('-', $parts).'-' : '';
        $service = $this;
        return DB::transaction(function () use ($context, $prefix, $service) {
            DB::table('tutelles_academiques')->where('id', $context['id_tutelle'])->lockForUpdate()->first();
            $next = 1;
            $codes = DB::table('academic_tutelle_matricules')->where('id_tutelle', $context['id_tutelle'])
                ->where('annee_academique', $context['year'])->lists('matricule');
            foreach ($codes as $code) {
                if (preg_match('/^'.preg_quote($prefix, '/').'([0-9]{4})$/', $code, $match)) $next = max($next, (int) $match[1] + 1);
            }
            $created = 0;
            foreach ($service->students($context) as $student) {
                if ($student->matricule_id) continue;
                if ($next > 9999) abort(422, 'La numerotation a quatre chiffres est epuisee pour ce prefixe.');
                DB::table('academic_tutelle_matricules')->insert(array(
                    'id_campus' => $context['id_campus'], 'id_tutelle' => $context['id_tutelle'],
                    'id_niveau' => $context['id_niveau'], 'id_classe' => $context['id_classe'],
                    'id_cycle' => $context['id_cycle'], 'id_nniveau' => $context['id_nniveau'],
                    'id_eleve' => $student->id, 'annee_academique' => $context['year'],
                    'matricule' => $prefix.sprintf('%04d', $next++),
                    'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ));
                $created++;
            }
            return $created;
        });
    }

    public function update($context, $studentId, $matricule)
    {
        $student = null;
        foreach ($this->students($context) as $row) if ((int) $row->id === (int) $studentId) $student = $row;
        if (!$student || !$student->matricule_id) abort(404, 'Matricule de tutelle introuvable dans cette selection.');
        if (DB::table('academic_tutelle_matricules')->where('id_tutelle', $context['id_tutelle'])
            ->where('annee_academique', $context['year'])->where('matricule', $matricule)
            ->where('id', '<>', $student->matricule_id)->exists()) abort(422, 'Ce matricule est deja utilise par cette tutelle pour cette annee.');
        DB::table('academic_tutelle_matricules')->where('id', $student->matricule_id)->update(array('matricule' => $matricule, 'updated_at' => date('Y-m-d H:i:s')));
    }
}
