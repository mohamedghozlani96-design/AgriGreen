<?php
declare(strict_types=1);

final class ParcellePresentation
{
    public const STATUTS = [
        'parcelles' => ['production' => 'En production', 'preparation' => 'En préparation', 'jachere' => 'En jachère'],
        'cultures' => ['production' => 'En production', 'preparation' => 'En préparation', 'recoltee' => 'Récoltée'],
    ];
    public const ILLUSTRATIONS = [
        'tomate' => ['Tomate', 'public/img/cultures/tomate.webp'],
        'ble' => ['Blé', 'public/img/cultures/ble.webp'],
        'olivier' => ['Olivier', 'public/img/cultures/olivier.webp'],
        'piment' => ['Piment', 'public/img/cultures/piment.webp'],
        'laitue' => ['Laitue', 'public/img/cultures/laitue.webp'],
    ];

    public static function cropKey(string $name, bool $exact = false): ?string
    {
        foreach (self::ILLUSTRATIONS as $key => [$label]) {
            $suffix = $exact ? '$' : '(?:$|[\s-])';
            if (preg_match('/^' . preg_quote($label, '/') . $suffix . '/iu', trim($name))) {
                return $key;
            }
        }
        return null;
    }

    public static function cropName(string $choice, string $custom): string
    {
        if ($choice === 'autre') {
            return InputValidator::text($custom, 'Nom de la culture', 100);
        }
        if (!isset(self::ILLUSTRATIONS[$choice])) {
            throw new DomainException('Sélectionnez une culture ou choisissez « Autre culture ».');
        }
        return self::ILLUSTRATIONS[$choice][0];
    }

    public static function input(string $table, array $input, bool $harvestRequired = false): array
    {
        $status = InputValidator::choice($input['statut'] ?: 'production', array_keys(self::STATUTS[$table]), 'Statut');
        if ($table === 'parcelles') {
            return [
                'sol' => InputValidator::text($input['sol'], 'Type de sol', 80, false) ?: null,
                'statut' => $status,
                'description' => InputValidator::text($input['description'], 'Description', 500, false) ?: null,
            ];
        }

        if ($harvestRequired && $input['recolte'] === '') {
            throw new DomainException('Renseignez la date prévue de récolte.');
        }
        $harvest = $input['recolte'] === '' ? null : InputValidator::date($input['recolte'], 'Date prévue de récolte');
        if ($harvest !== null && $harvest < $input['plantation']) {
            throw new DomainException('La récolte prévue doit suivre la plantation.');
        }
        return [
            'recolte' => $harvest,
            'statut' => $status,
            'variete' => InputValidator::text($input['variete'], 'Variété', 100, false) ?: null,
            'notes' => InputValidator::text($input['notes'], 'Notes', 500, false) ?: null,
            'illustration' => $input['illustration'] === '' ? null : InputValidator::choice(
                $input['illustration'], array_keys(self::ILLUSTRATIONS), 'Image de culture'
            ),
        ];
    }
}
