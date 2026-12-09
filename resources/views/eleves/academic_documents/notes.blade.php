@extends('skeleton')
@section('breadcrumb')
<li><a href="{{ url('/eleves') }}">Gestion des notes</a></li>
<li><a href="{{ url('/eleves/documents-tutelles') }}">Notes et documents par tutelle</a></li>
<li><a href="{{ url('/eleves/documents-tutelles').'?'.http_build_query($context) }}">{{ $context['tutelle']->nom }} · {{ $context['classe']->nom }}</a></li>
<li class="active"><strong>Saisie des notes</strong></li>
@endsection
@section('sub-content')
<h3>{{ $context['tutelle']->nom }} : saisie des notes</h3>
<p>{{ $context['campus']->nom }} · {{ $context['year'] }} · {{ $context['classe']->nom }} · {{ $context['nniveau']->nom }}</p>
<form method="get" action="{{ url('/eleves/documents-tutelles/notes') }}">
@foreach(array('modele','id_tutelle','id_classe','id_cycle','id_nniveau','periode') as $key)<input type="hidden" name="{{ $key }}" value="{{ $context[$key] }}">@endforeach
<div class="row"><div class="col-md-7"><label>Matière et session</label><select class="form-control" name="id_session" required><option value="">Choisir une matière</option>
@foreach($sessions as $s)<option value="{{ $s->id }}" {{ $selected && $selected->id == $s->id ? 'selected' : '' }}>{{ $s->nom }} · S{{ $s->semestre }} · session n° {{ $s->id }}</option>@endforeach
</select></div><div class="col-md-3"><label>Évaluation</label><select name="sequence" class="form-control">@foreach(array(1=>'CC impair',2=>'CC pair',3=>'SN impair',4=>'SN pair',5=>'Rattrapage impair',6=>'Rattrapage pair',7=>'TPE impair',8=>'TPE pair') as $key=>$label)<option value="{{ $key }}" {{ $sequence==$key?'selected':'' }}>{{ $label }}</option>@endforeach</select></div><div class="col-md-2"><br><button class="btn btn-primary">Afficher</button></div></div>
</form><hr>
@if($selected)
<?php $columns=array(1=>'cc1',2=>'cc2',3=>'sn1',4=>'sn2',5=>'ratrappage1',6=>'ratrappage2',7=>'tpe1',8=>'tpe2');$weight=(float)$selected->{$columns[$sequence]}; ?>
<p>Notes à saisir sur 20. Pondération : {{ $weight }} %. Cochez « Supprimer » pour retirer une note ; laisser un champ vide conserve la note existante. Toute modification est tracée.</p>
<h4>{{ $selected->nom }} · Semestre {{ $selected->semestre }} · {{ $columns[$sequence] }}</h4>
<div class="well"><strong>Import depuis Excel / CSV</strong><p>Téléchargez le modèle de cette liste, remplissez les notes dans Excel puis enregistrez en CSV UTF-8. L’import remplit les champs ; cliquez ensuite sur « Enregistrer les notes » après vérification.</p><button type="button" class="btn btn-default" id="notes-template">Télécharger le modèle CSV</button> <input type="file" id="notes-file" accept=".csv,text/csv" style="display:inline"><p id="notes-import-status" role="status"></p></div>
<form id="academic-grades-form" method="post" action="{{ url('/eleves/documents-tutelles/notes') }}" onsubmit="return !this.querySelector('input[name=\"supprimer[]\"]:checked') || confirm('Confirmer la suppression des notes cochées ?');">
<input type="hidden" name="_token" value="{{ csrf_token() }}">
<input type="hidden" name="session_fingerprint" value="{{ hash('sha256',json_encode($selected)) }}">
@foreach(array('modele','id_tutelle','id_classe','id_cycle','id_nniveau','periode') as $key)<input type="hidden" name="{{ $key }}" value="{{ $context[$key] }}">@endforeach
<input type="hidden" name="id_session" value="{{ $selected->id }}"><input type="hidden" name="sequence" value="{{ $sequence }}">
<table class="table table-bordered"><thead><tr><th>ID</th><th>Matricule d'inscription / étudiant</th><th>Matricule de tutelle</th><th>Note /20</th><th>Anonymat</th><th>Mois / session</th><th>Supprimer</th></tr></thead><tbody>
@foreach($students as $s)
<?php $n=isset($notes[$s->id])?$notes[$s->id]:null; ?>
<tr class="academic-note-row" data-id="{{ $s->id }}" data-matricule="{{ $s->matricule }}"><td>{{ $s->id }}</td><td>{{ $s->matricule }} · {{ $s->nom }} {{ $s->prenom }}</td><td>{{ $s->matricule_tutelle }}</td><td><input class="form-control note-input" type="number" min="0" max="20" step="0.01" name="notes[{{ $s->id }}]" value="{{ $n ? round($n->note*20/$weight,2) : '' }}"><input type="hidden" name="versions[{{ $s->id }}]" value="{{ $n ? hash('sha256',$n->toJson()) : 'new' }}"></td><td><input class="form-control anonymat-input" maxlength="100" name="anonymats[{{ $s->id }}]" value="{{ $n?$n->anonymat:'' }}"></td><td><input class="form-control mois-input" maxlength="100" name="mois[{{ $s->id }}]" value="{{ $n?$n->mois_examen:'' }}"></td><td>@if($n)<input type="checkbox" name="supprimer[]" value="{{ $s->id }}">@endif</td></tr>
@endforeach
</tbody></table><button class="btn btn-success">Enregistrer les notes</button></form>
<script>
(function(){
    var rows=[].slice.call(document.querySelectorAll('.academic-note-row')), status=document.getElementById('notes-import-status');
    [].forEach.call(document.querySelectorAll('form[method=get] select'),function(s){s.addEventListener('change',function(){document.getElementById('academic-grades-form').querySelector('button[type=submit],button:not([type])').disabled=true;status.textContent='Le contexte a changé : cliquez sur « Afficher » avant de saisir les notes.';});});
    function csvCell(v){v=String(v||'');if(/^[=+@\-\t\r]/.test(v))v="'"+v;return '"'+v.replace(/"/g,'""')+'"';}
    document.getElementById('notes-template').addEventListener('click',function(){var lines=['id_eleve;matricule;note;anonymat;mois'];rows.forEach(function(r){lines.push([r.dataset.id,r.dataset.matricule,'','',''].map(csvCell).join(';'));});var url=URL.createObjectURL(new Blob(['\uFEFF'+lines.join('\r\n')],{type:'text/csv;charset=utf-8'}));var a=document.createElement('a');a.href=url;a.download='modele_notes_tutelle.csv';a.click();setTimeout(function(){URL.revokeObjectURL(url);},1000);});
    function parse(text){var delimiter=text.split(/\r?\n/)[0].indexOf(';')>=0?';':',', result=[],line=[],field='',quoted=false;for(var i=0;i<text.length;i++){var c=text[i];if(c==='"'){if(quoted && text[i+1]==='"'){field+='"';i++;}else quoted=!quoted;}else if(c===delimiter && !quoted){line.push(field);field='';}else if((c==='\n'||c==='\r')&&!quoted){line.push(field);if(line.some(function(v){return v.trim()!=='';}))result.push(line);line=[];field='';if(c==='\r'&&text[i+1]==='\n')i++;}else field+=c;}if(quoted)throw Error('Guillemets non fermés.');line.push(field);if(line.some(function(v){return v.trim()!=='';}))result.push(line);return result;}
    document.getElementById('notes-file').addEventListener('change',function(){var file=this.files[0];if(!file)return;var reader=new FileReader();reader.onload=function(){try{var data=parse(String(reader.result).replace(/^\uFEFF/,''));if(!data.length)throw Error('Fichier vide.');var headers=data.shift().map(function(v){return v.trim().toLowerCase();}), noteIndex=headers.indexOf('note'),idIndex=headers.indexOf('id_eleve'),matIndex=headers.indexOf('matricule'),anonIndex=headers.indexOf('anonymat'),monthIndex=headers.indexOf('mois');if(noteIndex<0 || (idIndex<0&&matIndex<0))throw Error('Colonnes requises : note et id_eleve ou matricule.');var updates=[],seen={};data.forEach(function(values,i){var raw=(values[noteIndex]||'').trim();if(raw==='')return;var id=idIndex>=0?(values[idIndex]||'').trim():'',mat=matIndex>=0?(values[matIndex]||'').trim():'',matches=rows.filter(function(r){return id?r.dataset.id===id:mat && r.dataset.matricule===mat;});if(matches.length!==1 || (mat&&matches[0].dataset.matricule!==mat))throw Error('Ligne '+(i+2)+' : étudiant absent ou ambigu dans cette classe.');var row=matches[0],number=Number(raw.replace(',','.'));if(!Number.isFinite(number)||number<0||number>20)throw Error('Ligne '+(i+2)+' : note hors de 0 à 20.');if(seen[row.dataset.id])throw Error('Étudiant en double dans le fichier, ligne '+(i+2)+'.');seen[row.dataset.id]=true;updates.push({row:row,note:number,anonymat:anonIndex>=0?values[anonIndex]:undefined,mois:monthIndex>=0?values[monthIndex]:undefined});});updates.forEach(function(u){u.row.querySelector('.note-input').value=u.note;if(u.anonymat!==undefined)u.row.querySelector('.anonymat-input').value=u.anonymat;if(u.mois!==undefined)u.row.querySelector('.mois-input').value=u.mois;});status.textContent=updates.length+' note(s) préparée(s). Vérifiez la liste puis enregistrez.';}catch(e){status.textContent='Import arrêté : '+e.message;}};reader.readAsText(file,'UTF-8');});
})();
</script>
@endif
@endsection
