@extends('index')

@section('content')
<style>
    @media print {
        .matricules-no-print, .navbar, .navbar-side, .sidebar, #main-menu, .footer, .breadcrumb, .alert, #student-matricules-form > button { display: none !important; }
        .matricules-print-header { display: block !important; }
        .matricules-print-area { width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .matricules-print-area input, .matricules-print-area select { border: 0 !important; box-shadow: none !important; background: transparent !important; appearance: none; padding: 0 !important; }
        .matricules-print-area input[type=checkbox] { display: none !important; }
        .matricules-print-area th:first-child, .matricules-print-area td:first-child { display: none !important; }
        .matricules-print-area .table { font-size: 10pt; }
        .matricules-print-value { display: inline !important; white-space: normal !important; overflow-wrap: anywhere; }
        .matricules-screen-value { display: none !important; }
    }
    .matricules-print-header { display: none; }
    .matricules-print-value { display: none; }
</style>
<div class="container-fluid">
        <div class="page-header matricules-no-print">
        <h2>Modification des matricules et dossiers etudiants</h2>
        <p>Filtrez par cycle, niveau, filiere et specialite. Cochez les dossiers a modifier avant de les enregistrer.</p>
        <div class="btn-group matricules-no-print" role="group" aria-label="Navigation">
            <a class="btn btn-default" href="javascript:history.back()"><i class="fa fa-arrow-left"></i> Retour a la page precedente</a>
            <a class="btn btn-primary" href="{{ url('/inscriptions/') }}"><i class="fa fa-home"></i> Gestion des inscriptions</a>
            <button type="button" class="btn btn-success" onclick="window.print()"><i class="fa fa-print"></i> Imprimer</button>
        </div>
    </div>

    <div class="matricules-print-header">
        @include('perso.header_bts')
        @if($campus && $campus->logo)
            <div style="text-align:center; margin:8px 0">
                <img src="{{ asset($campus->logo) }}" alt="Logo du campus {{ $campus->nom }}" style="max-height:90px; max-width:180px">
            </div>
        @endif
        <div style="text-align:center; margin:12px 0 18px">
            <strong>Liste des etudiants - {{ session('year') }}</strong>
        </div>
    </div>

    @if(session('matricules_message'))
        <div class="alert alert-success">{{ session('matricules_message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="GET" action="{{ url('/inscriptions/matricules') }}" class="form-inline matricules-no-print" style="margin-bottom:20px">
        <div class="form-group" style="margin:5px">
            <label for="filter-cycle">Cycle</label>
            <select name="cycle" id="filter-cycle" class="form-control" required>
                <option value="">Choisir un cycle</option>
                @foreach($cycles as $item)<option value="{{ $item->id }}" {{ $cycle == $item->id ? 'selected' : '' }}>{{ $item->nom }}</option>@endforeach
            </select>
        </div>
        <div class="form-group" style="margin:5px">
            <label for="filter-niveau">Niveau</label>
            <select name="niveau" id="filter-niveau" class="form-control" {{ $cycle ? '' : 'disabled' }}>
                <option value="">Tous les niveaux</option>
                @foreach($niveaux as $item)<option value="{{ $item->id }}" data-cycle="{{ $item->id_cycle }}" {{ $niveau == $item->id ? 'selected' : '' }}>{{ $item->nom }}</option>@endforeach
            </select>
        </div>
        <div class="form-group" style="margin:5px">
            <label for="filter-filiere">Filiere</label>
            <select name="filiere" id="filter-filiere" class="form-control" {{ $cycle ? '' : 'disabled' }}>
                <option value="">Toutes les filieres</option>
                @foreach($filieres as $item)<option value="{{ $item->id }}" {{ $filiere == $item->id ? 'selected' : '' }}>{{ $item->nom }}</option>@endforeach
            </select>
        </div>
        <div class="form-group" style="margin:5px">
            <label for="filter-specialite">Specialite</label>
            <select name="specialite" id="filter-specialite" class="form-control" {{ $filiere ? '' : 'disabled' }}>
                <option value="">Toutes les specialites</option>
                @foreach($specialites as $item)<option value="{{ $item->id }}" data-filiere="{{ $item->id_niveau }}" {{ $specialite == $item->id ? 'selected' : '' }}>{{ $item->nom }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary" style="margin:5px"><i class="fa fa-filter"></i> Filtrer</button>
    </form>

    @if($cycle)
        @if(count($students))
        <form method="POST" action="{{ url('/inscriptions/matricules') }}" id="student-matricules-form" class="matricules-print-area">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="cycle" value="{{ $cycle }}">
            <input type="hidden" name="niveau" value="{{ $niveau }}">
            <input type="hidden" name="filiere" value="{{ $filiere }}">
            <input type="hidden" name="specialite" value="{{ $specialite }}">
            <div class="alert alert-info">{{ count($students) }} dossier(s) trouve(s). Seules les lignes cochees seront modifiees.</div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead><tr>
                        <th><input type="checkbox" id="check-all" title="Tout selectionner"></th>
                        <th>Matricule</th><th>Nom</th><th>Prenom</th><th>Niveau</th><th>Filiere</th><th>Specialite</th>
                    </tr></thead>
                    <tbody>
                    @foreach($students as $student)
                        <tr>
                            <td><input type="checkbox" class="student-check" name="selection[]" value="{{ $student->inscription_id }}"></td>
                            <td>
                                <input class="form-control matricules-screen-value" type="text" name="matricule[{{ $student->inscription_id }}]" value="{{ $student->matricule }}" maxlength="100">
                                <span class="matricules-print-value">{{ $student->matricule }}</span>
                            </td>
                            <td>
                                <input class="form-control matricules-screen-value" type="text" name="nom[{{ $student->inscription_id }}]" value="{{ $student->nom }}" maxlength="255">
                                <span class="matricules-print-value">{{ $student->nom }}</span>
                            </td>
                            <td>
                                <input class="form-control matricules-screen-value" type="text" name="prenom[{{ $student->inscription_id }}]" value="{{ $student->prenom }}" maxlength="255">
                                <span class="matricules-print-value">{{ $student->prenom }}</span>
                            </td>
                            <td>{{ $student->niveau_nom }}</td>
                            <td>{{ $student->filiere_nom }}</td>
                            <td>
                                <select class="form-control specialty-select" name="nouvelle_specialite[{{ $student->inscription_id }}]" data-current="{{ $student->id_classe }}" data-filiere="{{ $student->id_filiere }}">
                                    <option value="">Garder la specialite actuelle</option>
                                    @foreach($specialites as $item)
                                        @if($item->id_niveau == $student->id_filiere)
                                            <option value="{{ $item->id }}" data-filiere="{{ $item->id_niveau }}" {{ $item->id == $student->id_classe ? 'selected' : '' }}>{{ $item->nom }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Enregistrer les lignes cochees</button>
        </form>
        @else
            <div class="alert alert-warning">Aucun etudiant trouve pour ces filtres.</div>
        @endif
    @else
        <div class="alert alert-info">Choisissez un cycle puis appliquez le filtre pour afficher les etudiants.</div>
    @endif
</div>

<script>
(function () {
    var cycle = document.getElementById('filter-cycle');
    var niveau = document.getElementById('filter-niveau');
    var filiere = document.getElementById('filter-filiere');
    var specialite = document.getElementById('filter-specialite');

    function filterOptions(select, attribute, value) {
        Array.prototype.forEach.call(select.options, function (option) {
            if (!option.value) { option.hidden = false; return; }
            option.hidden = value !== '' && option.getAttribute(attribute) !== value;
            if (option.hidden && option.selected) { select.value = ''; }
        });
    }
    function applyFilters(resetDependents) {
        var cycleValue = cycle.value;
        niveau.disabled = !cycleValue; filiere.disabled = !cycleValue; specialite.disabled = !cycleValue;
        filterOptions(niveau, 'data-cycle', cycleValue);
        if (resetDependents) { niveau.value = ''; filiere.value = ''; specialite.value = ''; }
    }
    cycle.addEventListener('change', function () { applyFilters(true); });
    function applySpecialiteFilter(reset) {
        var filiereValue = filiere.value;
        specialite.disabled = !filiereValue;
        filterOptions(specialite, 'data-filiere', filiereValue);
        if (reset) { specialite.value = ''; }
    }
    filiere.addEventListener('change', function () { applySpecialiteFilter(true); });
    cycle.addEventListener('change', function () { applySpecialiteFilter(true); });
    niveau.addEventListener('change', function () { if (filiere.value) { applySpecialiteFilter(true); } });
    applyFilters(false);
    applySpecialiteFilter(false);

    var checkAll = document.getElementById('check-all');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            Array.prototype.forEach.call(document.querySelectorAll('.student-check'), function (checkbox) { checkbox.checked = checkAll.checked; });
        });
    }
    var form = document.getElementById('student-matricules-form');
    if (form) {
        form.addEventListener('submit', function (event) {
            if (!document.querySelector('.student-check:checked')) { event.preventDefault(); alert('Cochez au moins un etudiant a modifier.'); }
        });
    }
}());
</script>
@endsection
