<?php
declare(strict_types=1);

/** Validation explicite côté serveur, indépendante des attributs HTML et de JavaScript. */
final class InputValidator
{
    public static function post(string $key, bool $trim = true): string
    {
        $value = $_POST[$key] ?? '';
        if (!is_string($value) || str_contains($value, "\0")) {
            throw new DomainException('Valeur de formulaire invalide : ' . $key . '.');
        }
        return $trim ? trim($value) : $value;
    }

    public static function text(string $value, string $label, int $max, bool $required = true): string
    {
        $value = trim($value);
        if (($required && $value === '') || strlen($value) > $max || str_contains($value, "\0")) {
            throw new DomainException($label . ' : ' . ($required ? 'champ obligatoire, ' : '') . $max . ' octets maximum.');
        }
        return $value;
    }

    public static function email(string $value): string
    {
        $value = strtolower(trim($value));
        if (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 150) {
            throw new DomainException('Saisissez une adresse e-mail valide (150 octets maximum).');
        }
        return $value;
    }

    public static function username(string $value): string
    {
        $value = trim($value);
        if (!preg_match('/\A[a-zA-Z0-9_-]{3,50}\z/D', $value)) {
            throw new DomainException('Identifiant : 3 à 50 caractères (lettres, chiffres, tiret ou tiret bas).');
        }
        return $value;
    }

    public static function password(string $value, bool $required): string
    {
        if ($value === '' && !$required) return '';
        if (!preg_match('/\A.{8,}\z/us', $value) || strlen($value) > 72 || str_contains($value, "\0")) {
            throw new DomainException('Mot de passe : au moins 8 caractères et 72 octets maximum.');
        }
        return $value;
    }

    public static function decimal(string $value, string $label, bool $allowZero = false, int $integerDigits = 9, ?float $max = null): string
    {
        $value = str_replace(',', '.', trim($value));
        if ($integerDigits < 1 || $integerDigits > 10 ||
            !preg_match('/\A\d{1,' . $integerDigits . '}(?:\.\d{1,2})?\z/D', $value) ||
            ($allowZero ? (float)$value < 0 : (float)$value <= 0) ||
            ($max !== null && (float)$value > $max)) {
            throw new DomainException($label . ' : nombre ' . ($allowZero ? 'positif ou nul' : 'strictement positif') . ', 2 décimales maximum.');
        }
        return $value;
    }

    public static function integer(string $value, string $label, int $min = 1, int $max = 2147483647): int
    {
        $value = trim($value);
        if (!preg_match('/\A\d{1,10}\z/D', $value) || (float)$value < $min || (float)$value > $max) {
            throw new DomainException($label . ' : entier entre ' . $min . ' et ' . $max . '.');
        }
        return (int)$value;
    }

    public static function date(string $value, string $label = 'Date'): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value || (int)$date->format('Y') < 1000) {
            throw new DomainException($label . ' invalide.');
        }
        return $value;
    }

    public static function choice(string $value, array $choices, string $label = 'Choix'): string
    {
        if (!in_array($value, $choices, true)) throw new DomainException($label . ' invalide.');
        return $value;
    }
}
