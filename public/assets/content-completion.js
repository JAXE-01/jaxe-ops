(function(){
window.updateContentCompletion=function(items){
 const box=document.querySelector('[data-content-completion]');if(!box||!Array.isArray(items))return;
 const done=items.filter(x=>x.done).length;
 const missing=items.filter(item=>!item.done),completed=items.filter(item=>item.done);
 const count=document.querySelector('[data-completion-count]'),summary=document.querySelector('[data-completion-summary]'),progress=document.querySelector('[data-progress-container] progress'),trigger=document.querySelector('[data-content-completion-toggle]'),interactive=!!trigger;
 if(count)count.textContent=done+'/'+items.length;
 if(summary)summary.textContent=missing.length?('Voir '+missing.length+' élément'+(missing.length>1?'s':'')+' à compléter'):'Tout est renseigné';
 if(progress){progress.max=items.length||1;progress.value=done;progress.setAttribute('aria-label',done+' étapes renseignées sur '+items.length);}
 if(trigger)trigger.setAttribute('aria-label',missing.length?('Voir les '+missing.length+' éléments à compléter'):('Les '+items.length+' éléments sont renseignés'));
 box.replaceChildren();
 if(!interactive){const standaloneSummary=document.createElement('strong');standaloneSummary.textContent=done+' / '+items.length+' étapes renseignées';const standaloneProgress=document.createElement('progress');standaloneProgress.max=items.length||1;standaloneProgress.value=done;standaloneProgress.setAttribute('aria-label','Complétion de la fiche');box.append(standaloneSummary,standaloneProgress);}
 if(missing.length){
  const heading=document.createElement('strong');heading.className='content-completion-heading';heading.textContent='À compléter';box.append(heading);
  const list=document.createElement('div');list.className='content-completion-steps';
  missing.forEach(item=>{const canNavigate=interactive&&item.actionable!==false;const step=document.createElement(canNavigate?'button':'span');if(canNavigate){step.type='button';step.addEventListener('click',()=>{
   const trigger=document.querySelector('[data-content-completion-toggle]');if(trigger){trigger.setAttribute('aria-expanded','false');box.hidden=true;}
   const tab=document.querySelector('[data-workspace-target="'+item.section+'"]');if(tab)tab.click();
   requestAnimationFrame(()=>{
    const form=document.querySelector('form[data-autosave-form="true"]');let field=form&&form.elements.namedItem(item.field);
    if((!field||field.disabled)&&Array.isArray(item.alternates)){for(const alternate of item.alternates){const candidate=form&&form.elements.namedItem(alternate);if(candidate&&!candidate.disabled){field=candidate;break;}}}
    if(field&&!field.disabled){field.scrollIntoView({behavior:'smooth',block:'center'});field.focus({preventScroll:true});}
   });
  });}step.className='missing';step.textContent=(canNavigate?'Compléter · ':'• ')+item.label;list.append(step);});box.append(list);
 }else{
  const success=document.createElement('p');success.className='content-completion-success';success.textContent='Tous les éléments essentiels de la fiche sont renseignés.';box.append(success);
 }
 if(completed.length){
  const heading=document.createElement('strong');heading.className='content-completion-heading content-completion-heading-done';heading.textContent='Déjà renseigné ('+completed.length+')';box.append(heading);
  const list=document.createElement('div');list.className='content-completion-steps';completed.forEach(item=>{const step=document.createElement('span');step.className='complete';step.textContent='✓ '+item.label;list.append(step);});box.append(list);
 }
};
const initial=document.querySelector('[data-completion-initial]');if(initial)window.updateContentCompletion(JSON.parse(initial.textContent));
if(!window.__contentCompletionClickBound){document.addEventListener('click',event=>{const button=event.target.closest('[data-content-completion-toggle]');if(!button)return;const panel=document.getElementById(button.getAttribute('aria-controls'));if(!panel)return;const open=button.getAttribute('aria-expanded')!=='true';button.setAttribute('aria-expanded',open?'true':'false');panel.hidden=!open;});window.__contentCompletionClickBound=true;}
})();
