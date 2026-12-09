<div class="form-group">
    <label>Matricule à imprimer</label>
    <div><label class="radio-inline"><input type="radio" name="matricule_source" value="inscription" checked> Inscription</label>
    <label class="radio-inline"><input type="radio" name="matricule_source" value="tutelle"> Tutelle</label></div>
</div>
<div class="form-group" id="{{ $prefix }}_matricule_choice" style="display:none">
    <label for="{{ $prefix }}_matricule_tutelle">Tutelle du matricule</label>
    <select name="id_tutelle_matricule" id="{{ $prefix }}_matricule_tutelle" class="form-control" disabled>
        <option value="">-- Sélectionner --</option>
        @foreach($matricule_tutelles as $tutelle)
            <option value="{{ $tutelle->id }}" data-classes="{{ isset($matricule_assignments[$tutelle->id]) ? implode(',', $matricule_assignments[$tutelle->id]) : '' }}">{{ $tutelle->nom }}</option>
        @endforeach
    </select>
</div>
<script>
(function () {
    var prefix = {!! json_encode($prefix) !!};
    var select = document.getElementById(prefix + '_matricule_tutelle');
    var form = select.form;
    window.updateAttestationMatriculeTutelles = function () {
        var classe = document.getElementById(prefix + '_classe').value;
        var selected = form.querySelector('input[name="matricule_source"]:checked').value === 'tutelle';
        document.getElementById(prefix + '_matricule_choice').style.display = selected ? '' : 'none';
        select.disabled = !selected;
        select.required = selected;
        var available = [];
        [].forEach.call(select.options, function (option) {
            if (!option.value) return;
            option.disabled = option.getAttribute('data-classes').split(',').indexOf(classe) < 0;
            option.hidden = option.disabled;
            if (!option.disabled) available.push(option);
        });
        if (select.selectedIndex >= 0 && select.options[select.selectedIndex].disabled) select.value = '';
        if (!select.value && available.length === 1) select.value = available[0].value;
    };
    [].forEach.call(form.querySelectorAll('input[name="matricule_source"]'), function (radio) {
        radio.addEventListener('change', window.updateAttestationMatriculeTutelles);
    });
    window.updateAttestationMatriculeTutelles();
})();
</script>
