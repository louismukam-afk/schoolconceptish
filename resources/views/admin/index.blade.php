@extends('index')

@section('content')
    <div class="page-header">
        <h3>Configuration des inscriptions</h3>
    </div>
    <div class="row text-center pad-top">
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{  URL::to('admin/cycles')  }}" >
                    <i class="fa fa-circle-o-notch fa-5x"></i>
                    <h4>Cycles</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{  URL::to('admin/salles/')  }}" >
                    <i class="fa fa-support fa-5x"></i>
                    <h4>@lang('admin.salle')</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{  URL::to('/admin/niveaux/')  }}" >
                    <i class="fa fa-random fa-5x "></i>
                    <h4>{{  trans('admin.level')  }}</h4>
                </a>
            </div>


        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{  URL::to('/admin/classes/')  }}" >
                    <i class="fa fa-5x fa-cloud"></i>
                    <h4>@lang('admin.specialites')</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{  URL::to('/admin/campus/')  }}" >
                    <i class="fa fa-university fa-5x"></i>
                    <h4>Campus</h4>
                </a>
            </div>
        </div>

            <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
                <div class="div-square">
                    <a href="{{  URL::to('admin/nniveaux')  }}" >
                        <i class="fa fa-level-up fa-5x"></i>
                        <h4>@lang('admin.nniveau')</h4>
                    </a>
                </div>


            </div>


        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/admin/scolarites/')}}" >
                    <i class="fa fa-5x fa-money"></i>
                    <h4>{{trans('admin.schoolfees')}}</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/admin/banques/')}}" >
                    <i class="fa fa-bank fa-5x"></i>
                    <h4>Banques</h4>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/admin/caisses/')}}" >
                    <i class="fa fa-briefcase fa-5x"></i>
                    <h4>Caisses</h4>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{  URL::to('/admin/frais/')  }}" >
                    <i class="fa fa-envelope fa-5x "></i>
                    <h4>{{  trans('admin.frais')  }}</h4>
                </a>
            </div>


        </div>

    </div>



    <div class="page-header">
        <h3>Configuration des notes et programmes</h3>
    </div>
    <div class="row text-center pad-top">

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('admin/matieres/')}}" >
                    <i class="fa fa-book fa-5x"></i>
                    <h4>{{trans('admin.titre_matiere')}} </h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('admin/programmes/')}}" >
                    <i class="fa fa-calendar-o fa-5x"></i>
                    <h4>{{trans('admin.programme')}} </h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('admin/tutelles/')}}" >
                    <i class="fa fa-institution fa-5x"></i>
                    <h4>Tutelles academiques</h4>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{url('/admin/verrou-note/')}}" >
                    <i class="fa fa-lock fa-5x"></i>
                    <h4>{{trans('admin.verrou_note')}} </h4>
                </a>
            </div>


        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{url('/admin/jours/')}}" >
                    <i class="fa fa-delicious fa-5x"></i>
                    <h4>Jours </h4>
                </a>
            </div>


        </div>
    </div>

    <div class="page-header">
        <h3>Configuration du personnel</h3>
    </div>
    <div class="row text-center pad-top">
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('admin/fonctions/')}}" >
                    <i class="fa fa-tencent-weibo fa-5x"></i>
                    <h4>{{trans('admin.fonctions')}} </h4>
                </a>
            </div>

        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('admin/salaire/')}}" >
                    <i class="fa fa-money fa-5x"></i>
                    <h4>{{trans('admin.salaire')}} </h4>
                </a>
            </div>

        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('admin/horaires/')}}" >
                    <i class="fa fa-clock-o fa-5x"></i>
                    <h4>{{trans('admin.horaire')}} </h4>
                </a>
            </div>

        </div>


        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/admin/taux/')}}" >
                    <i class="fa fa-5x fa-euro"></i>
                    <h4>{{trans('admin.taux_enseignant')}}</h4>
                </a>
            </div>


        </div>



    </div>

    <div class="row text-center pad-top">

    </div>

    <div class="page-header">
        <h3>Administration, acc&egrave;s et finances</h3>
    </div>
    <div class="row text-center pad-top">
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{url('/utilisateurs/')}}" >
                    <i class="fa fa-users fa-5x"></i>
                    <h4>{{trans('admin.utilisateurs')}} </h4>
                </a>
            </div>

        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{url('/access-control')}}" >
                    <i class="fa fa-lock fa-5x"></i>
                    <h4>Roles et permissions</h4>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{url('/admin/finances/etat')}}" >
                    <i class="fa fa-bar-chart fa-5x"></i>
                    <h4>Etat caisse/banque</h4>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{url('/admin/finances/transfert')}}" >
                    <i class="fa fa-exchange fa-5x"></i>
                    <h4>Transfert caisse</h4>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{url('/audit')}}" >
                    <i class="fa fa-history fa-5x"></i>
                    <h4>Journal des operations</h4>
                </a>
            </div>
        </div>
    </div>

@endsection

@section('breadcrumb')
        <li class="active"><strong>@lang('admin.dashboard')</strong></li>

@endsection
