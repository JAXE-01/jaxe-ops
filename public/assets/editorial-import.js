(function () {
  'use strict';
  var form = document.querySelector('[data-import-month-form]');
  if (!form) return;
  var fieldset = form.querySelector('.import-month-fieldset');
  var boxes = Array.prototype.slice.call(form.querySelectorAll('.import-month-option input[name="months[]"]'));
  var all = form.querySelector('[data-select-all-months]');
  var count = form.querySelector('[data-month-count]');
  var error = form.querySelector('[data-month-error]');
  function sync() {
    var selected = boxes.filter(function (box) { return box.checked; }).length;
    if (count) count.textContent = selected + ' mois sélectionné' + (selected > 1 ? 's' : '');
    if (all) { all.checked = boxes.length > 0 && selected === boxes.length; all.indeterminate = selected > 0 && selected < boxes.length; }
    if (selected > 0) { fieldset.removeAttribute('aria-invalid'); error.hidden = true; }
  }
  if (all) all.addEventListener('change', function () { boxes.forEach(function (box) { box.checked = all.checked; }); sync(); });
  boxes.forEach(function (box) { box.addEventListener('change', sync); });
  form.addEventListener('submit', function (event) {
    if (boxes.some(function (box) { return box.checked; })) return;
    event.preventDefault(); fieldset.setAttribute('aria-invalid', 'true'); error.hidden = false;
    if (boxes[0]) boxes[0].focus();
  });
  sync();
}());
