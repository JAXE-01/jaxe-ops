(function(){
 const builder=document.querySelector('[data-cadence-initial]'),rows=document.querySelector('[data-cadence-rows]'),template=document.querySelector('[data-cadence-template]'),add=document.querySelector('[data-add-cadence]'),empty=document.querySelector('[data-cadence-empty]');
 if(!rows||!template||!add)return;
 const revision=builder&&builder.querySelector('.cadence-revision');
 let initial=[];try{initial=JSON.parse(builder.getAttribute('data-cadence-initial')||'[]')}catch(error){}
 function current(){return Array.from(rows.querySelectorAll('[data-cadence-row]')).map(row=>({day:Number(row.querySelector('[name$="[day]"]').value),every:row.querySelector('[name$="[frequency]"]').value==='biweekly'?2:1,phase:0,frequency:row.querySelector('[name$="[frequency]"]').value,time:row.querySelector('[name$="[time]"]').value,type:row.querySelector('[name$="[type]"]').value,label:row.querySelector('[name$="[label]"]').value.trim(),format:row.querySelector('[name$="[format]"]').value.trim()}))}
 function updateRevision(){if(!revision)return;revision.hidden=builder.getAttribute('data-cadence-force-open')!=='1'&&JSON.stringify(current())===JSON.stringify(initial)}
 function renumber(){const items=rows.querySelectorAll('[data-cadence-row]');items.forEach((row,index)=>{row.querySelector('[data-cadence-number]').textContent=index+1;row.querySelectorAll('[name^="cadence["]').forEach(field=>field.name=field.name.replace(/^cadence\[\d+\]/,'cadence['+index+']'))});empty.hidden=items.length>0;const count=rows.closest('.cadence-builder').querySelector('summary small');if(count)count.textContent='Optionnel · '+items.length+' créneau(x)';updateRevision()}
 add.addEventListener('click',()=>{rows.appendChild(template.content.cloneNode(true));renumber();rows.lastElementChild?.querySelector('select,input')?.focus()});
 rows.addEventListener('click',event=>{const button=event.target.closest('[data-remove-cadence]');if(!button)return;button.closest('[data-cadence-row]').remove();renumber()});renumber();
 rows.addEventListener('input',updateRevision);rows.addEventListener('change',updateRevision);
})();
