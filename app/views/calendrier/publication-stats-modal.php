<dialog class="publication-stats-dialog" data-publication-stats-dialog aria-labelledby="publication-stats-title">
    <form method="dialog" class="publication-stats-head">
        <div><span class="detail-label">Suivi depuis la publication</span><h2 id="publication-stats-title">Statistiques</h2></div>
        <button class="publication-stats-close" aria-label="Fermer">×</button>
    </form>
    <p class="publication-stats-meta" data-stats-meta aria-live="polite">Chargement des relevés…</p>
    <div class="publication-stats-controls">
        <label><span>Destination</span><select data-stats-destination></select></label>
        <label><span>Indicateur</span><select data-stats-metric></select></label>
        <label><span>Courbe</span><select data-stats-series><option value="value">Valeur relevée</option><option value="delta">Écart depuis le relevé précédent</option></select></label>
    </div>
    <div class="publication-stats-summary" data-stats-summary></div>
    <div class="publication-stats-chart-wrap">
        <svg class="publication-stats-chart" data-stats-chart viewBox="0 0 760 300" role="img" aria-label="Évolution de l’indicateur sélectionné"></svg>
        <p class="publication-stats-empty" data-stats-empty hidden></p>
    </div>
    <p class="publication-stats-footnote">Les points correspondent aux collectes disponibles. Une valeur absente n’est pas interprétée comme zéro.</p>
</dialog>
<link rel="stylesheet" href="<?= htmlspecialchars(app_url('/public/assets/publication-analytics.css?v=' . (string) @filemtime(dirname(__DIR__, 3) . '/public/assets/publication-analytics.css'))) ?>">
<script src="<?= htmlspecialchars(app_url('/public/assets/publication-analytics.js?v=' . (string) @filemtime(dirname(__DIR__, 3) . '/public/assets/publication-analytics.js'))) ?>" defer></script>
