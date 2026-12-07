(() => {
 const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>Array.from(r.querySelectorAll(s));
 const notify=(message)=>{let el=$('.toast');if(!el)return;el.textContent=message;el.classList.add('show');clearTimeout(window.__toastTimeout);window.__toastTimeout=setTimeout(()=>el.classList.remove('show'),3600)};
 $$('.mobile-menu').forEach(b=>b.addEventListener('click',()=>{$('.app-sidebar')?.classList.toggle('open');$('.top-nav')?.classList.toggle('open')}));
 $$('.field-search[data-target]').forEach(input=>input.addEventListener('input',()=>{const term=input.value.toLowerCase().trim();$$(`${input.dataset.target} tbody tr`).forEach(tr=>{tr.style.display=tr.textContent.toLowerCase().includes(term)?'':'none'})}));
 $$('.filter[data-target]').forEach(select=>select.addEventListener('change',()=>{$$(`${select.dataset.target} tbody tr`).forEach(tr=>{tr.style.display=(!select.value||tr.dataset.status===select.value)?'':'none'})}));
 const modal=$('.modal-backdrop');let pendingTitle='';
 $$('[data-delete]').forEach(b=>b.addEventListener('click',()=>{pendingTitle=b.dataset.delete;$('#modal-target').textContent=pendingTitle||'cet élément';modal?.classList.add('show')}));
 $$('[data-modal-close]').forEach(b=>b.addEventListener('click',()=>modal?.classList.remove('show')));
 $('#modal-confirm')?.addEventListener('click',()=>{modal?.classList.remove('show');notify(`Démo : suppression de « ${pendingTitle} » non enregistrée.`)});
 modal?.addEventListener('click',e=>{if(e.target===modal)modal.classList.remove('show')});
 $$('[data-demo]').forEach(b=>b.addEventListener('click',e=>{e.preventDefault();notify('Maquette : cette action devra être reliée à votre contrôleur MVC et à la base de données.')}));
 $$('[data-toggle-status]').forEach(b=>b.addEventListener('click',()=>{let s=b.dataset.toggleStatus;let next=s==='Actif'?'Désactivé':'Actif';b.dataset.toggleStatus=next;b.textContent=next==='Actif'?'Désactiver':'Activer';b.closest('tr')?.querySelector('[data-status-badge]')?.replaceChildren(document.createTextNode(next));notify(`État modifié localement : ${next}.`)}));
 $$('form[data-demo-form]').forEach(form=>form.addEventListener('submit',e=>{e.preventDefault();if(form.reportValidity())notify('Formulaire validé en démonstration (aucune donnée enregistrée).')}));
 $$('[data-reset-form]').forEach(b=>b.addEventListener('click',()=>b.closest('form')?.reset()));
})();
