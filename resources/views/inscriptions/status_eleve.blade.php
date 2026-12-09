@extends('skeleton')
@section('sub-content')
    <style>
        .big-title{
            display: none;
        }
    </style>
    <input style="opacity: 0" type="text" id="qrcode-input" name="qrcode" autofocus>
    <div id="scan-error-message" class="hidden text-center" >
        <h3 style="color: red; max-width: 600px; margin-left: auto; margin-right: auto" class="">@lang('admin.bad_code')</h3>
    </div>
    <div id="status-container">
        @if(isset($eleve))

            @if($access_decision == \gesecole\Vars::DECISION_ALLOW)
                <div class="alert alert-success"  style="display: flex;justify-content: center;align-items: center">
                    <span class="fa fa-check-circle" style="color: green; font-size: 9em"></span>
                    <h4  style="color: green; font-size: 3em; max-width: 300px; margin-left: 10px"> @lang('admin.allow_access')</h4>
                </div>
            @elseif($access_decision == \gesecole\Vars::DECISION_DENY)
                <div class="alert alert-danger"  style="display: flex;justify-content: center;align-items: center">
                    <span class="fa fa-ban" style="color: red; font-size: 9em"></span>
                    <h4  style="color: red; font-size: 3em; max-width: 300px; margin-left: 10px"> @lang('admin.deny_access')</h4>

                </div>

            @else
                <div class="alert alert-warning"  style="display: flex;justify-content: center;align-items: center">
                    <span class="fa fa-question-circle" style="color: gray; font-size: 9em"></span>
                    <h4  style="color: gray; font-size: 3em; max-width: 300px; margin-left: 10px"> @lang('admin.no_access_status')</h4>
                </div>
            @endif

            @include('inscriptions.access_status')

            @if(\Auth::user()->canDoAction(\gesecole\Action::ACTION_REGISTRATION_STUDENT_ACCESS_READ))
                <p class="no-access-print"><a class="btn btn-info" href="{{ url('/inscriptions/acces/recherche') }}">Rechercher un autre &eacute;tudiant</a></p>
            @endif


        @endif

        <div class="row">
            <div class="col-md-6">
                @if(isset($eleve))
                    <div class="alert alert-info">
                        <a href="{{url('/inscriptions/enregistrement/edit',$eleve->id)}}"><h3 class="text-uppercase"><span class="glyphicon glyphicon-user"></span> <strong>{{$eleve->nom . ' ' . $eleve->prenom}}</strong></h3></a>
                    </div>
                    <hr>
                @endif

                @if(isset($inscription))
                    <h4><strong>@lang('admin.filiere'): </strong> {{App::getLocale() == 'en' ? $inscription->classe->niveau->nom_anglais : $inscription->classe->niveau->nom}}</h4>
                    <h4><strong>@lang('admin.classe'):</strong> {{App::getLocale() == 'en' ? $inscription->classe->nom_anglais : $inscription->classe->nom}}</h4>
                    <h4><strong>@lang('admin.nniveau'):</strong> {{$inscription->nniveau->nom}}</h4>
                @else
                    <h3 style="color: red">@lang('inscription.pas_inscrit')</h3>
                @endif

            </div>

            <div class="col-md-6">
                @if(isset($inscription) && isset($scolarite) )
                    <div class="panel panel-primary">
                        <div class="panel-heading">
                            <div class="panel-title">  <h4><strong>@lang('admin.schoolfees')</strong></h4>
                            </div>

                        </div>
                        <div class="panel-body">
                            <table class="table table-bordered table-stripped">
                                <thead>
                                <th></th>
                                <th>@lang('admin.montant')</th>
                                <th>@lang('admin.status')</th>
                                </thead>
                                <tbody>
                                @if($scolarite->tranche1 > 0)
                                    <tr>
                                        <td><strong>@lang('admin.tranche1')</strong></td>
                                        <td>{{$scolarite->tranche1 . ' ' . trans('inscription.devise')}}</td>
                                        <td class="text-center">
                                            @if($solde - $scolarite->tranche1 >= 0)
                                                <span style="color: green; font-size: 22px" class="fa fa-check-circle"></span>
                                            @elseif($scolarite->tranche1 - $solde >= $scolarite->tranche1)
                                                <span style="color: red; font-size: 22px" class="fa fa-ban"></span>
                                            @else
                                                <span style="color: orangered">@lang('admin.reste') {{ ($scolarite->tranche1 - $solde . ' ' . trans('inscription.devise')) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if($scolarite->tranche2 > 0)
                                    <tr>
                                        <td><strong>@lang('admin.tranche2')</strong></td>
                                        <td>{{$scolarite->tranche2 . ' ' . trans('inscription.devise')}}</td>
                                        <td class="text-center">
                                            @if($solde - ($scolarite->tranche1 + $scolarite->tranche2) >= 0)
                                                <span style="color: green; font-size: 22px" class="fa fa-check-circle"></span>
                                            @elseif(($scolarite->tranche1 + $scolarite->tranche2) - $solde >= $scolarite->tranche2)
                                                <span style="color: red; font-size: 22px" class="fa fa-ban"></span>
                                            @else
                                                <span style="color: orangered">@lang('admin.reste') {{ (($scolarite->tranche1 + $scolarite->tranche2) - $solde . ' ' . trans('inscription.devise')) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if($scolarite->tranche3 > 0)
                                    <tr>
                                        <td><strong>@lang('admin.tranche3')</strong></td>
                                        <td>{{$scolarite->tranche3 . ' ' . trans('inscription.devise')}}</td>
                                        <td class="text-center">
                                            @if($solde - ($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3) >= 0)
                                                <span style="color: green; font-size: 22px" class="fa fa-check-circle"></span>
                                            @elseif(($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3) - $solde >= $scolarite->tranche3)
                                                <span style="color: red; font-size: 22px" class="fa fa-ban"></span>
                                            @else
                                                <span style="color: orangered">@lang('admin.reste') {{ (($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3) - $solde . ' ' . trans('inscription.devise')) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if($scolarite->tranche4 > 0)
                                    <tr>
                                        <td><strong>@lang('admin.tranche4')</strong></td>
                                        <td>{{$scolarite->tranche4 . ' ' . trans('inscription.devise')}}</td>
                                        <td class="text-center">
                                            @if($solde - ($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3 + $scolarite->tranche4) >= 0)
                                                <span style="color: green; font-size: 22px" class="fa fa-check-circle"></span>
                                            @elseif(($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3 + $scolarite->tranche4) - $solde >= $scolarite->tranche4)
                                                <span style="color: red; font-size: 22px" class="fa fa-ban"></span>
                                            @else
                                                <span style="color: orangered">@lang('admin.reste') {{ (($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3 + $scolarite->tranche4) - $solde . ' ' . trans('inscription.devise')) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if($scolarite->tranche5 > 0)
                                    <tr>
                                        <td><strong>@lang('admin.tranche5')</strong></td>
                                        <td>{{$scolarite->tranche5 . ' ' . trans('inscription.devise')}}</td>
                                        <td class="text-center">
                                            @if($solde - ($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3 + $scolarite->tranche4 + $scolarite->tranche5) >= 0)
                                                <span style="color: green; font-size: 22px" class="fa fa-check-circle"></span>
                                            @elseif(($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3 + $scolarite->tranche4 + $scolarite->tranche5) - $solde >= $scolarite->tranche5)
                                                <span style="color: red; font-size: 22px" class="fa fa-ban"></span>
                                            @else
                                                <span style="color: orangered">@lang('admin.reste') {{ (($scolarite->tranche1 + $scolarite->tranche2 + $scolarite->tranche3 + $scolarite->tranche4+ $scolarite->tranche5) - $solde . ' ' . trans('inscription.devise')) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if(isset($montant_bourse))
                                    <tr>
                                        <td><strong style="color: green;">@lang('admin.bourse')</strong></td>
                                        <td></td>
                                        <td style="color: green;" class="text-center">{{$montant_bourse . ' ' . trans('inscription.devise')}}</td>
                                        <td class="text-center hidden">
                                            <span style="color: green; font-size: 22px" class="fa fa-check-circle"></span>
                                        </td>
                                    </tr>
                                @endif
                                </tbody>
                                <tfoot>
                                <tr>
                                    <?php $scolariteOk = ($scolarite->total - ($solde + (isset($montant_bourse) ? $montant_bourse : 0))) <= 0?>
                                    <td><strong>@lang('admin.total')</strong></td>
                                    <td>{{ $scolarite->total }} {{trans('inscription.devise')}}</td>
                                    <td class="text-center" style="color: @if($scolariteOk) green @else orangered @endif">{{ $solde + (isset($montant_bourse) ? $montant_bourse : 0) }} {{trans('inscription.devise')}}</td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                @endif

            </div>
        </div>


    </div>

    <script>
        function toggleScanStatus() {
            if (scanActivated) {
                disableScan()
            } else {
                enableScan()
            }
        }

        function prepareAccessDecision() {
            window.accessScanWasActive = typeof scanActivated !== 'undefined' && scanActivated;
            if (window.accessScanWasActive && typeof disableScan === 'function') {
                disableScan();
            }
        }

        function openAccessDecision() {
            if (typeof window.accessScanWasActive === 'undefined') {
                prepareAccessDecision();
            }
            if (typeof disableScan === 'function') { disableScan(); }
            updateAccessPeriodFields();
            $('#access-decision-modal').modal('show');
        }

        function updateAccessPeriodFields() {
            var requiresPeriod = $('#access-decision').val() === '1' && $('.access-service-choice:checked[data-period="1"]').length > 0;
            $('#access-period-fields').toggle(requiresPeriod);
            $('#access-valid-from, #access-valid-until').prop('required', requiresPeriod);
            var moratorium = requiresPeriod && $('#access-moratorium').is(':checked');
            $('#access-moratorium-fields').toggle(moratorium);
            $('#access-moratorium-amount, #access-moratorium-due').prop('required', moratorium);
        }

        $(function () {
            var $accessModal = $('#access-decision-modal');
            if ($accessModal.length) {
                $accessModal.appendTo(document.body);
                $accessModal.on('show.bs.modal', function () {
                    if (typeof disableScan === 'function') { disableScan(); }
                    updateAccessPeriodFields();
                });
                $accessModal.on('hidden.bs.modal', function () {
                    if (window.accessScanWasActive && typeof enableScan === 'function') { enableScan(); }
                    window.accessScanWasActive = false;
                });
            }
            $(document).on('click', '#open-access-decision', function (event) {
                event.preventDefault();
                openAccessDecision();
            });
            $(document).on('change', '.access-service-choice, #access-decision, #access-moratorium', updateAccessPeriodFields);
            $('#access-decision-form').on('submit', function (event) {
                if (!$('.access-service-choice:checked').length) {
                    event.preventDefault();
                    alert('Veuillez choisir au moins un service.');
                }
            });
            $(document).on('mouseup', function () {
                window.setTimeout(function () {
                    if (window.accessScanWasActive && !$('#access-decision-modal').hasClass('in')) {
                        if (typeof enableScan === 'function') { enableScan(); }
                        window.accessScanWasActive = false;
                    }
                }, 0);
            });
            @if(count($errors) && old('id_eleve')) openAccessDecision(); @endif
        });

    </script>
@endsection

@section('breadcrumb')
    <li><strong><a href="{{url('inscriptions')}}">@lang('menu.gestion_inscriptions')</a></strong></li>
    <li class="active"><strong>{{$titre}}</strong></li>
@endsection
