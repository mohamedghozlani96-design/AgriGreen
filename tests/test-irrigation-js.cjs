// Tests JS dédiés au module Irrigation (règles métiers partagées avec IrrigationRules.php).
const assert = require('node:assert/strict');
const v = require('../public/js/validation-rules.js');

let passed = 0;
const test = (condition, label) => {
  assert.equal(condition, true, label);
  passed++;
};

test(v.isDateNotFuture('2026-11-20', '2026-12-01'), 'date passée acceptée');
test(v.isDateNotFuture('2026-12-01', '2026-12-01'), 'date du jour acceptée');
test(!v.isDateNotFuture('2026-12-02', '2026-12-01'), 'date future refusée');
test(!v.isDateNotFuture('2026-02-30', '2026-12-01'), 'date impossible refusée');

test(v.isCoherentIrrigationFlow('25.50', '30'), 'débit normal accepté');
test(v.isCoherentIrrigationFlow('50', '1'), 'débit limite 50 m³/min accepté');
test(!v.isCoherentIrrigationFlow('50.01', '1'), 'débit > 50 m³/min refusé');
test(!v.isCoherentIrrigationFlow('0', '10'), 'quantité nulle refusée');
test(!v.isCoherentIrrigationFlow('10', '0'), 'durée nulle refusée');

test(
  v.check('date_arrosage', '2026-12-10', { required: true, type: 'date', today: '2026-12-01' }) !== '',
  'check() refuse une date d’arrosage future'
);
test(
  v.check('date_arrosage', '2026-11-30', { required: true, type: 'date', today: '2026-12-01' }) === '',
  'check() accepte une date d’arrosage passée'
);
test(
  v.check('frequence', '366', { required: true }) !== '',
  'check() refuse une fréquence > 365 jours'
);

console.log(`OK : ${passed} tests JS Irrigation.`);
