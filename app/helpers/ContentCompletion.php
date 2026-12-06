<?php
class ContentCompletion {
 public static function requirements(array$d):array{
  $filled=static fn($v)=>trim((string)$v)!=='';
  return [
   ['label'=>'Objectif du mois','section'=>'month','field'=>'objectif_mois','done'=>$filled($d['objectif_mois']??'')],
   ['label'=>'Dates clés du mois','section'=>'month','field'=>'temps_forts_mois','done'=>$filled($d['temps_forts_mois']??'')],
   ['label'=>'Sujet / angle éditorial','section'=>'content','field'=>'sujet','done'=>$filled($d['contenu_sujet']??'')],
   ['label'=>'Objectif de publication','section'=>'content','field'=>'objectif_publication','done'=>$filled($d['objectif_publication']??'')],
   ['label'=>'Message à véhiculer','section'=>'content','field'=>'message','done'=>$filled($d['contenu_message']??'')],
   ['label'=>'Cible','section'=>'content','field'=>'persona_id','alternates'=>['cible_libre'],'done'=>(int)($d['persona_id']??0)>0||$filled($d['cible_libre']??'')],
   ['label'=>'Réseau principalement ciblé','section'=>'content','field'=>'reseau_cible','done'=>$filled($d['reseau_cible']??$d['canal']??$d['canal_principal']??'')]
  ];
 }
}
