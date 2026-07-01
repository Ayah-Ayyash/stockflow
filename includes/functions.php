<?php
declare(strict_types=1);

function handle_product_image_upload(?array $file, ?string $oldFilename = null): array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['filename' => $oldFilename, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['filename' => $oldFilename, 'error' => 'حدث خطأ أثناء رفع الصورة.'];
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['filename' => $oldFilename, 'error' => 'حجم الصورة يجب ألا يتجاوز 2 ميغابايت.'];
    }

    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        return ['filename' => $oldFilename, 'error' => 'ملف الصورة غير صالح.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['filename' => $oldFilename, 'error' => 'يسمح فقط بصور JPG وPNG وWEBP.'];
    }

    $directory = APP_ROOT . '/uploads/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        return ['filename' => $oldFilename, 'error' => 'تعذر إنشاء مجلد الصور.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $target = $directory . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['filename' => $oldFilename, 'error' => 'تعذر حفظ الصورة على الخادم.'];
    }

    if ($oldFilename !== null && $oldFilename !== '') {
        delete_product_image($oldFilename);
    }

    return ['filename' => $filename, 'error' => null];
}

function delete_product_image(?string $filename): void
{
    if ($filename === null || $filename === '' || str_contains($filename, '..')) {
        return;
    }

    $path = APP_ROOT . '/uploads/products/' . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}

function product_image_url(?string $filename): string
{
    if ($filename !== null && $filename !== '' && !str_contains($filename, '..')) {
        $path = APP_ROOT . '/uploads/products/' . basename($filename);
        if (is_file($path)) {
            return url('uploads/products/' . rawurlencode(basename($filename)));
        }
    }

    return url('assets/img/product-placeholder.svg');
}

function log_activity(PDO $pdo, ?int $userId, string $action, string $entityType, ?int $entityId, string $description): void
{
    $statement = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description)
         VALUES (:user_id, :action, :entity_type, :entity_id, :description)'
    );
    $statement->execute([
        ':user_id' => $userId,
        ':action' => $action,
        ':entity_type' => $entityType,
        ':entity_id' => $entityId,
        ':description' => $description,
    ]);
}

function category_exists(PDO $pdo, int $id): bool
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
    $statement->execute([$id]);
    return (int) $statement->fetchColumn() > 0;
}

function supplier_exists(PDO $pdo, int $id): bool
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM suppliers WHERE id = ?');
    $statement->execute([$id]);
    return (int) $statement->fetchColumn() > 0;
}
