(function () {
    var form = document.querySelector('[data-bulk-validation-form]');
    if (!form) return;

    var items = Array.prototype.slice.call(form.querySelectorAll('[data-validation-item]'));
    var selectAll = form.querySelector('[data-select-all]');
    var clearButton = form.querySelector('[data-clear-selection]');
    var count = form.querySelector('[data-selection-count]');
    var review = form.querySelector('[data-selection-review]');
    var decision = form.querySelector('[name="decision"]');
    var submit = form.querySelector('[data-bulk-submit]');
    var selectionLimit = 100;

    function sync() {
        var selected = items.filter(function (item) { return item.checked; });
        var number = selected.length;
        if (count) count.textContent = number + ' élément' + (number > 1 ? 's' : '') + ' sélectionné' + (number > 1 ? 's' : '');
        if (selectAll) {
            selectAll.checked = number > 0 && number === items.length;
            selectAll.indeterminate = number > 0 && number < items.length;
        }
        items.forEach(function (item) { item.disabled = number >= selectionLimit && !item.checked; });
        if (clearButton) clearButton.disabled = number === 0;
        if (submit) submit.disabled = number === 0 || !decision || !decision.value;
        if (!review) return;
        review.replaceChildren();
        var heading = document.createElement('strong');
        heading.textContent = 'Récapitulatif avant envoi';
        review.appendChild(heading);
        if (!number) {
            var empty = document.createElement('p');
            empty.textContent = 'Sélectionnez les éléments à traiter.';
            review.appendChild(empty);
            return;
        }
        var outcome = document.createElement('p');
        outcome.textContent = (decision && decision.value === 'Valide' ? 'Valider ' : decision && decision.value === 'Non valide' ? 'Demander une correction pour ' : 'Décision à choisir pour ') + number + ' élément' + (number > 1 ? 's' : '') + '.';
        review.appendChild(outcome);
        var limit = document.createElement('p');
        limit.textContent = 'Maximum ' + selectionLimit + ' éléments par décision. La sélection entière est annulée si un élément a changé d’état ou n’est plus accessible.';
        review.appendChild(limit);
        var list = document.createElement('ul');
        selected.forEach(function (item) {
            var row = document.createElement('li');
            row.textContent = item.getAttribute('data-label') || 'Élément sélectionné';
            list.appendChild(row);
        });
        review.appendChild(list);
    }

    if (selectAll) selectAll.addEventListener('change', function () {
        items.forEach(function (item, index) { item.checked = selectAll.checked && index < selectionLimit; });
        sync();
    });
    items.forEach(function (item) { item.addEventListener('change', sync); });
    if (clearButton) clearButton.addEventListener('click', function () {
        items.forEach(function (item) { item.checked = false; });
        sync();
    });
    if (decision) decision.addEventListener('change', sync);
    form.addEventListener('submit', function (event) {
        if (!items.some(function (item) { return item.checked; }) || items.filter(function (item) { return item.checked; }).length > selectionLimit || !decision || !decision.value) {
            event.preventDefault();
            sync();
        }
    });
    sync();
}());
