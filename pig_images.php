<?php

function store_pig_image(array $file, array &$errors): ?string
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = $uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
            ? 'The pig photo is too large. Choose an image smaller than 5 MB.'
            : 'The pig photo could not be uploaded. Please try again.';
        return null;
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $size = is_uploaded_file($temporaryPath) ? filesize($temporaryPath) : false;
    if ($size === false || $size < 1) {
        $errors[] = 'Choose a valid image file to upload.';
        return null;
    }
    if ($size > 5 * 1024 * 1024) {
        $errors[] = 'The pig photo is too large. Choose an image smaller than 5 MB.';
        return null;
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    if (!is_string($mimeType) || !isset($allowedTypes[$mimeType])) {
        $errors[] = 'Upload a JPEG, PNG, or WebP photo.';
        return null;
    }

    $imageInfo = @getimagesize($temporaryPath);
    if (
        $imageInfo === false
        || ($imageInfo['mime'] ?? '') !== $mimeType
        || $imageInfo[0] < 1
        || $imageInfo[1] < 1
        || $imageInfo[0] > 6000
        || $imageInfo[1] > 6000
        || $imageInfo[0] * $imageInfo[1] > 12000000
    ) {
        $errors[] = 'The selected file is not a supported image or its dimensions are too large.';
        return null;
    }

    $storageDirectory = __DIR__ . '/storage/pigs';
    if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0750, true) && !is_dir($storageDirectory)) {
        $errors[] = 'Photo storage is unavailable. Please contact the site administrator.';
        return null;
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    if (!move_uploaded_file($temporaryPath, $storageDirectory . DIRECTORY_SEPARATOR . $fileName)) {
        $errors[] = 'The pig photo could not be saved. Please try again.';
        return null;
    }

    return $fileName;
}

function delete_pig_image(string $fileName): void
{
    if (!preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $fileName)) {
        return;
    }

    $path = __DIR__ . '/storage/pigs/' . $fileName;
    if (is_file($path) && !unlink($path)) {
        error_log('Unable to remove an unused pig photo after a listing could not be saved.');
    }
}
