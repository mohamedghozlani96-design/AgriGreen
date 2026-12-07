<?php
declare(strict_types=1);
/** Tests indépendants de MySQL pour les contrôles de saisie côté serveur. */
require dirname(__DIR__) . '/app/Validation/InputValidator.php';

$passed = 0;
function same(mixed $expected, mixed $actual, string $label): void {
    global $passed;
    if ($expected !== $actual) throw new RuntimeException($label . ': attendu ' . var_export($expected,true) . ', reçu ' . var_export($actual,true));
    $passed++;
}
function rejected(callable $callback, string $label): void {
    global $passed;
    try { $callback(); } catch (DomainException) { $passed++; return; }
    throw new RuntimeException($label . ': la saisie invalide a été acceptée.');
}

same('alice_2026',InputValidator::username('alice_2026'),'identifiant valide');
rejected(fn() => InputValidator::username('a!'),'identifiant invalide');
rejected(fn() => InputValidator::username('a'),'identifiant trop court');
same('alice@example.com',InputValidator::email(' ALICE@EXAMPLE.COM '),'e-mail normalisé');
rejected(fn() => InputValidator::email('adresse-invalide'),'e-mail invalide');
rejected(fn() => InputValidator::email(str_repeat('a',151).'@example.com'),'e-mail long');
same('passe-sure-2026', InputValidator::password('passe-sure-2026',true),'mot de passe valide');
rejected(fn() => InputValidator::password('short',true),'mot de passe court');
rejected(fn() => InputValidator::password(str_repeat('x',73),true),'mot de passe long');
same('',InputValidator::password('',false),'mot de passe mise à jour optionnel');
same('12.50', InputValidator::decimal('12,50','Montant',false,9,10000000),'virgule décimale');
same('0',InputValidator::decimal('0','Montant',true),'montant zéro');
rejected(fn() => InputValidator::decimal('0','Superficie'),'superficie zéro');
rejected(fn() => InputValidator::decimal('-1','Coût',true),'coût négatif');
rejected(fn() => InputValidator::decimal('12.123','Montant'),'3 décimales');
rejected(fn() => InputValidator::decimal('10000001','Montant',true,9,10000000),'montant maximum');
rejected(fn() => InputValidator::decimal('1000000.00','Surface',false,6,999999.99),'surface excessive');
same('999999.99',InputValidator::decimal('999999.99','Surface',false,6,999999.99),'surface maximum');
same(365,InputValidator::integer('365','Fréquence',1,365),'fréquence valide');
rejected(fn() => InputValidator::integer('366','Fréquence',1,365),'fréquence trop élevée');
rejected(fn() => InputValidator::integer('1.5','Fréquence',1,365),'entier décimal');
rejected(fn() => InputValidator::integer('-1','Identifiant'),'identifiant négatif');
rejected(fn() => InputValidator::integer('0','Identifiant'),'identifiant zéro');
same('2026-11-24',InputValidator::date('2026-11-24'),'date valide');
same('2024-02-29',InputValidator::date('2024-02-29'),'jour bissextile');
rejected(fn() => InputValidator::date('2026-02-29'),'date impossible');
rejected(fn() => InputValidator::date('2026-13-01'),'mois impossible');
rejected(fn() => InputValidator::date('24/11/2026'),'format date incorrect');
same('Publié',InputValidator::choice('Publié',['Publié','Brouillon']),'statut accepté');
rejected(fn() => InputValidator::choice('ADMIN',['Publié','Brouillon']),'statut non autorisé');
same('Sfax',InputValidator::text('  Sfax  ','Localisation',150),'texte normalisé');
rejected(fn() => InputValidator::text('   ','Nom',100),'nom vide');
rejected(fn() => InputValidator::text(str_repeat('x',101),'Nom',100),'nom long');
same('',InputValidator::text(' ','Description',250,false),'description facultative');
$_POST = ['valid'=>'ok','array'=>['evil'],'nullbyte'=>"abc\0def"];
same('ok',InputValidator::post('valid'),'champ POST valide');
rejected(fn() => InputValidator::post('array'),'tableau POST refusé');
rejected(fn() => InputValidator::post('nullbyte'),'octet nul refusé');
echo "OK : $passed contrôles PHP valides et invalides.\n";
