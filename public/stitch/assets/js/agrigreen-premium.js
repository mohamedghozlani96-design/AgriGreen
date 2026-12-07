/* AgriGreen Stitch premium enhancements. Public homepage. */
(() => {
 'use strict';
 const $ = (sel, root=document) => root.querySelector(sel);
 const $$ = (sel, root=document) => [...root.querySelectorAll(sel)];
 const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 $$('[data-reset-search]').forEach(button => button.addEventListener('click', () => {
   const kind = button.dataset.resetSearch;
   for (const [attribute, event] of [['search', 'input'], ['category', 'change']]) {
     const field = $(`[data-${attribute}="${kind}"]`);
     if (field) { field.value = ''; field.dispatchEvent(new Event(event)); }
   }
 }));
 const overlay = $('#overlay');
 const overlayBody = $('#modal');
 const menu = $('#menu');
 let lastFocus = null, currentSlide = 0, slideTimer = null;
 const photoRoot = new URL('../images/', document.currentScript.src).href;
 const slides = [
   'Vallée agricole et oliveraie ensoleillée.png',
   'Ferme méditerranéenne irriguée sous le soleil.png',
   'Gestion des résidus agricoles à l’oliveraie.png'
 ];
 const photo = $('#photo');

 function escapeHtml(value) {return String(value).replace(/[&<>"']/g, ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));}
 function showToast(text) {const toast=$('#toast');toast.textContent=text;toast.hidden=false;clearTimeout(showToast.timeout);showToast.timeout=setTimeout(()=>toast.hidden=true,4000);}
 function openPanel(markup) {
   lastFocus=document.activeElement;
   overlayBody.innerHTML=markup;
   overlay.hidden=false;
   document.body.style.overflow='hidden';
   $('.closebtn',overlay).focus();
 }
 function closePanel() { if (overlay.hidden) return; overlay.hidden=true;overlayBody.innerHTML='';document.body.style.overflow='';lastFocus?.focus?.(); }
 $$('[data-close-overlay]').forEach(el=>el.addEventListener('click',closePanel));
 document.addEventListener('click', e => {
   if (e.target.closest('.closebtn, [data-close-overlay]')) {
     closePanel();
   }
 });
 document.addEventListener('keydown', e => {
   if(e.key==='Escape'){ closePanel(); if(!menu.hidden) closeMenu(); }
   if(e.key==='Tab' && !overlay.hidden) {const focusables=$$('button,a[href],input,select,textarea,[tabindex]:not([tabindex="-1"])',overlay).filter(el=>!el.disabled); if(!focusables.length)return; const first=focusables[0], last=focusables[focusables.length-1]; if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus()}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus()}}
 });
 function closeMenu() {
   menu.hidden = true;
   const toggle = $('#toggle');
   toggle.setAttribute('aria-expanded', 'false');
   toggle.focus();
 }
 $$('a', menu).forEach(link => link.addEventListener('click', closeMenu));
 $('#toggle')?.addEventListener('click',()=>{menu.hidden=!menu.hidden;$('#toggle').setAttribute('aria-expanded',String(!menu.hidden))});

 function authPanel(mode) {
   window.location.assign('index.php?page=' + encodeURIComponent(mode));
 }
 document.addEventListener('click',e=>{
  const info=e.target.closest('a[data-info]');
  if(info){e.preventDefault();openPanel(`<span class="overlay-eyebrow">Informations</span><h2 id="overlay-title">AgriGreen</h2><p>${escapeHtml(info.dataset.info)}</p><div class="overlay-actions"><button class="overlay-secondary" data-close-overlay>Fermer</button></div>`);$('[data-close-overlay]',overlayBody)?.addEventListener('click',closePanel)}
 });
 // Module cards advertise the private workspace rather than pretending to have functional management screens.
 $$('.modcard').forEach(card=>{
   const trigger=()=>openPanel(`<span class="overlay-eyebrow">Module privé • Accès agriculteur</span><h2 id="overlay-title">${escapeHtml(card.dataset.module)}</h2><p>Ce module fait partie de l’espace personnel des agriculteurs. Connectez-vous pour y accéder.</p><div class="overlay-actions"><button class="overlay-primary" type="button" id="from-module-login">Se connecter</button><button class="overlay-secondary" type="button" id="from-module-signup">S'inscrire</button></div>`);
   card.addEventListener('click',trigger);
   card.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();trigger()}});
 });
 document.addEventListener('click',e=>{
   if(e.target.closest('#from-module-login'))authPanel('connexion');
   if(e.target.closest('#from-module-signup'))authPanel('inscription');
 });

 // Public card details, using only data present on the supplied Stitch design.
 $$('[data-filter-grid]').forEach(grid=>{
   const kind=grid.dataset.filterGrid;
   const cards=$$('.listcard',grid);
   const search=$(`[data-search="${kind}"]`);
   const category=$(`[data-category="${kind}"]`);
   const result=$(`[data-count="${kind}"]`);
   const empty=$(`[data-empty="${kind}"]`);
   const normalize=s=>String(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
   function refresh(){const q=normalize(search.value.trim()),v=normalize(category.value);let visible=0;
     cards.forEach(card=>{const text=normalize(card.dataset.title),matches=(!q||text.includes(q))&&(!v||text.includes(v));card.hidden=!matches;if(matches)visible++});
     const countEl = result?.querySelector('.countval');
     const label = kind==='annonces' ? (visible===1?'1 annonce active':(visible+' annonces actives')) : (visible===1?'1 fiche disponible':(visible+' fiches disponibles'));
     if(countEl) { countEl.textContent=label; } else if(result) { result.textContent=label; }
     const dot = result?.querySelector('.dot');
     if(dot) { dot.style.background = visible>0 ? '#10b981' : '#e11d48'; }
     if(empty) empty.hidden=visible!==0;
   }
   search?.addEventListener('input',refresh);category?.addEventListener('change',refresh);
   cards.forEach(card=>{
      const open=()=>{
        const title=$('h3',card)?.textContent?.trim()||'AgriGreen';
        const image=$('img',card)?.getAttribute('src')||'';
        const text=card.innerText.replace(title,'').replace(/\s+/g,' ').trim();
        const isAd=kind==='annonces';
        openPanel(`<img class="overlay-photo" src="${escapeHtml(image)}" alt="Photo agricole de ${escapeHtml(title)}"/><span class="overlay-eyebrow">${isAd?'Annonce agricole • Exemple':'Conseil écologique • Aperçu'}</span><h2 id="overlay-title">${escapeHtml(title)}</h2><p class="overlay-subtitle">${escapeHtml(text.slice(0,240))}</p><p>${isAd?'Les annonces sont consultables librement. Pour envoyer une demande, un compte agriculteur sera nécessaire.':'Les conseils écologiques sont consultables publiquement. Cette fiche constitue un aperçu de démonstration.'}</p><div class="overlay-actions">${isAd?'<button class="overlay-primary" data-request-signup>S’inscrire pour envoyer une demande</button>':''}<button class="overlay-secondary" data-close-overlay>Fermer</button></div>`);
        $('[data-close-overlay]',overlayBody)?.addEventListener('click',closePanel);
      };
      card.addEventListener('click',e=>{if(e.target.closest('a'))e.preventDefault();open()});
      card.addEventListener('keydown',e=>{if(e.target===card&&(e.key==='Enter'||e.key===' ')){e.preventDefault();open()}})
   })
 });
 document.addEventListener('click',e=>{if(e.target.closest('[data-request-signup]'))authPanel('inscription')});

 // Custom styled dropdowns for select[data-category] - single instance per filter
 $$('.selectinput').forEach(container => {
   const select = $('select', container);
   if (!select || container.querySelector('.custom-select-wrapper')) return;
   
   // Hide native select visually
   select.style.position = 'absolute';
   select.style.opacity = '0';
   select.style.pointerEvents = 'none';
   select.style.width = '1px';
   select.style.height = '1px';
   
   const wrapper = document.createElement('div');
   wrapper.className = 'custom-select-wrapper';
   
   const trigger = document.createElement('button');
   trigger.type = 'button';
   trigger.className = 'custom-select-trigger';
   trigger.setAttribute('aria-haspopup', 'listbox');
   trigger.setAttribute('aria-expanded', 'false');
   
   const labelSpan = document.createElement('span');
   labelSpan.className = 'custom-select-label';
   labelSpan.textContent = select.options[select.selectedIndex]?.textContent || 'Sélectionner';
   
   const icon = document.createElement('span');
   icon.className = 'material-symbols-outlined custom-select-chevron';
   icon.textContent = 'expand_more';
   
   trigger.appendChild(labelSpan);
   trigger.appendChild(icon);
   
   const dropdown = document.createElement('div');
   dropdown.className = 'custom-select-dropdown';
   dropdown.setAttribute('role', 'listbox');
   
   Array.from(select.options).forEach((opt, idx) => {
     const item = document.createElement('div');
     item.className = 'custom-select-option' + (idx === select.selectedIndex ? ' is-selected' : '');
     item.setAttribute('role', 'option');
     item.setAttribute('aria-selected', idx === select.selectedIndex ? 'true' : 'false');
     item.dataset.value = opt.value;
     
     const text = document.createElement('span');
     text.textContent = opt.textContent;
     
     const check = document.createElement('span');
     check.className = 'material-symbols-outlined option-check';
     check.textContent = 'check';
     
     item.appendChild(text);
     item.appendChild(check);
     
     item.addEventListener('click', (e) => {
       e.stopPropagation();
       select.value = opt.value;
       labelSpan.textContent = opt.textContent;
       $$('.custom-select-option', dropdown).forEach(o => {
         o.classList.remove('is-selected');
         o.setAttribute('aria-selected', 'false');
       });
       item.classList.add('is-selected');
       item.setAttribute('aria-selected', 'true');
       wrapper.classList.remove('is-open');
       trigger.setAttribute('aria-expanded', 'false');
       select.dispatchEvent(new Event('change'));
     });
     
     dropdown.appendChild(item);
   });
   
   trigger.addEventListener('click', (e) => {
     e.stopPropagation();
     const isOpen = wrapper.classList.toggle('is-open');
     trigger.setAttribute('aria-expanded', String(isOpen));
     $$('.custom-select-wrapper').forEach(w => {
       if (w !== wrapper) {
         w.classList.remove('is-open');
         w.querySelector('.custom-select-trigger')?.setAttribute('aria-expanded', 'false');
       }
     });
   });
   
   select.addEventListener('change', () => {
     labelSpan.textContent = select.options[select.selectedIndex]?.textContent || 'Sélectionner';
     $$('.custom-select-option', dropdown).forEach(o => {
       const isSel = o.dataset.value === select.value;
       o.classList.toggle('is-selected', isSel);
       o.setAttribute('aria-selected', String(isSel));
     });
   });
   
   wrapper.appendChild(trigger);
   wrapper.appendChild(dropdown);
   select.parentNode.insertBefore(wrapper, select.nextSibling);
 });

 document.addEventListener('click', () => {
   $$('.custom-select-wrapper').forEach(w => {
     w.classList.remove('is-open');
     w.querySelector('.custom-select-trigger')?.setAttribute('aria-expanded', 'false');
   });
 });

 // Hero photography carousel, accessible dots, manual switching and optional slow auto cycling.
 const dotButtons=$$('.slidebtn');
 function setSlide(index){if(!photo)return;currentSlide=(index+slides.length)%slides.length;photo.classList.add('is-switching');
   const update=()=>{photo.src=photoRoot+slides[currentSlide];photo.alt=['Vallée agricole et oliveraie ensoleillée en Tunisie','Ferme méditerranéenne irriguée sous le soleil en Tunisie','Gestion des résidus agricoles à l’oliveraie en Tunisie'][currentSlide];
    dotButtons.forEach((dot,i)=>{dot.classList.toggle('is-active',i===currentSlide);dot.setAttribute('aria-pressed',String(i===currentSlide))});photo.classList.remove('is-switching')};
   clearTimeout(setSlide.timeout);setSlide.timeout=setTimeout(update,reducedMotion?0:250);
 }
 dotButtons.forEach(dot=>dot.addEventListener('click',()=>{setSlide(Number(dot.dataset.slide));restartSlides()}));
 function restartSlides(){clearInterval(slideTimer);if(!reducedMotion){slideTimer=setInterval(()=>{if(!document.hidden)setSlide(currentSlide+1)},8500)}}
 restartSlides();
 // Reveal choreography, reduced motion compliant.
 const revealElements=$$('.reveal');
 if('IntersectionObserver' in window&&!reducedMotion){const io=new IntersectionObserver((entries)=>{entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('is-visible');io.unobserve(entry.target)}})},{threshold:.08,rootMargin:'0px 0px -22px 0px'});revealElements.forEach((el,i)=>{el.style.transitionDelay=((i%3)*65)+'ms';io.observe(el)})}else revealElements.forEach(el=>el.classList.add('is-visible'));
 const topButton=$('#totop'),header=$('#header');
 const onScroll=()=>{header.classList.toggle('scrolled',window.scrollY>40);topButton.classList.toggle('visible',window.scrollY>650)};
 window.addEventListener('scroll',onScroll,{passive:true});onScroll();
 topButton?.addEventListener('click',()=>window.scrollTo({top:0,behavior:reducedMotion?'auto':'smooth'}));
 // View-only public prototype. No network requests, no storing user credentials.
})();
