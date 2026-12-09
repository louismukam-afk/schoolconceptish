<?php namespace gesecole\Http\Controllers\inscriptions;

use gesecole\Http\Controllers\Controller;
use gesecole\Services\StudentAccessDecisions;
use gesecole\Vars;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentAccessController extends Controller
{
    public function __construct() { $this->renewSchoolYear(); }

    public function services()
    {
        $campus = $this->currentCampusId();
        return view('inscriptions.access_services', array('titre' => 'Services de controle des acces',
            'services' => DB::table('student_access_services')->where('id_campus', $campus)->orderBy('nom')->get()));
    }

    public function storeService(Request $request)
    {
        $this->validate($request, array('nom' => 'required|max:255', 'description' => 'max:5000'));
        $campus = $this->currentCampusId();
        if (!$campus) { abort(403); }
        if (trim($request->input('nom')) === '') { return redirect()->back()->withErrors(array('nom' => 'Le nom est obligatoire.'))->withInput(); }
        if (DB::table('student_access_services')->where('id_campus', $campus)->where('nom', trim($request->input('nom')))->exists()) {
            return redirect()->back()->withErrors(array('nom' => 'Ce service existe deja dans ce campus.'))->withInput();
        }
        DB::table('student_access_services')->insert(array('id_campus' => $campus, 'nom' => trim($request->input('nom')),
            'description' => $request->input('description'), 'requires_period' => $request->input('requires_period') ? true : false, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        return redirect()->back()->with('access_message', 'Service cree.');
    }

    public function updateService(Request $request, $id)
    {
        $this->validate($request, array('nom' => 'required|max:255', 'description' => 'max:5000'));
        $campus = $this->currentCampusId();
        $service = DB::table('student_access_services')->where('id_campus', $campus)->where('id', (int) $id)->first();
        if (!$service) { abort(404); }
        $name = trim($request->input('nom'));
        if ($name === '') { return redirect()->back()->withErrors(array('nom' => 'Le nom est obligatoire.'))->withInput(); }
        if (DB::table('student_access_services')->where('id_campus', $campus)->where('nom', $name)->where('id', '<>', $service->id)->exists()) {
            return redirect()->back()->withErrors(array('nom' => 'Ce service existe deja dans ce campus.'))->withInput();
        }
        DB::table('student_access_services')->where('id_campus', $campus)->where('id', $service->id)->update(array(
            'nom' => $name, 'description' => $request->input('description'),
            'requires_period' => $request->input('requires_period') ? true : false, 'updated_at' => date('Y-m-d H:i:s')));
        return redirect()->to(url('/inscriptions/acces/services'))->with('access_message', 'Service modifie.');
    }

    public function deleteService($id)
    {
        $campus = $this->currentCampusId();
        $deleted = DB::transaction(function () use ($campus, $id) {
            $service = DB::table('student_access_services')->where('id_campus', $campus)->where('id', (int) $id)->lockForUpdate()->first();
            if (!$service) { abort(404); }
            if (DB::table('student_access_decisions')->where('id_service', $service->id)->exists()) { return false; }
            DB::table('student_access_services')->where('id_campus', $campus)->where('id', $service->id)->delete();
            return true;
        });
        if (!$deleted) { return redirect()->back()->withErrors(array('service' => 'Ce service ne peut pas etre supprime : des decisions lui sont rattachees. Leur historique et les refus actifs doivent etre conserves.')); }
        return redirect()->back()->with('access_message', 'Service supprime.');
    }

    public function searchStudents(Request $request)
    {
        $this->validate($request, array('search' => 'max:255'));
        $search = trim((string) $request->input('search', ''));
        $students = null;
        if ($search !== '') {
            $campus = $this->currentCampusId();
            $visibility = $this->campusVisibilitySql('i.id_campus');
            $year = str_replace(' ', '', session('year'));
            $pattern = '%'.$search.'%';
            $students = DB::table('eleve as e')->whereExists(function ($query) use ($campus, $visibility, $year) {
                $query->select(DB::raw('1'))->from('inscription as i')->whereRaw('i.id_eleve = e.id')
                    ->whereRaw($visibility, array($campus))->whereRaw("REPLACE(i.annee_scolaire, ' ', '') = ?", array($year));
            })->where(function ($query) use ($pattern, $search) {
                $query->whereRaw("LOWER(COALESCE(e.nom, '') || ' ' || COALESCE(e.prenom, '')) LIKE LOWER(?)", array($pattern))
                    ->orWhereRaw("LOWER(COALESCE(e.matricule, '')) LIKE LOWER(?)", array($pattern))
                    ->orWhereRaw('CAST(e.id AS TEXT) = ?', array($search));
            })->select('e.id', 'e.nom', 'e.prenom', 'e.matricule')->orderBy('e.nom')->orderBy('e.prenom')->paginate(30);
        }
        return view('inscriptions.access_student_search', array('titre' => 'Recherche de statut etudiant', 'search' => $search, 'students' => $students));
    }

    public function updateServicePeriod(Request $request, $id)
    {
        $campus = $this->currentCampusId();
        $service = DB::table('student_access_services')->where('id_campus', $campus)->where('id', (int) $id)->first();
        if (!$service) { abort(404); }
        DB::table('student_access_services')->where('id_campus', $campus)->where('id', $service->id)
            ->update(array('requires_period' => $request->input('requires_period') ? true : false, 'updated_at' => date('Y-m-d H:i:s')));
        return redirect()->back()->with('access_message', 'Parametres du service mis a jour.');
    }

    public function decide(Request $request)
    {
        $this->validate($request, array('id_eleve' => 'required|integer', 'services' => 'required|array',
            'decision' => 'required|in:1,2', 'motif' => 'required|max:5000', 'livrable' => 'required|max:5000'));
        $campus = $this->currentCampusId();
        $id = (int) $request->input('id_eleve');
        $ids = array_unique(array_map('intval', $request->input('services')));
        if (!$campus || !count($ids) || in_array(0, $ids)) { abort(422); }
        $exists = DB::table('inscription')->where('id_eleve', $id)->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', session('year'))))
            ->whereRaw($this->campusVisibilitySql('id_campus'), array($campus))->exists();
        if (!$exists) { abort(404); }
        $services = DB::table('student_access_services')->where('id_campus', $campus)->whereIn('id', $ids)->get();
        if (count($services) !== count($ids)) { abort(403); }
        $decision = (int) $request->input('decision');
        $motif = trim($request->input('motif'));
        $livrable = trim($request->input('livrable'));
        if ($motif === '' || $livrable === '') { return redirect()->back()->withErrors(array('motif' => 'Le motif et le livrable sont obligatoires.'))->withInput(); }
        $needsPeriod = false;
        foreach ($services as $service) { if ($service->requires_period) { $needsPeriod = true; } }
        $start = $request->input('valid_from');
        $end = $request->input('valid_until');
        $hasMoratorium = $request->input('moratorium') == '1';
        $amount = $request->input('moratorium_amount');
        $due = $request->input('moratorium_due');
        if ($decision === Vars::DECISION_ALLOW && $needsPeriod) {
            $rules = array('valid_from' => 'required|date_format:Y-m-d', 'valid_until' => 'required|date_format:Y-m-d');
            if ($hasMoratorium) { $rules['moratorium_amount'] = 'required|numeric|min:0.01|max:99999999999999.99'; $rules['moratorium_due'] = 'required|date_format:Y-m-d'; }
            $this->validate($request, $rules);
            if ($end < $start) { return redirect()->back()->withErrors(array('valid_until' => 'La date de fin doit suivre la date de debut.'))->withInput(); }
            if ($hasMoratorium && ($due < $start || $due > $end)) {
                return redirect()->back()->withErrors(array('moratorium_due' => 'La date du moratoire doit etre comprise dans la periode autorisee.'))->withInput();
            }
        }
        DB::transaction(function () use ($campus, $id, $services, $decision, $motif, $livrable, $start, $end, $hasMoratorium, $amount, $due) {
            $locked = DB::table('student_access_services')->where('id_campus', $campus)->whereIn('id', array_map(function ($service) { return $service->id; }, $services))->orderBy('id')->lockForUpdate()->get();
            if (count($locked) !== count($services)) { abort(409); }
            $periodSettings = array();
            foreach ($services as $service) { $periodSettings[$service->id] = (bool) $service->requires_period; }
            foreach ($locked as $service) {
                if ($periodSettings[$service->id] !== (bool) $service->requires_period) { abort(409); }
                $period = $decision === Vars::DECISION_ALLOW && $service->requires_period;
                DB::table('student_access_decisions')->insert(array('id_campus' => $campus, 'id_eleve' => $id,
                    'id_service' => $service->id, 'annee_scolaire' => session('year'), 'decision' => $decision,
                    'motif' => $motif, 'livrable' => $livrable, 'id_creator' => \Auth::user()->id,
                    'valid_from' => $period ? $start : null, 'valid_until' => $period ? $end : null,
                    'moratorium_amount' => $period && $hasMoratorium ? $amount : null,
                    'moratorium_due' => $period && $hasMoratorium ? $due : null,
                    'created_at' => date('Y-m-d H:i:s')));
            }
        });
        $params = array('id' => $id);
        if ($request->input('id_inscription')) { $params['id_inscription'] = (int) $request->input('id_inscription'); }
        return redirect()->to(url('/inscriptions/eleve/status').'?'.http_build_query($params))->with('access_message', 'Decision enregistree pour les services selectionnes.');
    }

    public function report(Request $request)
    {
        $user = \Auth::user();
        if (!$user || !$user->canDoAction(\gesecole\Action::ACTION_REGISTRATION_STUDENT_ACCESS_REPORT)) { abort(403); }
        $this->validate($request, array('debut' => 'date_format:Y-m-d', 'fin' => 'date_format:Y-m-d'));
        $campus = $this->currentCampusId();
        $debut = $request->input('debut', date('Y-m-01'));
        $fin = $request->input('fin', date('Y-m-d'));
        if ($debut > $fin) { return redirect()->back()->withErrors(array('fin' => 'La date de fin doit suivre la date de debut.')); }
        $campusJoin = $this->isHistoricalSchoolYear() ? DB::raw('COALESCE(i.id_campus, d.id_campus)') : 'i.id_campus';
        $query = DB::table('student_access_decisions as d')->join('student_access_services as s', 's.id', '=', 'd.id_service')
            ->join('eleve as e', 'e.id', '=', 'd.id_eleve')
            ->join('inscription as i', function ($join) use ($campusJoin) { $join->on('i.id_eleve', '=', 'd.id_eleve')->on($campusJoin, '=', 'd.id_campus')->on(DB::raw("REPLACE(i.annee_scolaire, ' ', '')"), '=', DB::raw("REPLACE(d.annee_scolaire, ' ', '')")); })
            ->leftJoin('classe as c', 'c.id', '=', 'i.id_classe')->leftJoin('niveau as f', 'f.id', '=', 'c.id_niveau')
            ->leftJoin('n_niveaus as n', 'n.id', '=', 'i.id_nniveau')->leftJoin('cycle as cy', 'cy.id', '=', 'i.id_cycle')
            ->where('d.id_campus', $campus)->where('s.id_campus', $campus)->whereRaw("REPLACE(d.annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', session('year'))))
            ->where('d.created_at', '<', date('Y-m-d', strtotime($fin.' +1 day')));
        $snapshotQuery = clone $query;
        $query->where('d.created_at', '>=', $debut);
        foreach (array('service' => 'd.id_service', 'decision' => 'd.decision', 'specialite' => 'i.id_classe', 'niveau' => 'i.id_nniveau', 'cycle' => 'i.id_cycle', 'filiere' => 'c.id_niveau') as $key => $column) {
            if ($request->input($key)) { $query->where($column, (int) $request->input($key)); }
        }
        $rows = $query->select('d.*', 's.nom as service_nom', 'e.nom as eleve_nom', 'e.prenom', 'e.matricule', 'c.nom as specialite_nom', 'f.nom as filiere_nom', 'n.nom as niveau_nom', 'cy.nom as cycle_nom')->distinct()->orderBy('d.created_at', 'desc')->orderBy('d.id', 'desc')->get();
        $snapshotCandidates = $snapshotQuery->select('d.*', 's.nom as service_nom', 'e.nom as eleve_nom', 'e.prenom', 'e.matricule',
            'c.nom as specialite_nom', 'f.nom as filiere_nom', 'n.nom as niveau_nom', 'cy.nom as cycle_nom',
            'i.id_classe', 'i.id_nniveau', 'i.id_cycle', 'c.id_niveau as id_filiere')->distinct()
            ->orderBy('d.created_at', 'desc')->orderBy('d.id', 'desc')->get();
        $snapshot = array();
        $seen = array();
        $snapshotGlobal = array();
        $snapshotLatest = array();
        $studentRows = array();
        foreach ($snapshotCandidates as $candidate) {
            $key = $candidate->id_eleve.':'.$candidate->id_service;
            if (!isset($snapshotLatest[$key])) {
                $effective = clone $candidate;
                $effectiveRows = StudentAccessDecisions::applyLegacyValidity(array($effective), $fin);
                $snapshotLatest[$key] = $effectiveRows[0];
                $studentRows[$candidate->id_eleve][] = $effectiveRows[0];
            }
        }
        foreach ($studentRows as $studentId => $decisions) {
            $snapshotGlobal[$studentId] = StudentAccessDecisions::aggregate($decisions);
        }
        foreach ($snapshotCandidates as $row) {
            $key = $row->id_eleve.':'.$row->id_service.':'.$row->id_classe.':'.$row->id_nniveau.':'.$row->id_cycle;
            if (isset($seen[$key])) { continue; }
            $seen[$key] = true;
            $row->global_status = $snapshotGlobal[$row->id_eleve];
            $effective = $snapshotLatest[$row->id_eleve.':'.$row->id_service];
            $row->decision = $effective->decision;
            $row->motif = $effective->motif;
            // Apply filters only after selecting the latest decision, so old decisions cannot reappear.
            $matches = true;
            foreach (array('service' => 'id_service', 'specialite' => 'id_classe', 'niveau' => 'id_nniveau', 'cycle' => 'id_cycle', 'filiere' => 'id_filiere') as $filter => $field) {
                if ($request->input($filter) && (int) $request->input($filter) !== (int) $row->$field) { $matches = false; }
            }
            if ($request->input('decision') && (int) $request->input('decision') !== (int) $row->decision) { $matches = false; }
            if ($request->input('global') && (int) $request->input('global') !== (int) $row->global_status) { $matches = false; }
            if ($matches) { $snapshot[] = $row; }
        }
        $globalStatuses = array();
        foreach ($rows as $row) {
            if (!isset($globalStatuses[$row->id_eleve])) {
                $globalStatuses[$row->id_eleve] = isset($snapshotGlobal[$row->id_eleve]) ? $snapshotGlobal[$row->id_eleve] : Vars::DECISION_UNSET;
            }
            $row->global_status = $globalStatuses[$row->id_eleve];
        }
        if ($request->input('global')) {
            $requestedGlobal = (int) $request->input('global');
            $rows = array_values(array_filter($rows, function ($row) use ($requestedGlobal) { return (int) $row->global_status === $requestedGlobal; }));
        }
        return view('inscriptions.access_report', array('titre' => 'Historique des decisions d acces', 'rows' => $rows,
            'debut' => $debut, 'fin' => $fin, 'filters' => $request->all(), 'snapshot' => $snapshot,
            'services' => DB::table('student_access_services')->where('id_campus', $campus)->orderBy('nom')->get(),
            'specialites' => DB::table('classe')->orderBy('nom')->get(), 'filieres' => DB::table('niveau')->orderBy('nom')->get(),
            'niveaux' => DB::table('n_niveaus')->orderBy('nom')->get(), 'cycles' => DB::table('cycle')->orderBy('nom')->get()));
    }
}

