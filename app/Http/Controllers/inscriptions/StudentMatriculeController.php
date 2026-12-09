<?php namespace gesecole\Http\Controllers\inscriptions;

use gesecole\Http\Controllers\Controller;
use gesecole\Campus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentMatriculeController extends Controller
{
    public function __construct()
    {
        $this->renewSchoolYear();
    }

    public function index(Request $request)
    {
        $this->validate($request, array('cycle' => 'integer|min:1', 'niveau' => 'integer|min:1', 'filiere' => 'integer|min:1', 'specialite' => 'integer|min:1'));
        $cycles = DB::table('cycle')->orderBy('nom')->get();
        $campus = $this->currentCampus();
        $cycle = (int) $request->input('cycle', 0);
        $niveaux = DB::table('n_niveaus')->orderBy('nom')->get();
        $filieres = DB::table('niveau')->orderBy('nom')->get();
        $specialites = DB::table('classe')->orderBy('nom')->get();
        $niveau = (int) $request->input('niveau', 0);
        $filiere = (int) $request->input('filiere', 0);
        $specialite = (int) $request->input('specialite', 0);
        $students = array();

        if ($cycle) {
            $query = DB::table('inscription as i')->join('eleve as e', 'e.id', '=', 'i.id_eleve')
                ->leftJoin('classe as sp', 'sp.id', '=', 'i.id_classe')
                ->leftJoin('niveau as f', 'f.id', '=', 'sp.id_niveau')
                ->leftJoin('n_niveaus as nn', 'nn.id', '=', 'i.id_nniveau')
                ->where('i.id_cycle', $cycle)->where('i.desinscrire', 0)
                ->whereRaw("REPLACE(i.annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', session('year'))))
                ->whereRaw($this->campusVisibilitySql('i.id_campus'), array($this->currentCampusId()));
            if ($niveau) { $query->where('i.id_nniveau', $niveau)->where('nn.id_cycle', $cycle); }
            if ($filiere) { $query->where('sp.id_niveau', $filiere); }
            if ($specialite) { $query->where('i.id_classe', $specialite); }
            $students = $query->select('i.id as inscription_id', 'i.id_eleve', 'i.id_cycle', 'i.id_nniveau', 'i.id_classe',
                'e.matricule', 'e.nom', 'e.prenom', 'nn.nom as niveau_nom', 'f.nom as filiere_nom', 'sp.nom as specialite_nom', 'sp.id_niveau as id_filiere')
                ->orderBy('e.nom')->orderBy('e.prenom')->orderBy('i.id')->get();
        }

        return view('inscriptions.student_matricules', array('titre' => 'Modification des matricules et dossiers etudiants',
            'cycles' => $cycles, 'niveaux' => $niveaux, 'filieres' => $filieres, 'specialites' => $specialites,
            'students' => $students, 'cycle' => $cycle, 'niveau' => $niveau, 'filiere' => $filiere, 'specialite' => $specialite, 'campus' => $campus));
    }

    public function update(Request $request)
    {
        $this->validate($request, array('cycle' => 'required|integer|min:1', 'niveau' => 'integer|min:1', 'filiere' => 'integer|min:1',
            'specialite' => 'integer|min:1', 'selection' => 'required|array', 'selection.*' => 'integer|min:1'));
        $cycle = (int) $request->input('cycle');
        $selected = array_values(array_unique(array_map('intval', $request->input('selection', array()))));
        if (!$selected || in_array(0, $selected)) {
            return redirect()->back()->withErrors(array('selection' => 'Cochez au moins un etudiant.'))->withInput();
        }
        $campus = $this->currentCampusId();
        $year = str_replace(' ', '', session('year'));
        $visibility = $this->campusVisibilitySql('i.id_campus');
        $ids = DB::table('inscription as i')->whereIn('i.id', $selected)->where('i.id_cycle', $cycle)
            ->where('i.desinscrire', 0)->whereRaw("REPLACE(i.annee_scolaire, ' ', '') = ?", array($year))
            ->whereRaw($visibility, array($campus))->lists('i.id');
        $ids = array_map('intval', $ids);
        if (count(array_diff($selected, $ids))) { abort(403); }

        $filterNiveau = (int) $request->input('niveau', 0);
        $filterFiliere = (int) $request->input('filiere', 0);
        $filterSpecialite = (int) $request->input('specialite', 0);
        $rows = DB::table('inscription as i')->join('classe as sp', 'sp.id', '=', 'i.id_classe')->whereIn('i.id', $selected)
            ->select('i.id', 'i.id_eleve', 'i.id_cycle', 'i.id_nniveau', 'i.id_classe', 'sp.id_niveau')->get();
        $byId = array();
        foreach ($rows as $row) { $byId[$row->id] = $row; }
        foreach ($selected as $id) {
            if (!isset($byId[$id]) || ($filterNiveau && ((int) $byId[$id]->id_nniveau !== $filterNiveau || (int) $byId[$id]->id_cycle !== $cycle)) ||
                ($filterFiliere && (int) $byId[$id]->id_niveau !== $filterFiliere) ||
                ($filterSpecialite && (int) $byId[$id]->id_classe !== $filterSpecialite)) { abort(403); }
        }

        $matricules = (array) $request->input('matricule', array());
        $noms = (array) $request->input('nom', array());
        $prenoms = (array) $request->input('prenom', array());
        $specialites = (array) $request->input('nouvelle_specialite', array());
        foreach ($selected as $id) {
            $matricules[$id] = isset($matricules[$id]) ? trim((string) $matricules[$id]) : '';
            $noms[$id] = isset($noms[$id]) ? trim((string) $noms[$id]) : '';
            $prenoms[$id] = isset($prenoms[$id]) ? trim((string) $prenoms[$id]) : '';
            $specialites[$id] = isset($specialites[$id]) ? (int) $specialites[$id] : 0;
            if ($specialites[$id]) {
                $class = DB::table('classe')->where('id', $specialites[$id])->where('id_niveau', $byId[$id]->id_niveau)->first();
                if (!$class) { abort(422); }
            }
            $matricule = $matricules[$id];
            if ($matricule !== '' && DB::table('eleve')->whereRaw('LOWER(COALESCE(matricule, \'\')) = LOWER(?)', array($matricule))
                ->where('id', '<>', $byId[$id]->id_eleve)->exists()) {
                return redirect()->back()->withErrors(array('matricule' => 'Le matricule '.$matricule.' est deja attribue.'))->withInput();
            }
        }

        DB::transaction(function () use ($selected, $byId, $matricules, $noms, $prenoms, $specialites) {
            foreach ($selected as $id) {
                $row = $byId[$id];
                DB::table('eleve')->where('id', $row->id_eleve)->update(array(
                    'matricule' => trim($matricules[$id]), 'nom' => trim($noms[$id]), 'prenom' => trim($prenoms[$id])));
                if ($specialites[$id]) {
                    DB::table('inscription')->where('id', $id)->update(array('id_classe' => (int) $specialites[$id]));
                }
            }
        });
        return redirect()->to(url('/inscriptions/matricules?'.http_build_query(array('cycle' => $cycle, 'niveau' => $filterNiveau,
            'filiere' => $filterFiliere, 'specialite' => $filterSpecialite))))->with('matricules_message', count($selected).' dossier(s) etudiant mis a jour.');
    }
}
