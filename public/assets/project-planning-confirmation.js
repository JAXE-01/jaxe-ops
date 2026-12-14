(function () {
    var form = document.querySelector('form[data-project-planning-initial]');
    var notice = document.querySelector('[data-project-planning-confirmation]');
    var modeNotice = document.querySelector('[data-project-workflow-mode-confirmation]');
    if (!form) return;

    var fields = ['date_debut', 'date_fin', 'type_projet', 'quota_videos_mensuel', 'quota_visuels_mensuel'];
    var initial = {};
    try { initial = JSON.parse(form.getAttribute('data-project-planning-initial') || '{}'); } catch (error) {}

    function update() {
        var changed = fields.some(function (name) {
            var field = form.querySelector('[name="' + name + '"]');
            return field && String(field.value || '') !== String(initial[name] || '');
        });
        if (notice) notice.hidden = !changed;
    }

    fields.forEach(function (name) {
        var field = form.querySelector('[name="' + name + '"]');
        if (field) {
            field.addEventListener('input', update);
            field.addEventListener('change', update);
        }
    });
    form.addEventListener('change', function (event) {
        if (modeNotice && event.target && event.target.name === 'mode_livraison') {
            modeNotice.hidden = String(event.target.value || 'publication') === String(form.getAttribute('data-project-mode-initial') || 'publication');
        }
        if (event.target && ['configuration_mode', 'abonnement_id'].indexOf(event.target.name) !== -1) {
            window.setTimeout(update, 0);
        }
    });
    update();
})();
