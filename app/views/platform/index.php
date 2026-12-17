<?php $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); ?>
<section class="panel">
  <h2>Comptes de la plateforme</h2>
  <p>Supervision SaaS distincte de la production de l’agence Jaxe. Cette vue est en lecture seule : elle ne vous connecte pas à la place d’un client.</p>
  <div style="overflow-x:auto"><table><thead><tr><th>Entreprise / espace</th><th>État</th><th>Offre</th><th>Organisations</th><th>Utilisateurs</th><th>Diagnostic</th></tr></thead><tbody>
  <?php foreach($tenants as$t): ?><tr><td><?= $e($t['name']) ?></td><td><?= $e($t['status']) ?></td><td><?= $e($t['plan_code']) ?></td><td><?= (int)$t['organization_count'] ?></td><td><?= (int)$t['member_count'] ?></td><td><a href="<?= $e(route_url('/platform').'?tenant_id='.(int)$t['id']) ?>">Consulter les accès</a></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php if($selected): ?><section class="panel"><h2>Diagnostic des accès · espace #<?= $selected ?></h2>
<div style="overflow-x:auto"><table><thead><tr><th>Utilisateur</th><th>E-mail</th><th>Organisation</th><th>Rôle dans l’espace</th><th>Adhésion</th><th>Compte</th></tr></thead><tbody>
<?php foreach($members as$m): ?><tr><td><?= $e($m['nom']) ?></td><td><?= $e($m['email']) ?></td><td><?= $e($m['organization_name']) ?></td><td><?= $e($m['membership_role']) ?></td><td><?= $e($m['membership_status']) ?></td><td><?= $e($m['statut']) ?></td></tr><?php endforeach; ?>
<?php if(!$members): ?><tr><td colspan="6">Aucun utilisateur dans cet espace.</td></tr><?php endif; ?>
</tbody></table></div></section><?php endif; ?>
<?php if($canSupport): ?><section class="panel"><h2>File du support</h2><p>Les demandes restent isolées par tenant. Les réponses publiques apparaissent dans le suivi du demandeur; les notes internes restent réservées au support SaaS.</p>
<?php if(!$supportAvailable): ?><p role="status">Le centre de demandes n’est pas encore disponible. Appliquez la migration du Lot 24.</p><?php elseif(!$tickets): ?><p>Aucune demande en cours.</p><?php else: ?><div class="support-ticket-list" role="list"><?php foreach($tickets as$t): ?><a class="support-ticket-row" role="listitem" href="<?= $e(route_url('/platform/ticket/'.(int)$t['id'])) ?>"><span class="support-ticket-type"><?= $e($t['tenant_name']) ?> · <?= $e($t['category']) ?><?= $t['urgency']==='Urgente'?' · Urgente':'' ?></span><strong>#<?= (int)$t['id'] ?> · <?= $e($t['title']) ?></strong><span><?= $e($t['requester_name']) ?><?= $t['assignee_name']?' · Assigné à '.$e($t['assignee_name']):'' ?></span><span class="support-status"><?= $e($t['status']) ?></span></a><?php endforeach; ?></div><?php endif; ?></section><?php endif; ?>
<section class="panel"><h2>Accès d’assistance</h2><p>La file n’est accessible qu’à un compte ayant un rôle Administrateur dans une organisation de type Platform. Aucun accès client temporaire ni impersonation n’est activé; toute extension exige un motif, une durée, une révocation et un journal d’audit.</p></section>
