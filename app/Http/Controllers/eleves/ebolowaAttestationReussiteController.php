<?php namespace gesecole\Http\Controllers\eleves;

use gesecole\classe;
use gesecole\cycle;
use gesecole\Http\Controllers\Controller;
use gesecole\niveau;
use gesecole\NNiveau;
use gesecole\parametres;
use gesecole\ReleveNoteGeneration;
use gesecole\TutelleAcademique;
use gesecole\Services\TutelleMatriculeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ebolowaAttestationReussiteController extends Controller
{
    const GENERATION_TYPE = 'attestation_reussite_ebolowa';
    private $sourceReleveGeneration = null;

    public function __construct()
    {
        session(array('big_title' => trans('eleve.big_title')));
        if (session('year') == null) {
            $p = parametres::whereNom('annee_scolaire')->get()->first();
            if (count($p) <= 0) {
                $p = new parametres();
                $p->nom = 'annee_scolaire';
                $p->valeur = '2017-2018';
                $p->save();
            }
            session(array('year' => $p->valeur));
        }
    }

    public function index()
    {
        $values = array('titre' => 'Attestations de reussite Ebolowa');
        $values['classes'] = classe::orderBy('nom')->get();
        $values['cycles'] = cycle::all();
        $values['niveaux'] = niveau::all();
        $values['nniveaux'] = NNiveau::all();
        $values = array_merge($values, (new TutelleMatriculeService)->choices());
        $values['sources_releves'] = ReleveNoteGeneration::where('type', 'licence_ebolowa')
            ->where('annee_academique', session('year'))
            ->orderBy('id', 'desc')->get(array('id', 'id_classe', 'id_cycle', 'id_nniveau', 'created_at', 'nb_releves'));
        if (session('success')) {
            $values['success'] = session('success');
            Session::forget('success');
        }
        return view('eleves/classe_attestations_reussite_ebolowa', $values);
    }

    public function generate(Request $request)
    {
        $rules = array(
            'id' => 'required|numeric',
            'cycle' => 'required|numeric',
            'nniveau' => 'required|numeric',
            'source_releve_id' => 'required|numeric',
        );
        if ($request->input('periode_debut')) $rules['periode_debut'] = 'date';
        if ($request->input('periode_fin')) $rules['periode_fin'] = 'date';
        $this->validate($request, $rules);

        $idClasse = (int) $request->input('id');
        $idCycle = (int) $request->input('cycle');
        $idNniveau = (int) $request->input('nniveau');
        $classe = classe::findOrFail($idClasse);
        $cycle = cycle::find($idCycle);
        $nniveau = NNiveau::find($idNniveau);
        $niveau = niveau::find($classe->id_niveau);
        $campus = $this->currentCampus();
        $tutelle = $this->resolveEbolowaTutelle($idClasse);
        $attestations = $this->buildAttestations($idClasse, $idCycle, $idNniveau, (int) $request->input('source_releve_id'));
        if ($this->sourceReleveGeneration === null) {
            return \Response::json(array('success' => false, 'message' => 'Le releve selectionne ne correspond pas a cette specialite ou a cette annee.'), 422);
        }
        if (count($attestations) === 0) {
            return \Response::json(array('success' => false, 'message' => 'Aucun etudiant admis dans le releve selectionne.'), 422);
        }
        $source = $request->input('matricule_source', 'inscription');
        $matriculeTutelleId = (int) $request->input('id_tutelle_matricule');
        (new TutelleMatriculeService)->applyToAttestations($attestations, array(
            'id_campus' => $this->currentCampusId(), 'id_classe' => $idClasse,
            'id_cycle' => $idCycle, 'id_nniveau' => $idNniveau, 'year' => session('year'),
        ), $source, $matriculeTutelleId);

        $generation = new ReleveNoteGeneration();
        $generation->type = self::GENERATION_TYPE;
        $generation->annee_academique = session('year');
        $generation->id_niveau = $classe->id_niveau;
        $generation->id_classe = $idClasse;
        $generation->id_cycle = $idCycle;
        $generation->id_nniveau = $idNniveau;
        $generation->periode_debut = $request->input('periode_debut') ?: $this->sourceReleveGeneration['periode_debut'];
        $generation->periode_fin = $request->input('periode_fin') ?: $this->sourceReleveGeneration['periode_fin'];
        $generation->nb_releves = count($attestations);
        $generation->contenu = json_encode(array(
            'attestations' => $attestations,
            'classe' => $classe,
            'cycle' => $cycle,
            'nniveau' => $nniveau,
            'niveau' => $niveau,
            'campus' => $campus,
            'tutelle' => $tutelle,
            'source_releve_generation' => $this->sourceReleveGeneration,
            'matricule_source' => $source,
            'id_tutelle_matricule' => $source === 'tutelle' ? $matriculeTutelleId : null,
            'periode_debut' => $generation->periode_debut,
            'periode_fin' => $generation->periode_fin,
        ));
        $generation->hash_generation = hash('sha256', $generation->contenu);
        $generation->id_creator = \Auth::check() ? \Auth::user()->id : null;
        $generation->save();

        if ($request->ajax() || $request->input('ajax') == 1) {
            return \Response::json(array(
                'success' => true,
                'id' => $generation->id,
                'nb_attestations' => $generation->nb_releves,
                'url' => \URL::to('/eleves/attestations_reussite_ebolowa/generation/'.$generation->id.'/print')
            ));
        }

        return redirect()->to('/eleves/attestations_reussite_ebolowa/generation/'.$generation->id.'/print');
    }

    public function printSaved($id)
    {
        $generation = ReleveNoteGeneration::where('type', self::GENERATION_TYPE)->where('id', $id)->firstOrFail();
        $payload = json_decode($generation->contenu);
        if (!$payload) $payload = new \stdClass();
        if ((!isset($payload->attestations) || count($payload->attestations) <= 0)
            && isset($payload->source_releve_generation->id)
            && $generation->id_classe && $generation->id_cycle && $generation->id_nniveau) {
            $rebuilt = $this->buildAttestations($generation->id_classe, $generation->id_cycle, $generation->id_nniveau, $payload->source_releve_generation->id);
            if (count($rebuilt) > 0) {
                $payload->attestations = $rebuilt;
                $payload->source_releve_generation = $this->sourceReleveGeneration;
                $generation->nb_releves = count($rebuilt);
                $generation->contenu = json_encode($payload);
                $generation->hash_generation = hash('sha256', $generation->contenu);
                $generation->save();
                $payload = json_decode($generation->contenu);
            }
        }
        $classe = isset($payload->classe) ? $payload->classe : classe::find($generation->id_classe);

        return view('eleves/print_attestations_reussite_ndere', array(
            'titre' => 'Attestations de reussite Ebolowa',
            'attestations' => isset($payload->attestations) ? $payload->attestations : array(),
            'classe' => $classe,
            'cycle' => isset($payload->cycle) ? $payload->cycle : cycle::find($generation->id_cycle),
            'nniveau' => isset($payload->nniveau) ? $payload->nniveau : NNiveau::find($generation->id_nniveau),
            'niveau' => isset($payload->niveau) ? $payload->niveau : niveau::find($generation->id_niveau),
            'campus' => isset($payload->campus) ? $payload->campus : $this->currentCampus(),
            'tutelle' => $this->resolveEbolowaTutelle($classe ? $classe->id : null),
            'generation' => $generation,
            'periode_debut' => $generation->periode_debut,
            'periode_fin' => $generation->periode_fin,
            'page_size' => in_array(strtolower($requestPageSize = \Input::get('page_size', 'a4')), array('a3', 'a4')) ? strtoupper($requestPageSize) : 'A4',
            'attestation_city' => 'Ebolowa',
            'attestation_home_url' => '/eleves/attestations_reussite_ebolowa',
            'attestation_history_url' => '/eleves/attestations_reussite_ebolowa/historique',
            'attestation_signature_primary' => 'Le Doyen',
            'attestation_signature_primary_en' => 'The Dean',
            'attestation_template' => 'ebolowa',
            'attestation_page_orientation' => 'landscape',
        ));
    }

    public function history(Request $request)
    {
        $query = ReleveNoteGeneration::where('type', self::GENERATION_TYPE);
        if ($request->input('annee_academique')) {
            $query->where('annee_academique', $request->input('annee_academique'));
        }
        return view('eleves/attestations_reussite_ebolowa_historique', array(
            'titre' => 'Historique des attestations de reussite Ebolowa',
            'generations' => $query->orderBy('created_at', 'desc')->get()
        ));
    }

    public function destroy($id)
    {
        ReleveNoteGeneration::where('type', self::GENERATION_TYPE)->where('id', $id)->firstOrFail()->delete();
        return redirect()->to('/eleves/attestations_reussite_ebolowa/historique')
            ->with('success', 'Historique des attestations supprime.');
    }

    private function buildAttestations($idClasse, $idCycle, $idNniveau, $sourceId)
    {
        $this->sourceReleveGeneration = null;
        $source = ReleveNoteGeneration::where('type', 'licence_ebolowa')
            ->where('annee_academique', '=', session('year'))
            ->where('id_classe', '=', $idClasse)
            ->where('id_cycle', '=', $idCycle)
            ->where('id_nniveau', '=', $idNniveau)
            ->where('id', '=', $sourceId)
            ->orderBy('id', 'desc')
            ->first();

        if (!$source) return array();
        $this->sourceReleveGeneration = array('id' => $source->id, 'date' => $source->created_at, 'annee_academique' => $source->annee_academique,
            'periode_debut' => $source->periode_debut, 'periode_fin' => $source->periode_fin);
        $payload = json_decode($source->contenu);
        if (!$payload || !isset($payload->PV)) return array();

        $attestations = array();
        foreach ($payload->PV as $releve) {
            $student = isset($releve->eleve) ? $releve->eleve : null;
            if (!$student || !isset($releve->mgp) || !is_numeric($releve->mgp)) continue;

            $average20 = (float) $releve->mgp;
            if ($average20 > 20) $average20 = $average20 / 5;
            if ($average20 < 10) continue;

            $attestations[] = array(
                'eleve' => $student,
                'moyenne100' => $average20 * 5,
                'moyenne20' => $average20,
            );
        }
        return $attestations;
    }

    private function resolveEbolowaTutelle($idClasse)
    {
        if (!$idClasse) return null;
        $tutelles = TutelleAcademique::whereHas('specialites', function ($query) use ($idClasse) {
            $query->where('classe.id', '=', $idClasse);
        })->get();
        foreach ($tutelles as $tutelle) {
            if ($this->matchesEbolowaTutelle($tutelle)) return $tutelle;
        }
        if (count($tutelles) > 0) return $tutelles->first();
        return TutelleAcademique::where(function ($query) {
            $query->where('nom', 'LIKE', '%EBOLOWA%')
                ->orWhere('nom', 'LIKE', '%ISABEE%')
                ->orWhere('nom', 'LIKE', '%ESTIC%')
                ->orWhere('tutelle_anglophone', 'LIKE', '%EBOLOWA%')
                ->orWhere('tutelle_anglophone', 'LIKE', '%ISABEE%')
                ->orWhere('tutelle_anglophone', 'LIKE', '%ESTIC%')
                ->orWhere('ville', 'LIKE', '%EBOLOWA%')
                ->orWhere('localisation', 'LIKE', '%EBOLOWA%');
        })->first();
    }

    private function matchesEbolowaTutelle($tutelle)
    {
        $identity = strtoupper((isset($tutelle->nom) ? $tutelle->nom : '').' '.(isset($tutelle->tutelle_anglophone) ? $tutelle->tutelle_anglophone : '').' '.(isset($tutelle->ville) ? $tutelle->ville : '').' '.(isset($tutelle->localisation) ? $tutelle->localisation : ''));
        return strpos($identity, 'EBOLOWA') !== false || strpos($identity, 'ISABEE') !== false || strpos($identity, 'ESTIC') !== false;
    }
}
