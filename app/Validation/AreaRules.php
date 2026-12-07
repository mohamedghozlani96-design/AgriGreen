<?php
declare(strict_types=1);
/** Règle métier avancée : surface totale des cultures actives <= surface parcelle. */
final class AreaRules
{
    public static function fits(string|float $parcelArea, string|float $occupied, string|float $requested): bool
    {
        // Les colonnes DECIMAL ont deux chiffres après la virgule. Conversion en centi-hectares.
        $toCenti = static fn(string|float $number): int => (int)round((float)$number * 100);
        return $toCenti($requested) > 0
            && $toCenti($occupied) >= 0
            && $toCenti($occupied) + $toCenti($requested) <= $toCenti($parcelArea);
    }
}
