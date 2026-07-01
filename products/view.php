<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$pdo = Database::connect();
$sql = 'SELECT p.*, c.name AS category_name, s.name AS supplier_name, s.phone AS supplier_phone, s.email AS supplier_email
        FROM products p JOIN categories c ON c.id = p.category_id JOIN suppliers s ON s.id = p.supplier_id WHERE p.id = ?';
if (!is_admin()) $sql .= ' AND p.status = 1';
$statement = $pdo->prepare($sql);
$statement->execute([$id]);
$product = $statement->fetch();
if (!$product) { set_flash('danger', 'المنتج غير موجود أو غير متاح.'); redirect('products/index.php'); }

$page_title = $product['name'];
$active = 'products';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1><?= e($product['name']) ?></h1><p>كود المنتج: <?= e($product['product_code']) ?></p></div><div class="d-flex gap-2"><?php if (is_admin()): ?><a class="btn btn-primary" href="<?= e(url('products/edit.php?id=' . $product['id'])) ?>"><i class="bi bi-pencil ms-1"></i>تعديل</a><?php endif; ?><a class="btn btn-outline-secondary" href="<?= e(url('products/index.php')) ?>">رجوع</a></div></div>
<section class="card app-card overflow-hidden"><div class="row g-0"><div class="col-md-5 p-4"><img class="product-detail-image" src="<?= e(product_image_url($product['image'])) ?>" alt="صورة <?= e($product['name']) ?>"></div><div class="col-md-7 p-4 p-lg-5"><div class="d-flex gap-2 mb-3"><span class="badge text-bg-primary"><?= e($product['category_name']) ?></span><?= is_admin() ? status_badge($product['status']) : '' ?></div><h2 class="h3 fw-bold"><?= e($product['name']) ?></h2><p class="text-muted"><?= nl2br(e($product['description'] ?: 'لا يوجد وصف إضافي للمنتج.')) ?></p><hr><div class="row g-3"><div class="col-6"><div class="small text-muted">السعر</div><strong class="fs-5"><?= e(money($product['price'])) ?></strong></div><div class="col-6"><div class="small text-muted">الكمية المتاحة</div><strong class="fs-5 <?= (int) $product['quantity'] <= 5 ? 'text-danger' : 'text-success' ?>"><?= (int) $product['quantity'] ?> قطعة</strong></div><div class="col-12"><div class="small text-muted">المورد</div><strong><?= e($product['supplier_name']) ?></strong><?= is_admin() ? '<span class="small text-muted"> — ' . e($product['supplier_phone'] ?? '') . '</span>' : '' ?></div></div></div></div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
