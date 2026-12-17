<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Uploaded 3D scans (.glb) of real parts, for the optional rotate view.
 */

declare(strict_types=1);

final class PartModel
{
    private const MAX_BYTES = 20 * 1024 * 1024;

    /**
     * Save an uploaded .glb (binary glTF 2.0) file. Returns the path relative to the project root.
     * @throws RuntimeException with a message safe to show the admin
     */
    public static function store(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('The model is larger than the server allows. Try a smaller .glb (under 20 MB).');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('The model could not be uploaded. Please try again.');
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            throw new RuntimeException('3D models must be 20 MB or smaller.');
        }
        // A binary glTF starts with the bytes "glTF" followed by version 2.
        $head = (string) file_get_contents((string) $file['tmp_name'], false, null, 0, 8);
        if (strlen($head) < 8 || substr($head, 0, 4) !== 'glTF' || unpack('V', substr($head, 4, 4))[1] !== 2) {
            throw new RuntimeException('Only .glb files (binary glTF 2.0) are allowed. Export or convert your model to .glb.');
        }
        $dir = APP_ROOT . '/uploads/models';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Upload folder is not writable.');
        }
        $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.glb';
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Could not save the model.');
        }
        return 'uploads/models/' . $name;
    }
}
