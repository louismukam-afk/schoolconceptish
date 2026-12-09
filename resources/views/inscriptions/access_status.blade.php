<div class="panel panel-primary" id="access-print">
    <div class="panel-heading"><strong>Statut des acces par service au {{ $date_statut }}</strong></div>
    <div class="panel-body">
        <div class="access-print-identity"><strong>{{ $eleve->nom }} {{ $eleve->prenom }}</strong> - {{ $eleve->matricule }} - {{ session('campus_nom') }}</div>
        <form method="get" class="form-inline no-access-print" action="{{ url('/inscriptions/eleve/status') }}">
            <input type="hidden" name="id" value="{{ $eleve->id }}">
            @if(isset($inscription)) <input type="hidden" name="id_inscription" value="{{ $inscription->id }}"> @endif
            <label>Date du statut <input class="form-control" type="date" name="date_statut" value="{{ $date_statut }}" required></label>
            <button class="btn btn-default">Afficher</button>
            <button type="button" class="btn btn-default" onclick="printAccess()"><span class="glyphicon glyphicon-print"></span> Imprimer</button>
            @if(\Auth::user()->canDoAction(\gesecole\Action::ACTION_REGISTRATION_STUDENT_ACCESS_REPORT))
                <a href="{{ url('/inscriptions/acces/rapport') }}" class="btn btn-default">Rapport des acces</a>
            @endif
            @if(\Auth::user()->canDoAction(\gesecole\Action::ACTION_ADMIN_STUDENT_ACCESS_SERVICES_CU))
                <a href="{{ url('/inscriptions/acces/services') }}" class="btn btn-default">Gerer les services</a>
            @endif
        </form>
        @if(session('access_message')) <div class="alert alert-info no-access-print">{{ session('access_message') }}</div> @endif
        @if(count($errors)) <div class="alert alert-danger no-access-print">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
        <h4>Statut global : {{ $access_decision == 1 ? 'Autorise' : ($access_decision == 2 ? 'Refuse' : 'Non defini') }}</h4>
        <h4>Derniere decision de chaque service</h4>
        <div class="table-responsive"><table class="table table-bordered table-condensed">
            <thead><tr><th>Service</th><th>Decision</th><th>Motif</th><th>Livrable attendu ou recu</th><th>Validit&eacute; / moratoire</th><th>Date</th></tr></thead><tbody>
            @forelse($access_rows as $row)
                <tr><td>{{ $row->service_nom }}</td><td>{{ $row->decision == 1 ? 'Autorise' : 'Refuse' }}</td><td>{{ $row->motif }}</td><td>{{ $row->livrable }}</td><td>@if($row->valid_from && $row->valid_until) Du {{ $row->valid_from }} au {{ $row->valid_until }} @endif @if($row->moratorium_due)<br>Moratoire : {{ number_format($row->moratorium_amount, 2, ',', ' ') }} - &eacute;ch&eacute;ance {{ $row->moratorium_due }} @endif</td><td>{{ $row->created_at }}</td></tr>
            @empty <tr><td colspan="6">Aucune decision a cette date.</td></tr> @endforelse
            </tbody></table></div>
        <p class="help-block">Les anciennes decisions ont ete reprises le jour de la migration ; leur historique anterieur et leurs motifs ne sont pas connus.</p>
        <h4>Historique jusqu'a cette date</h4>
        <div class="table-responsive"><table class="table table-bordered table-condensed">
            <thead><tr><th>Date</th><th>Service</th><th>Decision</th><th>Motif</th><th>Livrable attendu ou recu</th><th>Validit&eacute; / moratoire</th></tr></thead><tbody>
            @forelse($access_history as $row)
                <tr><td>{{ $row->created_at }}</td><td>{{ $row->service_nom }}</td><td>{{ $row->decision == 1 ? 'Autorise' : 'Refuse' }}</td><td>{{ $row->motif }}</td><td>{{ $row->livrable }}</td><td>@if($row->valid_from && $row->valid_until) Du {{ $row->valid_from }} au {{ $row->valid_until }} @endif @if($row->moratorium_due)<br>Moratoire : {{ number_format($row->moratorium_amount, 2, ',', ' ') }} - &eacute;ch&eacute;ance {{ $row->moratorium_due }} @endif</td></tr>
            @empty <tr><td colspan="6">Aucun historique.</td></tr> @endforelse
            </tbody></table></div>
        @if(\Auth::user()->canDoAction(\gesecole\Action::ACTION_ADMIN_STUDENT_ACCESS_DECISION_CU))
        <button type="button" class="btn btn-primary no-access-print" id="open-access-decision" onmousedown="prepareAccessDecision()">Modifier le statut</button>
        <div class="modal fade no-access-print" id="access-decision-modal" tabindex="-1" role="dialog" aria-labelledby="access-decision-title">
            <div class="modal-dialog" role="document"><div class="modal-content">
                <form method="post" action="{{ url('/inscriptions/acces/decision') }}" id="access-decision-form">
                    <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Fermer">&times;</button><h4 class="modal-title" id="access-decision-title">Modifier le statut de {{ $eleve->nom }} {{ $eleve->prenom }}</h4></div>
                    <div class="modal-body">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="id_eleve" value="{{ $eleve->id }}">
                        @if(isset($inscription)) <input type="hidden" name="id_inscription" value="{{ $inscription->id }}"> @endif
                        @if(count($errors)) <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
                        <p>Choisissez les services concern&eacute;s. Une autorisation ne l&egrave;ve que les refus des services coch&eacute;s.</p>
                        @forelse($access_services as $service)
                            <div class="checkbox"><label><input class="access-service-choice" type="checkbox" name="services[]" value="{{ $service->id }}" data-period="{{ $service->requires_period ? '1' : '0' }}" {{ in_array($service->id, (array) old('services', array())) ? 'checked' : '' }}> {{ $service->nom }} @if($service->requires_period) (scolarit&eacute; : p&eacute;riode obligatoire) @endif</label></div>
                        @empty <p>Cr&eacute;ez d'abord un service dans ce campus.</p> @endforelse
                        <div class="form-group"><label for="access-decision">D&eacute;cision</label><select id="access-decision" name="decision" class="form-control"><option value="2" {{ old('decision') == '2' ? 'selected' : '' }}>Refuser</option><option value="1" {{ old('decision') == '1' ? 'selected' : '' }}>Autoriser</option></select></div>
                        <div class="form-group"><label for="access-motif">Motif</label><textarea id="access-motif" name="motif" class="form-control" required>{{ old('motif') }}</textarea></div>
                        <div class="form-group"><label for="access-livrable">Livrable attendu (refus) ou re&ccedil;u (autorisation)</label><textarea id="access-livrable" name="livrable" class="form-control" required>{{ old('livrable') }}</textarea></div>
                        <div id="access-period-fields" style="display:none">
                            <p>La p&eacute;riode s'applique uniquement aux services de scolarit&eacute; s&eacute;lectionn&eacute;s. L'acc&egrave;s est refus&eacute; hors de cette p&eacute;riode.</p>
                            <div class="form-group"><label for="access-valid-from">Date de d&eacute;but</label><input id="access-valid-from" name="valid_from" type="date" class="form-control" value="{{ old('valid_from', date('Y-m-d')) }}"></div>
                            <div class="form-group"><label for="access-valid-until">Date de fin de l'autorisation</label><input id="access-valid-until" name="valid_until" type="date" class="form-control" value="{{ old('valid_until') }}"></div>
                            <div class="checkbox"><label><input type="checkbox" id="access-moratorium" name="moratorium" value="1" {{ old('moratorium') ? 'checked' : '' }}> Autorisation avec moratoire</label></div>
                            <div id="access-moratorium-fields" style="display:none">
                                <div class="form-group"><label for="access-moratorium-amount">Montant du moratoire</label><input id="access-moratorium-amount" name="moratorium_amount" type="number" min="0.01" step="0.01" class="form-control" value="{{ old('moratorium_amount') }}"></div>
                                <div class="form-group"><label for="access-moratorium-due">&Eacute;ch&eacute;ance du moratoire</label><input id="access-moratorium-due" name="moratorium_due" type="date" class="form-control" value="{{ old('moratorium_due') }}"></div>
                                <p class="help-block">L'&eacute;ch&eacute;ance doit &ecirc;tre comprise dans la p&eacute;riode. Apr&egrave;s cette date, l'acc&egrave;s est refus&eacute; jusqu'&agrave; une nouvelle d&eacute;cision.</p>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button><button class="btn btn-primary" type="submit">Enregistrer</button></div>
                </form>
            </div></div>
        </div>
        @endif
    </div>
</div>

