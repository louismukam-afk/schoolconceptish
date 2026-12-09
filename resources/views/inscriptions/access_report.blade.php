@extends('skeleton')
@section('sub-content')
<style>@media print { @page { size: landscape; margin: 10mm; } #report-print { font-size: 9pt; } #report-print table { width: 100%; table-layout: auto; } #report-print th, #report-print td { overflow-wrap: anywhere; } body * { visibility:hidden; } #report-print, #report-print * { visibility:visible; } #report-print { position:absolute; left:0; top:0; width:100%; } #report-print .no-print { display:none; } #report-print .table-responsive { overflow:visible; } #report-print tr { page-break-inside:avoid; } }</style>
<div id="report-print"><h3>Historique des decisions d'acces - {{ session('campus_nom') }}</h3><p>Du {{ $debut }} au {{ $fin }} - annee {{ session('year') }}</p>
<form method="get" class="no-print form-inline" action="{{ url('/inscriptions/acces/rapport') }}">
<label>Du <input type="date" name="debut" value="{{ $debut }}" class="form-control" required></label>
<label>Au <input type="date" name="fin" value="{{ $fin }}" class="form-control" required></label>
<select name="service" class="form-control"><option value="">Tous les services</option>@foreach($services as $item)<option value="{{ $item->id }}" {{ isset($filters['service']) && $filters['service'] == $item->id ? 'selected' : '' }}>{{ $item->nom }}</option>@endforeach</select>
<select name="global" class="form-control"><option value="">Tous les statuts globaux</option><option value="1" {{ isset($filters['global']) && $filters['global'] == 1 ? 'selected' : '' }}>Acces global autorise</option><option value="2" {{ isset($filters['global']) && $filters['global'] == 2 ? 'selected' : '' }}>Acces global refuse</option></select>
<select name="decision" class="form-control"><option value="">Toutes les decisions</option><option value="1" {{ isset($filters['decision']) && $filters['decision'] == 1 ? 'selected' : '' }}>Autorise</option><option value="2" {{ isset($filters['decision']) && $filters['decision'] == 2 ? 'selected' : '' }}>Refuse</option></select>
@foreach(array('specialite' => array('Specialite', $specialites), 'niveau' => array('Niveau', $niveaux), 'cycle' => array('Cycle', $cycles), 'filiere' => array('Filiere', $filieres)) as $key => $filter)
<select name="{{ $key }}" class="form-control"><option value="">{{ $filter[0] }} : tous</option>@foreach($filter[1] as $item)<option value="{{ $item->id }}" {{ isset($filters[$key]) && $filters[$key] == $item->id ? 'selected' : '' }}>{{ $item->nom }}</option>@endforeach</select>
@endforeach
<button class="btn btn-primary">Afficher</button><button type="button" class="btn btn-default" onclick="window.print()">Imprimer</button>
</form>
<p><strong>Filtres :</strong>
    @if(!empty($filters['service'])) @foreach($services as $item) @if($item->id == $filters['service']) Service : {{ $item->nom }} ; @endif @endforeach @else Tous les services ; @endif
    @if(!empty($filters['global'])) Statut global : {{ $filters['global'] == 1 ? 'Autorise' : 'Refuse' }} ; @else Tous les statuts globaux ; @endif
    @if(!empty($filters['decision'])) Decision du service : {{ $filters['decision'] == 1 ? 'Autorise' : 'Refuse' }} ; @endif
    @foreach(array('specialite' => array('Specialite', $specialites), 'niveau' => array('Niveau', $niveaux), 'cycle' => array('Cycle', $cycles), 'filiere' => array('Filiere', $filieres)) as $key => $filter)
        @if(!empty($filters[$key])) @foreach($filter[1] as $item) @if($item->id == $filters[$key]) {{ $filter[0] }} : {{ $item->nom }} ; @endif @endforeach @endif
    @endforeach
</p>
@if(count($errors)) <div class="alert alert-danger no-print">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
<p>Les anciennes decisions ont ete reprises le jour de la migration ; leur historique anterieur et leurs motifs ne sont pas connus.</p>
<h4>Situation au {{ $fin }}</h4>
<p>Derniere decision connue de chaque service a la date de fin. Un refus maintient le statut global refuse.</p>
<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr><th>Etudiant</th><th>Matricule</th><th>Specialite</th><th>Filiere</th><th>Cycle</th><th>Niveau</th><th>Service</th><th>Decision du service</th><th>Statut global</th><th>Motif</th><th>Livrable</th><th>Validit&eacute; / moratoire</th><th>Date</th></tr></thead><tbody>
@forelse($snapshot as $row)<tr><td><a href="{{ url('/inscriptions/eleve/status').'?id='.$row->id_eleve.'&date_statut='.$fin }}">{{ $row->eleve_nom }} {{ $row->prenom }}</a></td><td>{{ $row->matricule }}</td><td>{{ $row->specialite_nom }}</td><td>{{ $row->filiere_nom }}</td><td>{{ $row->cycle_nom }}</td><td>{{ $row->niveau_nom }}</td><td>{{ $row->service_nom }}</td><td>{{ $row->decision == 1 ? 'Autorise' : 'Refuse' }}</td><td>{{ $row->global_status == 1 ? 'Autorise' : ($row->global_status == 2 ? 'Refuse' : 'Non defini') }}</td><td>{{ $row->motif }}</td><td>{{ $row->livrable }}</td><td>@if($row->valid_from && $row->valid_until) Du {{ $row->valid_from }} au {{ $row->valid_until }} @endif @if($row->moratorium_due)<br>Moratoire : {{ number_format($row->moratorium_amount, 2, ',', ' ') }} - &eacute;ch&eacute;ance {{ $row->moratorium_due }} @endif</td><td>{{ $row->created_at }}</td></tr>@empty<tr><td colspan="13">Aucune situation pour ces criteres.</td></tr>@endforelse
</tbody></table></div>
<h4>Decisions enregistrees pendant la periode</h4>
<p>Chaque ligne est une decision prise pendant la periode ; plusieurs decisions peuvent concerner le meme etudiant.</p>
<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr><th>Date</th><th>Etudiant</th><th>Matricule</th><th>Specialite</th><th>Filiere</th><th>Cycle</th><th>Niveau</th><th>Service</th><th>Decision du service</th><th>Statut global au {{ $fin }}</th><th>Motif</th><th>Livrable attendu ou recu</th><th>Validit&eacute; / moratoire</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->created_at }}</td><td>{{ $row->eleve_nom }} {{ $row->prenom }}</td><td>{{ $row->matricule }}</td><td>{{ $row->specialite_nom }}</td><td>{{ $row->filiere_nom }}</td><td>{{ $row->cycle_nom }}</td><td>{{ $row->niveau_nom }}</td><td>{{ $row->service_nom }}</td><td>{{ $row->decision == 1 ? 'Autorise' : 'Refuse' }}</td><td>{{ $row->global_status == 1 ? 'Autorise' : ($row->global_status == 2 ? 'Refuse' : 'Non defini') }}</td><td>{{ $row->motif }}</td><td>{{ $row->livrable }}</td><td>@if($row->valid_from && $row->valid_until) Du {{ $row->valid_from }} au {{ $row->valid_until }} @endif @if($row->moratorium_due)<br>Moratoire : {{ number_format($row->moratorium_amount, 2, ',', ' ') }} - &eacute;ch&eacute;ance {{ $row->moratorium_due }} @endif</td></tr>@empty<tr><td colspan="13">Aucune decision pour ces criteres.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
@section('breadcrumb')<li class="active">Rapport des acces</li>@endsection

