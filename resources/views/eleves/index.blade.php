@extends('index')

@section('content')
    <div class="page-header"><h3>Discipline et suivi</h3></div>
    <div class="row text-center pad-top">
        @if(Auth::user()->canDoAction(\gesecole\Action::ACTION_STUDENT_DISCIPLINE))
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ URL::to('/eleves/discipline/') }}"><i class="fa fa-bell-o fa-5x"></i><h4>{{ trans('eleve.titre_discipline') }}</h4></a>
        </div></div>
        @endif
        @if(Auth::user()->canDoAction(array(\gesecole\Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE, \gesecole\Action::ACTION_STUDENT_DISCIPLINE_ETD_UPDATE, \gesecole\Action::ACTION_STUDENT_DISCIPLINE_ETD_REPORT)))
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ URL::to('/eleves/disciplineetd') }}"><i class="fa fa-pencil-square-o fa-5x"></i><h4>Appel et etats disciplinaires</h4></a>
        </div></div>
        @endif
    </div>

    <div class="page-header"><h3>Saisie et gestion des notes</h3></div>
    <div class="row text-center pad-top">
        @if(Auth::user()->canDoAction(\gesecole\Action::ACTION_STUDENT_NOTES_ACCESS))
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ URL::to('/eleves/notes/') }}"><i class="fa fa-list-alt fa-5x"></i><h4>Notes et PV par session</h4></a>
        </div></div>
        @endif
        @if(Auth::user()->canDoAction(\gesecole\Action::ACTION_STUDENT_NOTE_CU))
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ route('notes_import') }}"><i class="fa fa-file-excel-o fa-5x"></i><h4>Importer les notes</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ URL::to('/eleves/soa/') }}"><i class="fa fa-pencil-square-o fa-5x"></i><h4>Notes de Soa</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ URL::to('/eleves/ndere/') }}"><i class="fa fa-pencil-square-o fa-5x"></i><h4>Notes de Ngaoundere</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/estic/') }}"><i class="fa fa-pencil-square-o fa-5x"></i><h4>Notes et PV Ebolowa</h4></a>
        </div></div>
        @endif
        @if(Auth::user()->canDoAction(\gesecole\Action::ACTION_STUDENT_DELIBERATIONS_ACCESS))
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/notes/deliberations') }}"><i class="fa fa-check-square-o fa-5x"></i><h4>Délibérations</h4></a>
        </div></div>
        @endif
        @if(Auth::user()->canDoAction(\gesecole\Action::ACTION_STUDENT_ANONYMATS_ACCESS))
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/notes/anonymats') }}"><i class="fa fa-user-secret fa-5x"></i><h4>Anonymats</h4></a>
        </div></div>
        @endif
    </div>

    <div class="page-header"><h3>Releves de notes</h3></div>
    <div class="row text-center pad-top">
        @if(Auth::user()->canDoAction(\gesecole\Action::ACTION_STUDENT_TRANSCRIPTS_ACCESS))
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ URL::to('/eleves/releves_bts/') }}"><i class="fa fa-file-text-o fa-5x"></i><h4>Releves de notes BTS par session</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/releves_soa/') }}"><i class="fa fa-barcode fa-5x"></i><h4>Releve de notes Soa</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/releves_ndere/') }}"><i class="fa fa-barcode fa-5x"></i><h4>Releve de notes Ngaoundere</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/releve_estic/') }}"><i class="fa fa-barcode fa-5x"></i><h4>Releve de notes Ebolowa</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/releves_bamenda/') }}"><i class="fa fa-barcode fa-5x"></i><h4>Bamenda transcripts</h4></a>
        </div></div>
        @endif
    </div>

    @if(Auth::user()->canDoAction(\gesecole\Action::ACTION_STUDENT_REPORT_NOTE))
    <div class="page-header"><h3>Attestations de reussite</h3></div>
    <div class="row text-center pad-top">
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/attestations_reussite_ndere/') }}"><i class="fa fa-graduation-cap fa-5x"></i><h4>Attestations de reussite Ngaoundere</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/attestations_reussite_soa/') }}"><i class="fa fa-graduation-cap fa-5x"></i><h4>Attestations de reussite SOA</h4></a>
        </div></div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6"><div class="div-square">
            <a href="{{ url('/eleves/attestations_reussite_ebolowa/') }}"><i class="fa fa-graduation-cap fa-5x"></i><h4>Attestations de reussite Ebolowa</h4></a>
        </div></div>
    </div>
    @endif
@endsection

@section('breadcrumb')
    <li class="active"><strong>@lang('menu.gestion_notes')</strong></li>
@endsection
