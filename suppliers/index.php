<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

$suppliers = $pdo->query(
    'SELECT 
        s.*,
        COUNT(p.id) AS products_count
     FROM suppliers s
     LEFT JOIN products p ON p.supplier_id = s.id
     GROUP BY s.id
     ORDER BY s.name'
)->fetchAll();

$page_title = 'الموردون';
$active = 'suppliers';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>الموردون</h1>
        <p>إدارة جهات توريد المنتجات وبيانات التواصل معها.</p>
    </div>

    <a
        class="btn btn-primary"
        href="<?= e(url('suppliers/create.php')) ?>"
    >
        <i class="bi bi-plus-circle ms-1"></i>
        إضافة مورد
    </a>
</div>

<section class="card app-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>المورد</th>
                    <th>الهاتف</th>
                    <th>البريد</th>
                    <th>العنوان</th>
                    <th>منتجات</th>
                    <th>إجراءات</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($suppliers === []): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            لا يوجد موردون.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($suppliers as $supplier): ?>
                    <tr>
                        <td class="fw-bold">
                            <?= e($supplier['name']) ?>
                        </td>

                        <td>
                            <?= e($supplier['phone'] ?? '—') ?>
                        </td>

                        <td>
                            <?= e($supplier['email'] ?? '—') ?>
                        </td>

                        <td>
                            <?= e($supplier['address'] ?? '—') ?>
                        </td>

                        <td>
                            <?= (int)$supplier['products_count'] ?>
                        </td>

                        <td class="text-nowrap">
                            <a
                                class="btn btn-sm btn-outline-primary"
                                href="<?= e(url('suppliers/edit.php?id=' . $supplier['id'])) ?>"
                            >
                                <i class="bi bi-pencil"></i>
                            </a>

                            <form
                                class="d-inline"
                                method="post"
                                action="<?= e(url('suppliers/delete.php')) ?>"
                                data-confirm="هل تريدين حذف هذا المورد؟"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int)$supplier['id'] ?>"
                                >

                                <button class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>