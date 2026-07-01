<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post_request();

verify_csrf();

$id = (int)($_POST['id'] ?? 0);

if ($id === (int)current_user()['id']) {
    set_flash(
        'warning',
        'لا يمكنك حذف حسابك أثناء تسجيل الدخول.'
    );

    redirect('users/index.php');
}

$pdo = Database::connect();

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);

$target = $stmt->fetch();

if (!$target) {
    set_flash('danger', 'المستخدم غير موجود.');

    redirect('users/index.php');
}

if (
    $target['role'] === 'admin' &&
    (int)$target['status'] === 1
) {
    $admins = (int)$pdo
        ->query(
            'SELECT COUNT(*)
             FROM users
             WHERE role = "admin" AND status = 1'
        )
        ->fetchColumn();

    if ($admins <= 1) {
        set_flash(
            'warning',
            'لا يمكن حذف آخر مسؤول نشط.'
        );

        redirect('users/index.php');
    }
}

$delete = $pdo->prepare('DELETE FROM users WHERE id = ?');
$delete->execute([$id]);

log_activity(
    $pdo,
    current_user()['id'],
    'delete',
    'user',
    $id,
    'حذف المستخدم: ' . $target['full_name']
);

set_flash('success', 'تم حذف المستخدم.');

redirect('users/index.php');