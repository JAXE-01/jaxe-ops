<?php $validationDefaults=ValidationPolicy::defaults(TenantGuard::tenantId()); $validationAssigneeOptions=$validationAssigneeOptions??[]; ?>
<fieldset class="field field-wide">
 <legend>Validations par défaut des nouveaux projets</legend>
 <input type="hidden" name="validation_policy_present" value="1">
 <label><input type="checkbox" name="validation_brief" value="1" <?= !empty($validationDefaults['brief'])?'checked':'' ?>> Validation du brief ou script par un responsable</label>
 <label>Validateurs internes par défaut <select name="validation_internal_validator_ids[]" multiple size="<?= max(3,min(6,count($validationAssigneeOptions))) ?>"><?php foreach($validationAssigneeOptions as $id=>$label): ?><option value="<?= (int)$id ?>" <?= in_array((int)$id,(array)($validationDefaults['internal_validator_ids']??[]),true)?'selected':'' ?>><?= htmlspecialchars($label) ?></option><?php endforeach; ?></select></label>
 <small class="field-help">Les personnes choisies reçoivent les demandes. Les administrateurs gardent le droit de valider sans recevoir ces notifications.</small>
 <p class="mini-text">Les validations interne et client se règlent dans chaque projet. Par défaut, les projets d’agence demandent les deux; les projets d’entreprise demandent uniquement la validation interne. Le responsable choisi ici peut être remplacé dans un projet. Ces règles ne modifient pas les contenus existants.</p>
</fieldset>
