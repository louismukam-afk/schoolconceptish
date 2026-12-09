<?php namespace gesecole\Http\Controllers\eleves;

use gesecole\Http\Controllers\Controller;
use gesecole\TutelleAcademique;
use gesecole\classe;
use gesecole\cycle;
use gesecole\NNiveau;
use gesecole\niveau;
use gesecole\Services\TutelleMatriculeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class tutelleMatriculeController extends Controller {
    private function authorizeManagement()
    {
        if (Auth::user()->isTeacher()) abort(403, 'Gestion des matricules reservee a l administration.');
    }

    private function selection(Request $request)
    {
        return $request->only('id_tutelle', 'id_niveau', 'id_classe', 'id_cycle', 'id_nniveau', 'annee_academique');
    }

    public function index(Request $request)
    {
        $this->authorizeManagement();
        $this->renewSchoolYear();
        $campusId = $this->currentCampusId();
        $classIds = DB::table('campus_specialite')->where('id_campus', $campusId)->lists('id_classe');
        $assignments = DB::table('specialite_tutelle')->whereIn('id_classe', $classIds)->get();
        $tutelleIds = array(); $affectations = array();
        foreach ($assignments as $row) {
            $tutelleIds[$row->id_tutelle] = $row->id_tutelle;
            $affectations[$row->id_classe][] = (string) $row->id_tutelle;
        }
        $selection = $this->selection($request);
        if (!isset($selection['annee_academique'])) $selection['annee_academique'] = session('year');
        $context = null; $students = array();
        if ($request->input('id_tutelle') && $request->input('id_niveau') && $request->input('id_classe') && $request->input('id_cycle') && $request->input('id_nniveau')) {
            $service = new TutelleMatriculeService;
            $context = $service->context($selection, $campusId);
            $students = $service->students($context);
        }
        return view('eleves.academic_documents.matricules', array(
            'titre' => 'Matricules par tutelle', 'selection' => $selection, 'context' => $context,
            'students' => $students, 'campus' => $this->currentCampus(),
            'tutelles' => TutelleAcademique::whereIn('id', array_values($tutelleIds))->orderBy('nom')->get(),
            'filieres' => niveau::orderBy('nom')->get(),
            'classes' => classe::whereIn('id', $classIds)->orderBy('nom')->get(),
            'cycles' => cycle::orderBy('nom')->get(), 'niveaux' => NNiveau::orderBy('ordre')->get(),
            'affectations' => $affectations,
        ));
    }

    public function generate(Request $request)
    {
        $this->authorizeManagement();
        foreach (array('initiale_tutelle', 'initiale_specialite', 'initiale_campus') as $key) {
            $request->merge(array($key => trim((string) $request->input($key))));
        }
        $this->validate($request, array(
            'initiale_tutelle' => 'regex:/^[A-Za-z0-9]{1,12}$/',
            'initiale_specialite' => 'regex:/^[A-Za-z0-9]{1,12}$/',
            'initiale_campus' => 'regex:/^[A-Za-z0-9]{1,12}$/',
        ));
        $context = (new TutelleMatriculeService)->context($this->selection($request), $this->currentCampusId());
        $count = (new TutelleMatriculeService)->generate($context, array(
            'tutelle' => $request->input('initiale_tutelle'),
            'specialite' => $request->input('initiale_specialite'),
            'campus' => $request->input('initiale_campus'),
        ));
        return redirect()->to('/eleves/notes/matricules-tutelles?'.http_build_query($this->selection($request)))
            ->with('success', $count.' matricule(s) genere(s).');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeManagement();
        $request->merge(array('matricule' => trim((string) $request->input('matricule'))));
        $this->validate($request, array('matricule' => 'required|max:100'));
        $context = (new TutelleMatriculeService)->context($this->selection($request), $this->currentCampusId());
        (new TutelleMatriculeService)->update($context, $id, $request->input('matricule'));
        return redirect()->to('/eleves/notes/matricules-tutelles?'.http_build_query($this->selection($request)))
            ->with('success', 'Matricule de tutelle modifie.');
    }
}
