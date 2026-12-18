<?php $submission = (array) (($confirmation['submission'] ?? null) ?: []); ?>
<section class="panel">
    <div class="panel-head"><div><h2>Votre avis est enregistré</h2><p class="panel-subtitle"><?= htmlspecialchars((string)($workspace['client_nom']??'Client')) ?> · <?= htmlspecialchars((string)($workspace['projet_nom']??'Projet')) ?></p></div></div>
    <?php if ($submission): ?>
        <p class="info-banner">Votre avis est enregistré avec ceux des autres contacts. Le chargé de clientèle prendra la décision finale dans StraX.</p>
        <div class="stats-grid"><article class="stat-card"><span class="stat-label">Livrable</span><span class="stat-value"><?= htmlspecialchars((string)($submission['deliverable_title']??'—')) ?></span></article><article class="stat-card"><span class="stat-label">Votre avis</span><span class="stat-value"><?= htmlspecialchars((string)($submission['decision']??'—')) ?></span></article><article class="stat-card"><span class="stat-label">Transmis par</span><span class="stat-value"><?= htmlspecialchars((string)($submission['reviewer_name']??'Contact autorisé')) ?></span></article></div>
        <?php if (!empty($submission['comment'])): ?><section class="panel inset-panel"><h3>Votre commentaire</h3><p><?= nl2br(htmlspecialchars((string)$submission['comment'])) ?></p></section><?php endif; ?>
    <?php else: ?><p class="empty-state">Votre avis a été enregistré. La décision finale appartient au chargé de clientèle.</p><?php endif; ?>
</section>
