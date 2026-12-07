<?php
declare(strict_types=1);
/** Mêmes contrôles côté serveur pour les formulaires FO et BO. */
final class ParcelleInput
{
    public static function validate(string $table, array $input): array
    {
        if (!in_array($table, ['parcelles', 'cultures'], true)) {
            throw new DomainException('Type d’entité inconnu.');
        }
        $values = [
            'nom' => InputValidator::text($input['nom'] ?? '', 'Nom', 100),
            'superficie' => InputValidator::decimal($input['superficie'] ?? '', 'Superficie', false, 6, 999999.99),
        ];
        if ($table === 'parcelles') {
            $values['localisation'] = InputValidator::text($input['localisation'] ?? '', 'Localisation', 150);
        } else {
            $values['parcelle_id'] = InputValidator::integer((string)($input['parcelle_id'] ?? ''), 'Parcelle');
            $values['plantation'] = InputValidator::date($input['plantation'] ?? '', 'Date de plantation');
        }
        return $values;
    }
}
