<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post_request();

verify_csrf();

$id = (int)($_POST['id'] ?? 0);

$pdo = Database::connect();

$category = $pdo->prepare(
    'SELECT name FROM categories WHERE id = ?'
);

$category->execute([$id]);

$item = $category->fetch();

if (!$item) {
    set_flash('danger', 'التصنيف غير موجود.');

    redirect('categories/index.php');
}

$count = $pdo->prepare(
    'SELECT COUNT(*) FROM products WHERE category_id = ?'
);

$count->execute([$id]);

if ((int)$count->fetchColumn() > 0) {
    set_flash(
        'warning',
        'لا يمكن حذف التصنيف لأنه مرتبط بمنتجات.'
    );

    redirect('categories/index.php');
}

$delete = $pdo->prepare(
    'DELETE FROM categories WHERE id = ?'
);

$delete->execute([$id]);

log_activity(
    $pdo,
    current_user()['id'],
    'delete',
    'category',
    $id,
    'حذف تصنيف: ' . $item['name']
);

set_flash('success', 'تم حذف التصنيف.');

redirect('categories/index.php');