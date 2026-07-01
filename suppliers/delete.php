<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post_request();

verify_csrf();

$id = (int)($_POST['id'] ?? 0);

$pdo = Database::connect();

$stmt = $pdo->prepare(
    'SELECT name FROM suppliers WHERE id = ?'
);

$stmt->execute([$id]);

$supplier = $stmt->fetch();

if (!$supplier) {
    set_flash('danger', 'المورد غير موجود.');

    redirect('suppliers/index.php');
}

$count = $pdo->prepare(
    'SELECT COUNT(*) FROM products WHERE supplier_id = ?'
);

$count->execute([$id]);

if ((int)$count->fetchColumn() > 0) {
    set_flash(
        'warning',
        'لا يمكن حذف المورد لأنه مرتبط بمنتجات.'
    );

    redirect('suppliers/index.php');
}

$del = $pdo->prepare(
    'DELETE FROM suppliers WHERE id = ?'
);

$del->execute([$id]);

log_activity(
    $pdo,
    current_user()['id'],
    'delete',
    'supplier',
    $id,
    'حذف مورد: ' . $supplier['name']
);

set_flash('success', 'تم حذف المورد.');

redirect('suppliers/index.php');