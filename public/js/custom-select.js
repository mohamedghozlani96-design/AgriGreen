/* Listes déroulantes personnalisées AgriGreen pour l'ensemble du site.
 * Amélioration progressive 100 % synchronisée avec le <select> natif, form-validation.js et parcelles.js.
 */
(function () {
  'use strict';
  if (typeof document === 'undefined') return;

  const instances = [];

  const closeAll = (except = null) => {
    for (const inst of instances) {
      if (inst !== except) inst.close();
    }
  };

  const chevronSvg = () => {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 20 20');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('ag-select-chevron');
    const path = document.createElementNS(ns, 'path');
    path.setAttribute('d', 'M5.5 7.5 10 12l4.5-4.5');
    svg.appendChild(path);
    return svg;
  };

  const checkSvg = () => {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 20 20');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('ag-select-check');
    const path = document.createElementNS(ns, 'path');
    path.setAttribute('d', 'M4.5 10.5 8.2 14l7.3-8');
    svg.appendChild(path);
    return svg;
  };

  const enhanceSelect = (select) => {
    if (select.dataset.agSelectReady === '1') return;
    if (select.multiple || select.size > 1 || select.hasAttribute('data-native-select')) return;
    select.dataset.agSelectReady = '1';

    const wrap = document.createElement('div');
    wrap.className = 'ag-select';
    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(select);
    select.classList.add('ag-select-native');
    select.tabIndex = -1;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'ag-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    if (select.disabled) trigger.disabled = true;

    const labelSpan = document.createElement('span');
    labelSpan.className = 'ag-select-value';
    trigger.appendChild(labelSpan);
    trigger.appendChild(chevronSvg());

    const menu = document.createElement('div');
    menu.className = 'ag-select-menu';
    menu.setAttribute('role', 'listbox');
    menu.hidden = true;

    wrap.appendChild(trigger);
    wrap.appendChild(menu);

    let optionButtons = [];
    let isOpen = false;

    const syncTrigger = () => {
      const selected = select.options[select.selectedIndex];
      const text = selected ? selected.textContent.trim() : '';
      labelSpan.textContent = text;
      const isPlaceholder = !selected || selected.value === '';
      trigger.classList.toggle('is-placeholder', isPlaceholder);

      optionButtons.forEach((btn, idx) => {
        const active = idx === select.selectedIndex;
        btn.classList.toggle('is-selected', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    };

    const buildOptions = () => {
      menu.innerHTML = '';
      optionButtons = [];
      Array.from(select.options).forEach((opt, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ag-select-option';
        btn.setAttribute('role', 'option');
        btn.dataset.index = String(idx);
        if (opt.value === '') btn.classList.add('is-placeholder-opt');
        if (opt.disabled) btn.disabled = true;

        const textWrap = document.createElement('span');
        textWrap.className = 'ag-select-opt-text';
        let displayText = opt.textContent.trim();
        if (opt.dataset.statut) {
          displayText = displayText
            .replace(/\s*\((Actif|Inactif)\)\s*$/i, '')
            .replace(/,\s*(Actif|Inactif)\)\s*$/i, ')');
        }
        textWrap.textContent = displayText;
        btn.appendChild(textWrap);

        const rightWrap = document.createElement('span');
        rightWrap.className = 'ag-select-opt-right';
        if (opt.dataset.statut) {
          const pill = document.createElement('span');
          pill.className = 'ag-select-pill ' + (opt.dataset.statut === 'Actif' ? 'is-active' : 'is-inactive');
          pill.textContent = opt.dataset.statut;
          rightWrap.appendChild(pill);
        }
        rightWrap.appendChild(checkSvg());
        btn.appendChild(rightWrap);

        btn.addEventListener('click', (event) => {
          event.preventDefault();
          event.stopPropagation();
          if (opt.disabled) return;
          select.selectedIndex = idx;
          select.dispatchEvent(new Event('input', { bubbles: true }));
          select.dispatchEvent(new Event('change', { bubbles: true }));
          syncTrigger();
          inst.close();
          trigger.focus();
        });

        menu.appendChild(btn);
        optionButtons.push(btn);
      });
      syncTrigger();
    };

    const open = () => {
      if (isOpen || select.disabled) return;
      closeAll(inst);
      isOpen = true;
      wrap.classList.add('is-open');
      menu.hidden = false;
      trigger.setAttribute('aria-expanded', 'true');
      const current = optionButtons[select.selectedIndex] || optionButtons[0];
      if (current) current.scrollIntoView({ block: 'nearest' });
    };

    const close = () => {
      if (!isOpen) return;
      isOpen = false;
      wrap.classList.remove('is-open');
      menu.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
    };

    const moveSelection = (delta) => {
      const len = select.options.length;
      if (!len) return;
      const next = Math.max(0, Math.min(len - 1, select.selectedIndex + delta));
      if (next !== select.selectedIndex && !select.options[next].disabled) {
        select.selectedIndex = next;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        syncTrigger();
        const activeBtn = optionButtons[next];
        if (activeBtn && isOpen) activeBtn.scrollIntoView({ block: 'nearest' });
      }
    };

    const inst = { open, close };
    instances.push(inst);

    trigger.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      if (isOpen) close();
      else open();
    });

    trigger.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (!isOpen) open();
        else moveSelection(1);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (!isOpen) open();
        else moveSelection(-1);
      } else if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (isOpen) close();
        else open();
      } else if (event.key === 'Escape') {
        if (isOpen) {
          event.preventDefault();
          close();
        }
      }
    });

    select.addEventListener('focus', () => trigger.focus());
    select.addEventListener('change', syncTrigger);

    const parentLabel = select.closest('label');
    if (parentLabel) {
      parentLabel.addEventListener('click', (event) => {
        if (wrap.contains(event.target)) return;
        event.preventDefault();
        trigger.focus();
        open();
      });
    }

    buildOptions();
  };

  const init = () => {
    document.querySelectorAll('select').forEach(enhanceSelect);
  };

  document.addEventListener('click', (event) => {
    if (!event.target.closest('.ag-select')) closeAll();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeAll();
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
