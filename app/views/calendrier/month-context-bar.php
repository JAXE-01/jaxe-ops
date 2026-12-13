<?php if(!empty($currentUser)):
$contextPath=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)?:'';
$detailContext=(bool)preg_match('~/calendrier/(contenu|task|brief|script)/~',$contextPath);
$monthAction=$detailContext?route_url('/calendrier'):$contextPath;
?>
<div class="work-month-bar" role="group" aria-label="Mois de travail">
<form method="get" action="<?= htmlspecialchars($monthAction) ?>" class="work-month-form">
<?php foreach(['client_id','project_id','matrix_id','section'] as $contextKey): if(isset($_GET[$contextKey])&&is_scalar($_GET[$contextKey])): ?>
<input type="hidden" name="<?= $contextKey ?>" value="<?= htmlspecialchars((string)$_GET[$contextKey]) ?>">
<?php endif;endforeach ?>
<label for="global-working-month">Mois</label>
<input id="global-working-month" type="month" name="month" value="<?= htmlspecialchars(WorkingMonth::resolve()) ?>" aria-describedby="work-month-context" required>
<button type="submit" class="button secondary work-month-submit" title="Afficher le mois sélectionné" aria-label="Afficher le mois sélectionné"><span aria-hidden="true">→</span></button>
<span class="work-month-hint" id="work-month-context"><?= $detailContext?'Changer de mois ouvre le calendrier, sans déplacer ce contenu.':'Contexte conservé dans votre espace de travail.' ?></span>
</form>
</div>
<style>
.work-month-bar{flex:0 1 auto;min-width:0;margin:0}
.work-month-form{display:flex;align-items:center;gap:7px;margin:0;flex-wrap:nowrap}
.work-month-form label{font-size:11px;font-weight:700;color:var(--text-muted,#536b88);white-space:nowrap}
.work-month-form input[type=month]{width:152px;min-height:34px;padding:5px 8px}
.work-month-form .work-month-submit{padding:5px 11px;min-height:34px;min-width:38px}
.work-month-hint{max-width:220px;font-size:11px;line-height:1.25;color:var(--text-muted,#6c7c92)}
@media(max-width:760px){.work-month-hint{display:none}.work-month-form{gap:5px}.work-month-form input[type=month]{width:138px}}
</style>
<?php endif ?>
