<?php
declare(strict_types=1);

final class ParcelleImage
{
    public const TYPES = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
    public const MAX_BYTES = 5 * 1024 * 1024;

    public static function uploadLimit(): int
    {
        $setting = trim((string) ini_get('upload_max_filesize'));
        $unit = strtolower(substr($setting, -1));
        $multiplier = ['k' => 1024, 'm' => 1024 ** 2, 'g' => 1024 ** 3][$unit] ?? 1;
        $limit = (int) $setting * $multiplier;
        return $limit > 0 ? (int) min(self::MAX_BYTES, $limit) : self::MAX_BYTES;
    }

    public static function read(?array $file, string $label): ?array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new DomainException($label . ' : le fichier dépasse la taille autorisée.');
        }
        $path = $file['tmp_name'] ?? null;
        if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
            throw new DomainException($label . ' : le fichier n’a pas pu être téléversé.');
        }
        $image = @getimagesize($path);
        $mime = self::TYPES[$image[2] ?? 0] ?? null;
        if (!$mime || $image[0] < 1 || $image[1] < 1 || $image[0] * $image[1] > 25_000_000) {
            throw new DomainException($label . ' : choisissez une image JPG, PNG ou WEBP de 25 mégapixels maximum.');
        }
        $bytes = file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES) {
            throw new DomainException($label . ' : le fichier dépasse la taille autorisée.');
        }
        return ['mime' => $mime, 'bytes' => $bytes];
    }
}
