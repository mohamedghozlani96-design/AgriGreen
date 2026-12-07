// Suite Suivi 2 sans navigateur : contrôle de surface cumulée et validations JS.
const assert = require('node:assert/strict');
const v = require('../public/js/validation-rules.js');
let passed=0;
const test=(result,label)=>{assert.equal(result,true,label);passed++};
test(v.fitsArea(5,3,2), '5 ha = 3+2');
test(!v.fitsArea(5,3,4), '5 ha < 3+4');
test(v.fitsArea(5,3,4,3), 'édition culture 3→4 sur 5ha');
test(!v.fitsArea(5,3,6,3), 'édition 3→6 refusée');
test(v.fitsArea(5,0,5), 'culture unique 5ha');
test(!v.fitsArea(5,0,0), 'surface culture zéro');
test(!v.fitsArea(5,0,-1), 'surface négative');
test(v.fitsArea(5,4.5,0.5), 'deux décimales exactes');
test(!v.fitsArea(5,4.5,0.51), 'excès 0.01 ha');
test(v.check('superficie','-1',{required:true}) !== '', 'superficie négative JS');
test(v.check('plantation','2026-02-30',{required:true,type:'date'}) !== '', 'date impossible JS');
test(v.check('parcelle_id','0',{required:true}) !== '', 'FK invalide JS');
console.log(`OK : ${passed} tests JS du Suivi 2.`);
