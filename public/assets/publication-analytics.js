(function () {
    var dialog = document.querySelector('[data-publication-stats-dialog]');
    if (!dialog) return;

    var titleNode = dialog.querySelector('#publication-stats-title');
    var metaNode = dialog.querySelector('[data-stats-meta]');
    var destinationSelect = dialog.querySelector('[data-stats-destination]');
    var metricSelect = dialog.querySelector('[data-stats-metric]');
    var seriesSelect = dialog.querySelector('[data-stats-series]');
    var summaryNode = dialog.querySelector('[data-stats-summary]');
    var chart = dialog.querySelector('[data-stats-chart]');
    var emptyNode = dialog.querySelector('[data-stats-empty]');
    var currentData = null;
    var metrics = {
        impressions: ['Impressions', ''], couverture: ['Portée', ''], vues: ['Vues', ''],
        likes: ['J’aime', ''], commentaires: ['Commentaires', ''], partages: ['Partages', ''],
        clics: ['Clics', ''], sauvegardes: ['Enregistrements', ''], abonnes_gagnes: ['Abonnés gagnés', ''],
        ctr: ['Taux de clics', '%'], engagement_rate: ['Taux d’interaction', '%'], avg_watch_time: ['Durée moyenne de visionnage', ' s']
    };
    var summaryKeys = ['vues', 'impressions', 'couverture', 'likes'];
    var counterMetrics = ['impressions','couverture','vues','likes','commentaires','partages','clics','sauvegardes','abonnes_gagnes'];

    function formatValue(value, key) {
        var number = Number(value);
        if (!Number.isFinite(number)) return 'Indisponible';
        var digits = (key === 'ctr' || key === 'engagement_rate' || key === 'avg_watch_time') ? 2 : 0;
        return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: digits }).format(number) + (metrics[key] ? metrics[key][1] : '');
    }

    function createOption(value, label) {
        var option = document.createElement('option');
        option.value = value;
        option.textContent = label;
        return option;
    }

    function getDestination() {
        return (currentData.destinations || []).find(function (item) { return item.key === destinationSelect.value; }) || null;
    }

    function latestSnapshot(destination) {
        var rows = destination && Array.isArray(destination.snapshots) ? destination.snapshots : [];
        return rows.length ? rows[rows.length - 1] : null;
    }

    function renderSummary(destination) {
        summaryNode.replaceChildren();
        var latest = latestSnapshot(destination);
        summaryKeys.forEach(function (key) {
            if (!latest || latest[key] === null || latest[key] === '') return;
            var card = document.createElement('article');
            var label = document.createElement('span');
            var value = document.createElement('strong');
            label.textContent = metrics[key][0];
            value.textContent = formatValue(latest[key], key);
            card.append(label, value);
            summaryNode.appendChild(card);
        });
        if (latest) {
            var published = destination.published_at ? 'Publié le ' + new Date(String(destination.published_at).replace(' ', 'T')).toLocaleDateString('fr-FR') : 'Date de publication non fournie';
            var collected = latest.collected_at || latest.date_collecte || '';
            metaNode.textContent = destination.label + ' · ' + published + ' · Dernier relevé : ' + collected + (destination.source === 'manual' ? ' · saisie manuelle' : ' · collecte réseau') + (destination.snapshots.length === 1 ? ' · Un seul point est disponible; une prochaine collecte fera apparaître la tendance.' : '');
        } else {
            metaNode.textContent = destination ? destination.label + ' · Aucun relevé de statistiques disponible.' : 'Aucune destination publiée n’est rattachée à ce contenu.';
        }
    }

    function drawChart(destination, key, series) {
        while (chart.firstChild) chart.removeChild(chart.firstChild);
        var rows = destination && Array.isArray(destination.snapshots) ? destination.snapshots : [];
        var values = rows.filter(function (row) { return row[key] !== null && row[key] !== '' && Number.isFinite(Number(row[key])); })
            .map(function (row) { return { date: String(row.date_collecte || ''), value: Number(row[key]) }; });
        var points = series === 'delta' ? values.slice(1).map(function (point, index) {
            return { date: point.date, value: point.value - values[index].value };
        }) : values;
        if (!points.length) {
            emptyNode.hidden = false;
            emptyNode.textContent = series === 'delta' ? 'Il faut au moins deux relevés pour calculer une variation.' : 'Aucun relevé de cet indicateur pour cette destination.';
            chart.setAttribute('aria-label', 'Aucune donnée pour ' + (metrics[key] ? metrics[key][0] : key));
            return;
        }
        emptyNode.hidden = true;
        chart.setAttribute('aria-label', (series === 'delta' ? 'Variation de ' : 'Valeur relevée de ') + (metrics[key] ? metrics[key][0] : key) + ', de ' + points[0].date + ' à ' + points[points.length - 1].date);
        var width = 760, height = 300, left = 66, right = 22, top = 18, bottom = 42;
        var min = Math.min(0, ...points.map(function (point) { return point.value; }));
        var max = Math.max(...points.map(function (point) { return point.value; }));
        if (min === max) max = min + 1;
        var innerWidth = width - left - right, innerHeight = height - top - bottom;
        var ns = 'http://www.w3.org/2000/svg';
        function element(name, attrs, label) {
            var node = document.createElementNS(ns, name);
            Object.keys(attrs || {}).forEach(function (keyName) { node.setAttribute(keyName, attrs[keyName]); });
            if (label !== undefined) node.textContent = label;
            chart.appendChild(node);
            return node;
        }
        for (var step = 0; step <= 4; step++) {
            var ratio = step / 4, y = top + innerHeight * ratio;
            element('line', { x1: left, y1: y, x2: width - right, y2: y, stroke: '#e5ebf2', 'stroke-width': 1 });
            var yValue = max - ((max - min) * ratio);
            element('text', { x: left - 9, y: y + 4, 'text-anchor': 'end', fill: '#60758b', 'font-size': 11 }, formatValue(yValue, key));
        }
        var coords = points.map(function (point, index) {
            var x = points.length === 1 ? left + innerWidth / 2 : left + (innerWidth * index / (points.length - 1));
            var y = top + innerHeight - ((point.value - min) / (max - min) * innerHeight);
            return { x: x, y: y, point: point };
        });
        element('polyline', { points: coords.map(function (point) { return point.x + ',' + point.y; }).join(' '), fill: 'none', stroke: '#2f80c1', 'stroke-width': 3, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });
        coords.forEach(function (point) {
            var circle = element('circle', { cx: point.x, cy: point.y, r: 4, fill: '#fff', stroke: '#2f80c1', 'stroke-width': 2 });
            var tip = document.createElementNS(ns, 'title');
            tip.textContent = point.point.date + ' · ' + formatValue(point.point.value, key);
            circle.appendChild(tip);
        });
        element('text', { x: left, y: height - 12, fill: '#60758b', 'font-size': 11 }, points[0].date);
        element('text', { x: width - right, y: height - 12, 'text-anchor': 'end', fill: '#60758b', 'font-size': 11 }, points[points.length - 1].date);
    }

    function renderDestination() {
        var destination = getDestination();
        var rows = destination && Array.isArray(destination.snapshots) ? destination.snapshots : [];
        var available = Object.keys(metrics).filter(function (key) { return rows.some(function (row) { return row[key] !== null && row[key] !== ''; }); });
        metricSelect.replaceChildren();
        available.forEach(function (key) { metricSelect.appendChild(createOption(key, metrics[key][0])); });
        if (available.length) metricSelect.value = available.indexOf(metricSelect.value) !== -1 ? metricSelect.value : (available.indexOf('vues') !== -1 ? 'vues' : available[0]);
        metricSelect.disabled = available.length === 0;
        configureSeries();
        renderSummary(destination);
        if (available.length) drawChart(destination, metricSelect.value || available[0], seriesSelect.value);
        else drawChart(destination, 'vues', 'value');
    }

    function configureSeries() {
        var isCounter = counterMetrics.indexOf(metricSelect.value) !== -1;
        seriesSelect.querySelector('option[value="value"]').textContent = isCounter ? 'Valeur cumulée' : 'Valeur relevée';
        seriesSelect.disabled = !isCounter;
        if (!isCounter) {
            seriesSelect.value = 'value';
            seriesSelect.querySelector('option[value="delta"]').disabled = true;
        } else {
            seriesSelect.querySelector('option[value="delta"]').disabled = false;
        }
    }

    destinationSelect.addEventListener('change', renderDestination);
    metricSelect.addEventListener('change', function () { configureSeries(); drawChart(getDestination(), metricSelect.value, seriesSelect.value); });
    seriesSelect.addEventListener('change', function () { drawChart(getDestination(), metricSelect.value, seriesSelect.value); });

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-publication-stats]');
        if (!button) return;
        event.preventDefault();
        var url = button.getAttribute('data-stats-url');
        if (!url) return;
        titleNode.textContent = button.getAttribute('data-title') || 'Statistiques';
        metaNode.textContent = 'Chargement des relevés…';
        summaryNode.replaceChildren();
        currentData = { destinations: [] };
        destinationSelect.replaceChildren();
        metricSelect.replaceChildren();
        destinationSelect.disabled = true;
        metricSelect.disabled = true;
        seriesSelect.disabled = true;
        while (chart.firstChild) chart.removeChild(chart.firstChild);
        emptyNode.hidden = true;
        if (!dialog.open) dialog.showModal();
        fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (response) { return response.json().then(function (json) { if (!response.ok || !json.ok) throw new Error(json.message || 'Chargement impossible.'); return json.timeline; }); })
            .then(function (timeline) {
                currentData = timeline || { destinations: [] };
                if (currentData.title) titleNode.textContent = currentData.title;
                destinationSelect.replaceChildren();
                (currentData.destinations || []).forEach(function (item) { destinationSelect.appendChild(createOption(item.key, item.label)); });
                destinationSelect.disabled = !destinationSelect.options.length;
                if (destinationSelect.options.length) renderDestination();
                else { metaNode.textContent = 'Aucune collecte disponible pour cette publication.'; drawChart(null, 'vues', 'value'); }
            })
            .catch(function (error) { metaNode.textContent = error.message || 'Impossible de charger les statistiques.'; emptyNode.hidden = false; emptyNode.textContent = 'Les statistiques n’ont pas pu être chargées.'; });
    });

    dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
})();
