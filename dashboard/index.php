<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$pdo = Database::connect();
$user = current_user();
$isAdmin = is_admin();

$productCount = (int) $pdo->query('SELECT COUNT(*) FROM products' . ($isAdmin ? '' : ' WHERE status = 1'))->fetchColumn();
$totalQuantity = (int) $pdo->query('SELECT COALESCE(SUM(quantity), 0) FROM products' . ($isAdmin ? '' : ' WHERE status = 1'))->fetchColumn();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE quantity <= 5' . ($isAdmin ? '' : ' AND status = 1'))->fetchColumn();
$userCount = $isAdmin ? (int) $pdo->query('SELECT COUNT(*) FROM users WHERE status = 1')->fetchColumn() : 0;

$latestMovements = [];
if ($isAdmin) {
    $latestMovements = $pdo->query(
        'SELECT sm.*, p.name AS product_name, p.product_code, u.full_name
         FROM stock_movements sm
         JOIN products p ON p.id = sm.product_id
         LEFT JOIN users u ON u.id = sm.user_id
         ORDER BY sm.created_at DESC LIMIT 7'
    )->fetchAll();
}

$page_title = 'لوحة التحكم';
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="dashboard-hero mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <p class="mb-1 opacity-75">مرحبًا <?= e($user['full_name']) ?>،</p>
            <h1 class="h3 fw-bold mb-2"><?= $isAdmin ? 'تابع حالة المخزون واتخذ قرارك بسرعة.' : 'تصفح المنتجات المتاحة في المخزون.' ?></h1>
            <p class="mb-0 opacity-75">Stock Flow ينظم المنتجات والتصنيفات والموردين وحركة الكميات في مكان واحد.</p>
        </div>
        <div class="col-md-4 text-md-start">
            <?php if ($isAdmin): ?>
                <a class="btn btn-light" href="<?= e(url('products/create.php')) ?>"><i class="bi bi-plus-circle ms-1"></i>إضافة منتج</a>
            <?php else: ?>
                <a class="btn btn-light" href="<?= e(url('products/index.php')) ?>"><i class="bi bi-grid ms-1"></i>عرض المنتجات</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon"><i class="bi bi-boxes"></i></div><div><div class="small text-muted">المنتجات</div><div class="stat-number"><?= $productCount ?></div></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon"><i class="bi bi-stack"></i></div><div><div class="small text-muted">إجمالي القطع</div><div class="stat-number"><?= $totalQuantity ?></div></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div><div><div class="small text-muted">مخزون منخفض</div><div class="stat-number"><?= $lowStockCount ?></div></div></div></div></div>
    <?php if ($isAdmin): ?>
        <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon"><i class="bi bi-people"></i></div><div><div class="small text-muted">مستخدمون نشطون</div><div class="stat-number"><?= $userCount ?></div></div></div></div></div>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<section class="card app-card">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
        <h2 class="h5 fw-bold mb-0">آخر حركات المخزون</h2>
        <a class="small" href="<?= e(url('stock/index.php')) ?>">كل الحركات</a>
    </div>
    <div class="table-responsive px-4 pb-4">
        <table class="table table-hover mb-0">
            <thead><tr><th>التاريخ</th><th>المنتج</th><th>الحركة</th><th>التغيير</th><th>المنفذ</th></tr></thead>
            <tbody>
            <?php if ($latestMovements === []): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">لا توجد حركات مخزون بعد.</td></tr>
            <?php endif; ?>
            <?php foreach ($latestMovements as $movement): ?>
                <tr>
                    <td><?= e(date('Y/m/d H:i', strtotime($movement['created_at']))) ?></td>
                    <td><strong><?= e($movement['product_name']) ?></strong><br><small class="text-muted"><?= e($movement['product_code']) ?></small></td>
                    <td><?= $movement['movement_type'] === 'in' ? '<span class="badge text-bg-success">إدخال</span>' : ($movement['movement_type'] === 'out' ? '<span class="badge text-bg-danger">إخراج</span>' : '<span class="badge text-bg-warning">تعديل</span>') ?></td>
                    <td class="fw-bold <?= (int) $movement['quantity_change'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= (int) $movement['quantity_change'] >= 0 ? '+' : '' ?><?= (int) $movement['quantity_change'] ?></td>
                    <td><?= e($movement['full_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php else: ?>
<section class="card app-card p-4">
    <h2 class="h5 fw-bold">ما الذي يمكنك فعله؟</h2>
    <p class="text-muted mb-3">تملك صلاحية قراءة المنتجات المتاحة وتحديث بيانات ملفك الشخصي. إدارة البيانات وحركة المخزون متاحة للمسؤول فقط.</p>
    <a class="btn btn-primary" href="<?= e(url('products/index.php')) ?>">استعراض المنتجات</a>
</section>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
