<?php $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); ?>
<section class="panel support-intro"><div><span class="page-eyebrow">Centre d’aide et de demandes</span><h2>Besoin d’aide ?</h2><p>Déclarez une question, un blocage, un bug ou une suggestion. Vous et les responsables Owner/Admin de votre espace pouvez suivre les demandes visibles dans celui-ci; le support SaaS traite la file dédiée.</p></div><?php if($supportAvailable): ?><a class="button" href="#nouvelle-demande">Créer une demande</a><?php endif; ?></section>
<?php if(!$supportAvailable): ?><section class="panel" role="status"><h2>Centre en préparation</h2><p>Le centre de demandes n’est pas encore configuré sur cette instance.</p></section><?php else: ?><section class="panel" id="nouvelle-demande"><h2>Nouvelle demande</h2>
<p class="field-help">N’ajoutez pas de mot de passe, jeton, donnée personnelle sensible ou document confidentiel. Les captures sont stockées hors du dossier public et supprimées 12 mois après la clôture.</p>
<form method="post" action="<?= $e(route_url('/support/create')) ?>" enctype="multipart/form-data" class="form-grid support-form">
<label>Type<select name="category" required><option value="">Choisir</option><option>Question</option><option>Blocage</option><option>Bug</option><option>Suggestion</option></select></label>
<label>Urgence<select name="urgency"><option>Normale</option><option>Urgente</option></select><small>Choisissez « Urgente » si le travail est bloqué.</small></label>
<label class="wide">Titre<input name="title" maxlength="180" required></label>
<label class="wide">Description<textarea name="body" rows="6" maxlength="12000" required></textarea></label>
<input type="hidden" name="page_path" data-support-page-path>
<label class="wide">Capture ou pièce jointe facultative<input type="file" name="attachment" accept="image/png,image/jpeg,application/pdf,text/plain,.png,.jpg,.jpeg,.pdf,.txt"><small>PNG, JPEG, PDF ou TXT · 10 Mo maximum.</small></label>
<div class="wide"><button class="button" type="submit">Envoyer au support</button></div>
</form></section><?php endif; ?>
<section class="panel"><div class="panel-head"><div><h2>Suivi de mes demandes</h2><p><?= $canViewTenant?'Les demandes de votre espace sont visibles ici.':'Seules vos demandes personnelles sont affichées.' ?></p></div></div>
<?php if(empty($tickets)): ?><p>Aucune demande pour le moment.</p><?php else: ?><div class="support-ticket-list" role="list">
<?php foreach($tickets as $ticket): ?><a role="listitem" class="support-ticket-row" href="<?= $e(route_url('/support/show/'.(int)$ticket['id'])) ?>"><span class="support-ticket-type"><?= $e($ticket['category']) ?><?= $ticket['urgency']==='Urgente'?' · Urgente':'' ?></span><strong>#<?= (int)$ticket['id'] ?> · <?= $e($ticket['title']) ?></strong><?php if($canViewTenant): ?><span><?= $e($ticket['requester_name']) ?></span><?php endif ?><span class="support-status"><?= $e($ticket['status']) ?></span><time datetime="<?= $e($ticket['updated_at']) ?>">Mis à jour <?= $e(date('d/m/Y H:i',strtotime($ticket['updated_at']))) ?></time></a><?php endforeach; ?>
</div><?php endif; ?></section>
<script src="<?= $e(app_url('/public/assets/support-center.js')) ?>" defer></script>
