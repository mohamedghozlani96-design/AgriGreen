/* AgriGreen: règles de contrôle de saisie JavaScript explicites.
 * Ces vérifications facilitent la saisie ; InputValidator.php reste obligatoire côté serveur.
 */
(function (root) {
  'use strict';
  const byteLength = value => new TextEncoder().encode(value).length;
  const isPositiveId = value => /^\d{1,10}$/.test(value) && Number(value) >= 1 && Number(value) <= 2147483647;
  const realDate = value => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const [year, month, day] = value.split('-').map(Number);
    if (year < 1000) return false;
    const date = new Date(Date.UTC(year, month - 1, day));
    return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
  };
  const decimal = (value, options = {}) => {
    const n = value.replace(',', '.');
    const digits = options.digits || 9;
    if (!(new RegExp('^\\d{1,' + digits + '}(?:\\.\\d{1,2})?$')).test(n)) return false;
    const parsed = Number(n);
    if (!Number.isFinite(parsed) || (options.allowZero ? parsed < 0 : parsed <= 0)) return false;
    return options.max == null || parsed <= options.max;
  };
  // Même hypothèse métier que AreaRules.php : les cultures actives occupent leur surface.
  const fitsArea = (parcelArea, occupied, requested, currentArea = 0) => {
    const nums = [parcelArea, occupied, requested, currentArea].map(Number);
    if (!nums.every(Number.isFinite) || nums.some(n => n < 0) || nums[2] <= 0) return false;
    const [p, o, r, old] = nums.map(n => Math.round(n * 100));
    return o - old >= 0 && o - old + r <= p;
  };
  // Mêmes règles métiers que IrrigationRules.php : date non future et débit moyen cohérent (<= 50 m³/min).
  const isDateNotFuture = (value, today) => {
    if (!realDate(value)) return false;
    const ref = today || new Date().toISOString().slice(0, 10);
    return value <= ref;
  };
  const isCoherentIrrigationFlow = (quantiteEau, dureeMinutes) => {
    const qty = Number(String(quantiteEau).replace(',', '.'));
    const dur = Number(dureeMinutes);
    if (!Number.isFinite(qty) || !Number.isFinite(dur) || qty <= 0 || dur < 1) return false;
    return (qty / dur) <= 50.000001;
  };
  const check = (name, value, options = {}) => {
    const raw = String(value == null ? '' : value);
    const text = name === 'password' ? raw : raw.trim();
    const label = options.label || name || 'Champ';
    const required = !!options.required;
    if (raw.includes('\0')) return label + ' : caractères interdits.';
    if (!text) return required ? label + ' : champ obligatoire.' : '';
    const maxBytes = options.maxBytes;
    if (maxBytes && byteLength(text) > maxBytes) return label + ' : ' + maxBytes + ' octets maximum.';
    if (name === 'name' && options.kind !== 'login' && !/^[A-Za-z0-9_-]{3,50}$/.test(text))
      return 'Identifiant : 3 à 50 lettres, chiffres, tirets ou tirets bas.';
    if (name === 'email' && (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text) || byteLength(text) > 150))
      return 'Saisissez une adresse e-mail valide.';
    if (name === 'password') {
      if (byteLength(raw) > 72) return 'Mot de passe : 72 octets maximum.';
      if (options.kind !== 'login' && [...raw].length < 8) return 'Mot de passe : au moins 8 caractères.';
    }
    if (name === 'superficie' && !decimal(text, { digits: 6, max: 999999.99 }))
      return 'Superficie : nombre positif, 2 décimales maximum, 999999,99 ha maximum.';
    if (['montant', 'quantite', 'quantite_eau', 'cout'].includes(name)) {
      const allowZero = name === 'montant' || name === 'cout';
      if (!decimal(text, { allowZero, max: options.max == null ? undefined : options.max }))
        return label + ' : ' + (allowZero ? 'nombre positif ou nul' : 'nombre positif') + ', 2 décimales maximum.';
    }
    if (name === 'frequence' && (!isPositiveId(text) || Number(text) > 365))
      return 'Fréquence : entre 1 et 365 jours.';
    if (name === 'duree_minutes' && (!isPositiveId(text) || Number(text) > 100000))
      return 'Durée : entre 1 et 100000 minutes.';
    if (['parcelle_id', 'plan_id', 'equipement_id', 'annonce_id', 'id'].includes(name) && !isPositiveId(text))
      return label + ' : identifiant invalide.';
    if (options.type === 'date' || ['plantation', 'date_depense', 'date_acquisition', 'date_arrosage', 'date_maintenance'].includes(name)) {
      if (!realDate(text)) return label + ' : date invalide.';
      if (name === 'date_arrosage' && options.today && !isDateNotFuture(text, options.today)) {
        return 'Règle métier : la date d’arrosage ne peut pas être dans le futur.';
      }
    }
    if (options.choices && !options.choices.includes(raw)) return label + ' : sélection invalide.';
    return '';
  };
  const rules = { check, decimal, realDate, isPositiveId, byteLength, fitsArea, isDateNotFuture, isCoherentIrrigationFlow };
  root.AgriGreenValidation = rules;
  if (typeof module !== 'undefined' && module.exports) module.exports = rules;
})(typeof window !== 'undefined' ? window : globalThis);
