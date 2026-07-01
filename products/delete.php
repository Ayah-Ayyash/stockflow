<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_post_request();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$pdo = Database::connect();
$find = $pdo->prepare('SELECT id, name, image FROM products WHERE id = ? LIMIT 1');
$find->execute([$id]);
$product = $find->fetch();
if (!$product) { set_flash('danger', 'المنتج غير موجود.'); redirect('products/index.php'); }

try {
    $pdo->beginTransaction();
    $delete = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $delete->execute([$id]);
    log_activity($pdo, current_user()['id'], 'delete', 'product', $id, 'حذف المنتج: ' . $product['name']);
    $pdo->commit();
    delete_product_image($product['image']);
    set_flash('success', 'تم حذف المنتج بنجاح.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('danger', 'تعذر حذف المنتج.');
}
redirect('products/index.php');
