@extends('skeleton')
@section('sub-content')
<div class="container-fluid">
    <h3>Services de contr&ocirc;le des acc&egrave;s - {{ session('campus_nom') }}</h3>
    <a href="{{ url('/inscriptions/acces/rapport') }}">Rapport des acc&egrave;s</a>
    @if(session('access_message')) <div class="alert alert-success">{{ session('access_message') }}</div> @endif
    @if(count($errors)) <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
    <div class="panel panel-primary"><div class="panel-heading"><strong>Cr&eacute;er un service</strong></div><div class="panel-body">
        <form method="post" action="{{ url('/inscriptions/acces/services') }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <div class="form-group"><label>Nom du service</label><input class="form-control" name="nom" maxlength="255" required></div>
            <div class="form-group"><label>Description</label><textarea class="form-control" name="description"></textarea></div>
            <div class="checkbox"><label><input type="checkbox" name="requires_period" value="1"> Scolarit&eacute; : toute autorisation exige une p&eacute;riode</label></div>
            <button type="submit" class="btn btn-primary">Cr&eacute;er le service</button>
        </form>
    </div></div>
    <h4>Services du campus</h4>
    <p class="help-block">Un service ayant des d&eacute;cisions ne peut pas &ecirc;tre supprim&eacute;, afin de conserver leur historique et les refus actifs.</p>
    <div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Nom</th><th>Description</th><th>P&eacute;riode obligatoire</th><th>Actions</th></tr></thead><tbody>
    @forelse($services as $service)
        <tr><td>{{ $service->nom }}</td><td>{{ $service->description }}</td><td>{{ $service->requires_period ? 'Oui' : 'Non' }}</td><td>
            <button class="btn btn-primary btn-sm" type="button" data-toggle="modal" data-target="#edit-service-{{ $service->id }}">Modifier</button>
            <form method="post" action="{{ url('/inscriptions/acces/services/'.$service->id.'/supprimer') }}" style="display:inline" onsubmit="return confirm('Supprimer ce service ?');">
                <input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
            </form>
        </td></tr>
    @empty<tr><td colspan="4">Aucun service.</td></tr>@endforelse
    </tbody></table></div>
    @foreach($services as $service)
        <div class="modal fade" id="edit-service-{{ $service->id }}" tabindex="-1" role="dialog" aria-labelledby="service-title-{{ $service->id }}">
            <div class="modal-dialog" role="document"><div class="modal-content">
                <form method="post" action="{{ url('/inscriptions/acces/services/'.$service->id.'/modifier') }}">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Fermer">&times;</button><h4 id="service-title-{{ $service->id }}">Modifier le service</h4></div>
                    <div class="modal-body">
                        <div class="form-group"><label>Nom du service</label><input class="form-control" name="nom" value="{{ $service->nom }}" maxlength="255" required></div>
                        <div class="form-group"><label>Description</label><textarea class="form-control" name="description">{{ $service->description }}</textarea></div>
                        <div class="checkbox"><label><input type="checkbox" name="requires_period" value="1" {{ $service->requires_period ? 'checked' : '' }}> Scolarit&eacute; : p&eacute;riode obligatoire</label></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
                </form>
            </div></div>
        </div>
    @endforeach
</div>
@endsection
@section('breadcrumb')<li><a href="{{ url('/inscriptions') }}">Inscriptions</a></li><li class="active">Services de contr&ocirc;le des acc&egrave;s</li>@endsection

