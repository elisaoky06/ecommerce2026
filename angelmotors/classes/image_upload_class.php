<?php
/**
 * Safe image uploads for the admin.
 *
 * - Only JPEG, PNG and WebP, detected from the file contents (not the name)
 * - Max 5 MB, must decode as a real image
 * - Stored under uploads/ with a random name, so users can't choose or overwrite file names
 *   (or in the database, table am_media, when the server won't let PHP write to uploads/)
 * - uploads/.htaccess blocks script execution in that folder
 */

declare(strict_types=1);

final class ImageUpload
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * Store one uploaded file. Returns the path relative to the project root.
     * @throws RuntimeException with a message safe to show the admin
     */
    public static function store(array $file, string $folder = 'uploads/products'): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('That photo is too big. Please use a smaller photo.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('The image could not be uploaded. Please try again.');
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            throw new RuntimeException('Images must be 5 MB or smaller.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!isset(self::TYPES[$mime]) || @getimagesize((string) $file['tmp_name']) === false) {
            throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
        }

        // Normal case: save into uploads/<folder>. If the server won't let the site write
        // there (school server), keep the photo in the database instead. Both just work.
        $dir = APP_ROOT . '/' . trim($folder, '/');
        if ((is_dir($dir) || @mkdir($dir, 0775, true)) && is_writable($dir)) {
            $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . self::TYPES[$mime];
            if (@move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
                return trim($folder, '/') . '/' . $name;
            }
        }
        try {
            return Media::store((string) $file['tmp_name'], $mime);
        } catch (Throwable $e) {
            error_log('Photo save failed: ' . $e->getMessage()); // details stay in the log, not on screen
            throw new RuntimeException('The photo could not be saved. Please try again.');
        }
    }

    /** $_FILES['images'] with multiple files -> list of single-file arrays. */
    public static function normalise(array $files): array
    {
        if (!is_array($files['name'] ?? null)) {
            return [$files];
        }
        $out = [];
        foreach ($files['name'] as $i => $name) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = [
                'name' => $name, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i], 'size' => $files['size'][$i],
            ];
        }
        return $out;
    }

    /** Delete a stored file, only if it really lives inside uploads/. */
    public static function delete(string $relativePath): void
    {
        if (Media::isMediaPath($relativePath)) {
            Media::delete($relativePath);
            return;
        }
        $uploads = realpath(APP_ROOT . '/uploads');
        $file = realpath(APP_ROOT . '/' . $relativePath);
        if ($uploads && $file && str_starts_with($file, $uploads . DIRECTORY_SEPARATOR) && is_file($file)) {
            @unlink($file);
        }
    }
}
