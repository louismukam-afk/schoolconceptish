@extends('skeleton')
@section('breadcrumb')
<li><a href="{{ url('/eleves') }}">Gestion des notes</a></li>
<li><a href="{{ url('/eleves/documents-tutelles') }}">Notes et documents par tutelle</a></li>
<li class="active"><strong>Matricules par tutelle</strong></li>
@endsection
@section('sub-content')
<h3>Matricules par tutelle</h3>
<p><a href="{{ url('/eleves/documents-tutelles') }}">Documents et notes par tutelle</a> · {{ $campus ? $campus->nom : '' }}</p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ implode(' · ', $errors->all()) }}</div>@endif

<form method="get" action="{{ url('/eleves/notes/matricules-tutelles') }}" id="matricule-filter">
    <div class="row">
        <div class="col-md-4 form-group"><label for="annee_academique">Année académique</label><input class="form-control" id="annee_academique" name="annee_academique" value="{{ $selection['annee_academique'] }}" pattern="[0-9]{4}-[0-9]{4}" placeholder="2026-2027" required></div>
        <div class="col-md-4 form-group"><label for="id_tutelle">Tutelle</label><select class="form-control" id="id_tutelle" name="id_tutelle" required><option value="">Choisir</option>@foreach($tutelles as $t)<option value="{{ $t->id }}" {{ isset($selection['id_tutelle']) && $selection['id_tutelle']==$t->id?'selected':'' }}>{{ $t->nom }}</option>@endforeach</select></div>
        <div class="col-md-4 form-group"><label for="id_niveau">Filière</label><select class="form-control" id="id_niveau" name="id_niveau" required><option value="">Choisir</option>@foreach($filieres as $f)<option value="{{ $f->id }}" {{ isset($selection['id_niveau']) && $selection['id_niveau']==$f->id?'selected':'' }}>{{ $f->nom }}</option>@endforeach</select></div>
    </div>
    <div class="row">
        <div class="col-md-4 form-group"><label for="id_classe">Spécialité</label><select class="form-control" id="id_classe" name="id_classe" required><option value="">Choisir</option>@foreach($classes as $c)<option value="{{ $c->id }}" data-filiere="{{ $c->id_niveau }}" data-tutelles="{{ isset($affectations[$c->id])?implode(',',$affectations[$c->id]):'' }}" {{ isset($selection['id_classe']) && $selection['id_classe']==$c->id?'selected':'' }}>{{ $c->nom }} · {{ $c->code }}</option>@endforeach</select></div>
        <div class="col-md-3 form-group"><label for="id_cycle">Cycle</label><select class="form-control" id="id_cycle" name="id_cycle" required><option value="">Choisir</option>@foreach($cycles as $c)<option value="{{ $c->id }}" {{ isset($selection['id_cycle']) && $selection['id_cycle']==$c->id?'selected':'' }}>{{ $c->nom }}</option>@endforeach</select></div>
        <div class="col-md-3 form-group"><label for="id_nniveau">Niveau</label><select class="form-control" id="id_nniveau" name="id_nniveau" required><option value="">Choisir</option>@foreach($niveaux as $n)<option value="{{ $n->id }}" data-cycle="{{ $n->id_cycle }}" {{ isset($selection['id_nniveau']) && $selection['id_nniveau']==$n->id?'selected':'' }}>{{ $n->nom }}</option>@endforeach</select></div>
        <div class="col-md-2 form-group"><label>&nbsp;</label><button class="btn btn-primary form-control" type="submit">Afficher</button></div>
    </div>
</form>

@if($context)
<hr>
<form method="post" action="{{ url('/eleves/notes/matricules-tutelles/generer') }}">
    <input type="hidden" name="_token" value="{{ csrf_token() }}">
    @foreach(array('annee_academique','id_tutelle','id_niveau','id_classe','id_cycle','id_nniveau') as $key)<input type="hidden" name="{{ $key }}" value="{{ $selection[$key] }}">@endforeach
    <div class="row">
        <div class="col-md-3 form-group"><label for="initiale_tutelle">Initiales de la tutelle</label><input class="form-control" id="initiale_tutelle" name="initiale_tutelle" value="{{ old('initiale_tutelle') }}" maxlength="12" pattern="[A-Za-z0-9]{1,12}"></div>
        <div class="col-md-3 form-group"><label for="initiale_specialite">Initiales de la spécialité</label><input class="form-control" id="initiale_specialite" name="initiale_specialite" value="{{ old('initiale_specialite') }}" maxlength="12" pattern="[A-Za-z0-9]{1,12}"></div>
        <div class="col-md-3 form-group"><label for="initiale_campus">Initiales du campus</label><input class="form-control" id="initiale_campus" name="initiale_campus" value="{{ old('initiale_campus') }}" maxlength="12" pattern="[A-Za-z0-9]{1,12}"></div>
        <div class="col-md-3 form-group"><label>&nbsp;</label><button class="btn btn-success form-control" type="submit">Générer les matricules</button></div>
    </div>
</form>

<table class="table table-striped table-condensed">
    <thead><tr><th>Étudiant</th><th>Matricule d'inscription</th><th>Matricule de tutelle</th><th>Modification</th></tr></thead>
    <tbody>
    @forelse($students as $student)
        <tr><td>{{ $student->nom }} {{ $student->prenom }}</td><td>{{ $student->matricule_inscription }}</td><td>{{ $student->matricule_tutelle ?: '—' }}</td><td>
            @if($student->matricule_id)
            <form method="post" action="{{ url('/eleves/notes/matricules-tutelles/'.$student->id) }}" class="form-inline">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                @foreach(array('annee_academique','id_tutelle','id_niveau','id_classe','id_cycle','id_nniveau') as $key)<input type="hidden" name="{{ $key }}" value="{{ $selection[$key] }}">@endforeach
                <label class="sr-only" for="matricule-{{ $student->id }}">Matricule de tutelle de {{ $student->nom }} {{ $student->prenom }}</label>
                <input class="form-control input-sm" id="matricule-{{ $student->id }}" name="matricule" value="{{ $student->matricule_tutelle }}" maxlength="100" required>
                <button class="btn btn-default btn-sm" type="submit">Enregistrer</button>
            </form>
            @endif
        </td></tr>
    @empty
        <tr><td colspan="4">Aucun étudiant inscrit dans cette sélection.</td></tr>
    @endforelse
    </tbody>
</table>
@endif
<script>
(function(){
    var tutelle=document.getElementById('id_tutelle'),filiere=document.getElementById('id_niveau'),specialite=document.getElementById('id_classe'),cycle=document.getElementById('id_cycle'),niveau=document.getElementById('id_nniveau');
    function filter(){
        [].forEach.call(specialite.options,function(option){if(!option.value)return;option.hidden=option.dataset.filiere!==filiere.value || option.dataset.tutelles.split(',').indexOf(tutelle.value)<0;option.disabled=option.hidden;});
        if(specialite.selectedIndex>=0 && specialite.options[specialite.selectedIndex].disabled)specialite.value='';
        [].forEach.call(niveau.options,function(option){if(!option.value)return;option.hidden=option.dataset.cycle!==cycle.value;option.disabled=option.hidden;});
        if(niveau.selectedIndex>=0 && niveau.options[niveau.selectedIndex].disabled)niveau.value='';
    }
    [tutelle,filiere,cycle].forEach(function(field){field.addEventListener('change',filter);});filter();
})();
</script>
@endsection
