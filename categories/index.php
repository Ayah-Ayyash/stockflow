<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

$categories = $pdo->query(
    'SELECT
        c.*,
        COUNT(p.id) AS products_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.name'
)->fetchAll();

$page_title = 'التصنيفات';
$active = 'categories';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>التصنيفات</h1>
        <p>تنظيم المنتجات ضمن مجموعات واضحة.</p>
    </div>

    <a
        class="btn btn-primary"
        href="<?= e(url('categories/create.php')) ?>"
    >
        <i class="bi bi-plus-circle ms-1"></i>
        إضافة تصنيف
    </a>
</div>

<section class="card app-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>اسم التصنيف</th>
                    <th>الوصف</th>
                    <th>عدد المنتجات</th>
                    <th>إجراءات</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($categories === []): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            لا توجد تصنيفات.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <?= (int)$category['id'] ?>
                        </td>

                        <td class="fw-bold">
                            <?= e($category['name']) ?>
                        </td>

                        <td>
                            <?= e($category['description'] ?? '—') ?>
                        </td>

                        <td>
                            <?= (int)$category['products_count'] ?>
                        </td>

                        <td class="text-nowrap">
                            <a
                                class="btn btn-sm btn-outline-primary"
                                href="<?= e(url('categories/edit.php?id=' . $category['id'])) ?>"
                            >
                                <i class="bi bi-pencil"></i>
                            </a>

                            <form
                                class="d-inline"
                                method="post"
                                action="<?= e(url('categories/delete.php')) ?>"
                                data-confirm="هل تريدين حذف هذا التصنيف؟"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int)$category['id'] ?>"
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