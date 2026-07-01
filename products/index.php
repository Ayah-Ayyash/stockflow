<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$pdo = Database::connect();
$search = trim((string) ($_GET['q'] ?? ''));
$isAdmin = is_admin();

$sql = 'SELECT p.*, c.name AS category_name, s.name AS supplier_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        JOIN suppliers s ON s.id = p.supplier_id
        WHERE 1=1';
$params = [];

if (!$isAdmin) {
    $sql .= ' AND p.status = 1';
}
if ($search !== '') {
    $sql .= ' AND (p.name LIKE :q OR p.product_code LIKE :q OR c.name LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}
$sql .= ' ORDER BY p.created_at DESC';
$statement = $pdo->prepare($sql);
$statement->execute($params);
$products = $statement->fetchAll();

$page_title = 'المنتجات';
$active = 'products';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div><h1>إدارة المنتجات</h1><p><?= $isAdmin ? 'إضافة وتعديل وحذف المنتجات ومتابعة الكميات.' : 'المنتجات النشطة المتاحة للعرض.' ?></p></div>
    <?php if ($isAdmin): ?><a class="btn btn-primary" href="<?= e(url('products/create.php')) ?>"><i class="bi bi-plus-circle ms-1"></i>إضافة منتج</a><?php endif; ?>
</div>

<section class="card app-card mb-4">
    <div class="card-body">
        <form class="row g-2" method="get">
            <div class="col-md-9"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="ابحثي بالاسم أو الكود أو التصنيف"></div>
            <div class="col-md-3 d-grid d-md-flex gap-2"><button class="btn btn-primary flex-fill" type="submit"><i class="bi bi-search ms-1"></i>بحث</button><a class="btn btn-outline-secondary" href="<?= e(url('products/index.php')) ?>">إلغاء</a></div>
        </form>
    </div>
</section>

<section class="card app-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>الصورة</th><th>الكود / المنتج</th><th>التصنيف</th><th>المورد</th><th>السعر</th><th>الكمية</th><?php if ($isAdmin): ?><th>الحالة</th><th>إجراءات</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if ($products === []): ?>
                <tr><td colspan="<?= $isAdmin ? 8 : 6 ?>"><div class="empty-state"><i class="bi bi-inbox"></i>لا توجد منتجات مطابقة.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><img class="product-thumb" src="<?= e(product_image_url($product['image'])) ?>" alt="صورة <?= e($product['name']) ?>"></td>
                    <td><a class="fw-bold text-decoration-none" href="<?= e(url('products/view.php?id=' . $product['id'])) ?>"><?= e($product['name']) ?></a><br><small class="text-muted"><?= e($product['product_code']) ?></small></td>
                    <td><?= e($product['category_name']) ?></td>
                    <td><?= e($product['supplier_name']) ?></td>
                    <td><?= e(money($product['price'])) ?></td>
                    <td><span class="badge <?= (int) $product['quantity'] <= 5 ? 'text-bg-warning' : 'text-bg-info' ?>"><?= (int) $product['quantity'] ?></span></td>
                    <?php if ($isAdmin): ?>
                        <td><?= status_badge($product['status']) ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('products/edit.php?id=' . $product['id'])) ?>" title="تعديل"><i class="bi bi-pencil"></i></a>
                            <form class="d-inline" method="post" action="<?= e(url('products/delete.php')) ?>" data-confirm="سيتم حذف المنتج وجميع سجل حركاته. هل أنت متأكد؟">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit" title="حذف"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
