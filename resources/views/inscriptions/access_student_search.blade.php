@extends('skeleton')
@section('sub-content')
<div class="panel panel-primary">
    <div class="panel-heading"><strong>Rechercher le statut d'un &eacute;tudiant</strong></div>
    <div class="panel-body">
        <p>Recherche parmi les inscriptions de l'ann&eacute;e et du campus s&eacute;lectionn&eacute;s.</p>
        <p><a class="btn btn-default" href="{{ url('/inscriptions/acces/rapport') }}">Consulter le rapport des acc&egrave;s</a></p>
        <form method="get" action="{{ url('/inscriptions/acces/recherche') }}" class="form-inline">
            <label for="access-search">Nom, pr&eacute;nom, matricule ou identifiant</label>
            <input type="search" id="access-search" name="search" value="{{ $search }}" class="form-control" maxlength="255" required>
            <button class="btn btn-primary" type="submit"><span class="fa fa-search"></span> Rechercher</button>
        </form>
    </div>
</div>
@if($students !== null)
    <div class="table-responsive"><table class="table table-bordered table-striped">
        <thead><tr><th>Matricule</th><th>Nom</th><th>Pr&eacute;nom</th><th>Statut</th></tr></thead><tbody>
        @forelse($students as $student)
            <tr><td>{{ $student->matricule }}</td><td>{{ $student->nom }}</td><td>{{ $student->prenom }}</td><td><a class="btn btn-info btn-sm" href="{{ url('/inscriptions/eleve/status').'?id='.$student->id }}">Voir le statut</a></td></tr>
        @empty<tr><td colspan="4">Aucun &eacute;tudiant trouv&eacute; pour cette recherche.</td></tr>@endforelse
        </tbody>
    </table></div>
    {!! $students->appends(array('search' => $search))->render() !!}
@endif
@endsection
@section('breadcrumb')<li><a href="{{ url('/inscriptions') }}">Inscriptions</a></li><li class="active">Recherche de statut</li>@endsection

