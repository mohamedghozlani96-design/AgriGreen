/* AgriGreen — Back Office Budget & statistiques des dépenses.
 * Graphiques SVG sans dépendance (la CSP n'autorise que les scripts de ce site) + validation du formulaire de budget.
 * La validation serveur (BudgetRules.php / InputValidator.php) reste obligatoire.
 */
(function () {
  'use strict';
  if (typeof document === 'undefined') return;

  const NS = 'http://www.w3.org/2000/svg';
  const COLORS = ['#14803d', '#8ddc39', '#f5b63d', '#5ecbe8', '#8264e6', '#e0592a', '#103c31', '#c0a96b', '#e86fa3'];
  const OTHER_COLOR = '#9fb3aa';
  const fmt = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const money = v => fmt.format(v) + ' DT';

  const el = (name, attrs, text) => {
    const node = document.createElementNS(NS, name);
    for (const key in attrs || {}) node.setAttribute(key, attrs[key]);
    if (text != null) node.textContent = text;
    return node;
  };
  const html = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text != null) node.textContent = text;
    return node;
  };

  const readData = () => {
    const node = document.getElementById('budget-data');
    if (!node) return null;
    try { return JSON.parse(node.textContent); } catch (error) { return null; }
  };

  const niceMax = value => {
    if (!(value > 0)) return 100;
    const pow = Math.pow(10, Math.floor(Math.log10(value)));
    const step = [1, 2, 2.5, 5, 10].find(s => s * pow >= value) || 10;
    return step * pow;
  };

  /* ---------- Tooltip partagé ---------- */
  const makeTooltip = container => {
    const tip = html('div', 'bd-tooltip');
    tip.setAttribute('role', 'status');
    tip.hidden = true;
    container.appendChild(tip);
    return {
      show(lines, x, y) {
        tip.replaceChildren(...lines.map((line, i) => html(i === 0 ? 'strong' : 'span', '', line)));
        tip.hidden = false;
        const maxX = container.clientWidth - tip.offsetWidth - 4;
        tip.style.left = Math.max(4, Math.min(x - tip.offsetWidth / 2, maxX)) + 'px';
        tip.style.top = Math.max(0, y - tip.offsetHeight - 10) + 'px';
      },
      hide() { tip.hidden = true; }
    };
  };

  const emptyState = (container, message) => {
    container.replaceChildren(html('p', 'bd-empty', message));
  };

  /* ---------- Histogramme : évolution mensuelle ---------- */
  const renderBars = (container, data) => {
    const points = data.evolution || [];
    const hasData = points.some(p => p.total > 0 || p.budget);
    if (!points.length || !hasData) {
      emptyState(container, 'Aucune dépense enregistrée sur les 12 derniers mois.');
      return;
    }
    const width = Math.max(280, container.clientWidth || 600);
    const height = Math.round(Math.min(340, Math.max(230, width * 0.5)));
    const m = { l: width < 420 ? 46 : 62, r: 10, t: 14, b: 38 };
    const innerW = width - m.l - m.r;
    const innerH = height - m.t - m.b;
    const top = niceMax(Math.max(...points.map(p => Math.max(p.total, p.budget || 0))));
    const y = v => m.t + innerH - (v / top) * innerH;
    const slot = innerW / points.length;
    const barW = Math.max(6, Math.min(40, slot * 0.62));
    const labelEvery = slot < 34 ? 2 : 1;

    const svg = el('svg', { viewBox: '0 0 ' + width + ' ' + height, width: width, height: height, class: 'bd-svg' });
    for (let i = 0; i <= 4; i++) {
      const value = (top / 4) * i;
      const yy = y(value);
      svg.appendChild(el('line', { x1: m.l, x2: width - m.r, y1: yy, y2: yy, class: 'bd-grid' }));
      svg.appendChild(el('text', { x: m.l - 8, y: yy + 4, class: 'bd-axis', 'text-anchor': 'end' },
        new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(value)));
    }
    container.replaceChildren(svg);
    const tooltip = makeTooltip(container);

    points.forEach((p, i) => {
      const cx = m.l + slot * i + slot / 2;
      const selected = p.key === data.selectedKey;
      const barH = Math.max(p.total > 0 ? 2 : 0, innerH - (y(p.total) - m.t));
      const group = el('g', { class: 'bd-bar-group', tabindex: 0, role: 'img',
        'aria-label': p.full + ' : ' + money(p.total) + (p.budget ? ', budget ' + money(p.budget) : '') });
      group.appendChild(el('rect', { x: cx - slot / 2, y: m.t, width: slot, height: innerH, class: 'bd-hit' }));
      group.appendChild(el('rect', {
        x: cx - barW / 2, y: m.t + innerH - barH, width: barW, height: barH, rx: 4,
        class: 'bd-bar' + (selected ? ' is-selected' : '') + (p.budget && p.total > p.budget ? ' is-over' : '')
      }));
      if (p.budget) {
        group.appendChild(el('line', { x1: cx - slot * 0.42, x2: cx + slot * 0.42, y1: y(p.budget), y2: y(p.budget), class: 'bd-budget-line' }));
      }
      if (i % labelEvery === (labelEvery === 2 ? (points.length - 1) % 2 : 0)) {
        svg.appendChild(el('text', { x: cx, y: height - 14, class: 'bd-axis' + (selected ? ' is-selected' : ''), 'text-anchor': 'middle' }, p.label));
      }
      const show = () => tooltip.show(
        [p.full, 'Dépenses : ' + money(p.total), p.budget ? 'Budget : ' + money(p.budget) : 'Aucun budget défini'],
        cx, y(Math.max(p.total, p.budget || 0)));
      group.addEventListener('mouseenter', show);
      group.addEventListener('focus', show);
      group.addEventListener('mouseleave', tooltip.hide);
      group.addEventListener('blur', tooltip.hide);
      svg.appendChild(group);
    });
  };

  /* ---------- Anneau : répartition par catégorie ---------- */
  const groupCategories = categories => {
    const sorted = categories.filter(c => c.total > 0);
    if (sorted.length <= COLORS.length) return sorted.map((c, i) => Object.assign({ color: COLORS[i] }, c));
    const head = sorted.slice(0, COLORS.length - 1).map((c, i) => Object.assign({ color: COLORS[i] }, c));
    const rest = sorted.slice(COLORS.length - 1);
    const total = rest.reduce((sum, c) => sum + c.total, 0);
    const all = sorted.reduce((sum, c) => sum + c.total, 0);
    head.push({ label: 'Autres (' + rest.length + ')', total: total, percent: Math.round(total * 1000 / all) / 10, color: OTHER_COLOR });
    return head;
  };

  const arcPath = (cx, cy, r, start, end) => {
    const p = a => [cx + r * Math.cos(a), cy + r * Math.sin(a)];
    const [x1, y1] = p(start);
    const [x2, y2] = p(end);
    return 'M' + x1 + ' ' + y1 + ' A' + r + ' ' + r + ' 0 ' + (end - start > Math.PI ? 1 : 0) + ' 1 ' + x2 + ' ' + y2;
  };

  const renderDoughnut = (container, data) => {
    const items = groupCategories(data.categories || []);
    const total = items.reduce((sum, c) => sum + c.total, 0);
    if (!items.length || total <= 0) {
      emptyState(container, data.scope === 'total'
        ? 'Aucune dépense enregistrée.'
        : 'Aucune dépense enregistrée pour ce mois.');
      return;
    }
    const size = 220;
    const c = size / 2;
    const radius = 78;
    const stroke = 34;
    const svg = el('svg', { viewBox: '0 0 ' + size + ' ' + size, class: 'bd-svg bd-doughnut' });
    const wrap = html('div', 'bd-doughnut-wrap');
    const legend = html('ul', 'bd-legend');
    wrap.append(svg, legend);
    container.replaceChildren(wrap);
    const tooltip = makeTooltip(container);

    const centerValue = el('text', { x: c, y: c - 2, class: 'bd-center-value', 'text-anchor': 'middle' }, money(total));
    const centerLabel = el('text', { x: c, y: c + 18, class: 'bd-center-label', 'text-anchor': 'middle' }, 'Total');

    const segments = [];
    let angle = -Math.PI / 2;
    items.forEach(item => {
      const share = item.total / total;
      const sweep = share * Math.PI * 2;
      let node;
      if (items.length === 1) {
        node = el('circle', { cx: c, cy: c, r: radius, fill: 'none' });
      } else {
        // Léger espace entre segments ; arc minimal pour rester visible.
        const gap = Math.min(0.02, sweep * 0.2);
        node = el('path', { d: arcPath(c, c, radius, angle + gap / 2, angle + sweep - gap / 2), fill: 'none' });
      }
      node.setAttribute('stroke', item.color);
      node.setAttribute('stroke-width', stroke);
      node.setAttribute('class', 'bd-seg');
      node.setAttribute('tabindex', '0');
      node.setAttribute('role', 'img');
      node.setAttribute('aria-label', item.label + ' : ' + money(item.total) + ' (' + (share * 100).toFixed(1).replace('.', ',') + ' %)');
      svg.appendChild(node);

      const li = html('li', 'bd-legend-item');
      li.tabIndex = 0;
      const dot = html('span', 'bd-dot');
      dot.style.background = item.color;
      li.append(dot, html('span', 'bd-legend-label', item.label),
        html('span', 'bd-legend-value', money(item.total) + ' · ' + (share * 100).toFixed(1).replace('.', ',') + ' %'));
      legend.appendChild(li);

      const mid = angle + sweep / 2;
      const activate = () => {
        segments.forEach(s => s.node.classList.toggle('is-dim', s.node !== node));
        centerValue.textContent = money(item.total);
        centerLabel.textContent = item.label.length > 18 ? item.label.slice(0, 17) + '…' : item.label;
        const sr = svg.getBoundingClientRect();
        const cr = container.getBoundingClientRect();
        const scale = sr.width / size;
        tooltip.show([item.label, money(item.total), (share * 100).toFixed(1).replace('.', ',') + ' % du total'],
          sr.left - cr.left + (c + (radius + stroke / 2) * Math.cos(mid)) * scale,
          sr.top - cr.top + (c + (radius + stroke / 2) * Math.sin(mid)) * scale);
      };
      const reset = () => {
        segments.forEach(s => s.node.classList.remove('is-dim'));
        centerValue.textContent = money(total);
        centerLabel.textContent = 'Total';
        tooltip.hide();
      };
      [node, li].forEach(target => {
        target.addEventListener('mouseenter', activate);
        target.addEventListener('focus', activate);
        target.addEventListener('mouseleave', reset);
        target.addEventListener('blur', reset);
      });
      segments.push({ node: node });
      angle += sweep;
    });
    svg.append(centerValue, centerLabel);
  };

  /* ---------- Formulaire de budget : validation côté client ---------- */
  const errorNode = field => {
    let node = field.nextElementSibling;
    if (!node || !node.classList.contains('validation-error')) {
      node = html('small', 'validation-error');
      node.setAttribute('role', 'alert');
      field.insertAdjacentElement('afterend', node);
    }
    return node;
  };
  const setError = (field, message) => {
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    errorNode(field).textContent = message;
    return !message;
  };
  const toNumber = (raw, maxIntDigits) => {
    const value = String(raw).trim().replace(',', '.');
    if (!new RegExp('^\\d{1,' + maxIntDigits + '}(?:\\.\\d{1,2})?$').test(value)) return NaN;
    return Number(value);
  };

  const validateBudgetForm = form => {
    const f = name => form.elements.namedItem(name);
    let first = null;
    const fail = (field, message) => { setError(field, message); if (!first) first = field; };

    const month = f('mois');
    if (!/^(?:[1-9]|1[0-2])$/.test(month.value)) fail(month, 'Mois invalide.'); else setError(month, '');

    const year = f('annee');
    const min = Number(year.min) || 2000;
    const max = Number(year.max) || 2100;
    if (!/^\d{4}$/.test(year.value.trim()) || Number(year.value) < min || Number(year.value) > max) {
      fail(year, 'Année : entre ' + min + ' et ' + max + '.');
    } else setError(year, '');

    const amount = f('montant');
    const amountValue = toNumber(amount.value, 9);
    if (!(amountValue > 0)) fail(amount, 'Budget : nombre strictement positif (2 décimales maximum).');
    else setError(amount, '');

    const alert = f('seuil_alerte');
    const critical = f('seuil_critique');
    const a = toNumber(alert.value || '70', 3);
    const c = toNumber(critical.value || '90', 3);
    if (!(a > 0 && a <= 100)) fail(alert, 'Seuil d’alerte : entre 0 (exclu) et 100.'); else setError(alert, '');
    if (!(c > 0 && c <= 100)) fail(critical, 'Seuil critique : entre 0 (exclu) et 100.'); else setError(critical, '');
    if (a > 0 && c > 0 && a >= c) fail(alert, 'Le seuil d’alerte doit être inférieur au seuil critique.');

    if (first) first.focus();
    return !first;
  };

  const initForm = () => {
    const form = document.querySelector('form[data-budget-form]');
    if (!form) return;
    form.addEventListener('submit', event => { if (!validateBudgetForm(form)) event.preventDefault(); });
    form.querySelectorAll('input').forEach(field => field.addEventListener('input', () => {
      if (field.getAttribute('aria-invalid') === 'true') setError(field, '');
    }));
  };

  /* ---------- Démarrage ---------- */
  const draw = data => {
    const bars = document.getElementById('chart-evolution');
    const doughnut = document.getElementById('chart-categories');
    if (bars) renderBars(bars, data);
    if (doughnut) renderDoughnut(doughnut, data);
  };

  const init = () => {
    initForm();
    const data = readData();
    if (!data) {
      document.querySelectorAll('.bd-loading').forEach(node => { node.textContent = 'Graphiques indisponibles.'; });
      return;
    }
    draw(data);
    let lastWidth = (document.getElementById('chart-evolution') || {}).clientWidth || 0;
    let timer = null;
    window.addEventListener('resize', () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        const width = (document.getElementById('chart-evolution') || {}).clientWidth || 0;
        if (Math.abs(width - lastWidth) > 8) { lastWidth = width; draw(data); }
      }, 150);
    });
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
