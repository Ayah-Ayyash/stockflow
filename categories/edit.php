<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT * FROM categories WHERE id = ?'
);

$stmt->execute([$id]);

$category = $stmt->fetch();

if (!$category) {
    set_flash('danger', 'التصنيف غير موجود.');

    redirect('categories/index.php');
}

$errors = [];

if (is_post_request()) {
    verify_csrf();

    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'اسم التصنيف يجب أن يكون بين 2 و100 حرف.';
    }

    if (mb_strlen($description) > 500) {
        $errors[] = 'الوصف طويل جدًا.';
    }

    if ($errors === []) {
        $check = $pdo->prepare(
            'SELECT id FROM categories WHERE name = ? AND id <> ?'
        );

        $check->execute([$name, $id]);

        if ($check->fetch()) {
            $errors[] = 'اسم التصنيف مستخدم مسبقًا.';
        }
    }

    if ($errors === []) {
        $update = $pdo->prepare(
            'UPDATE categories
             SET name = ?, description = ?
             WHERE id = ?'
        );

        $update->execute([
            $name,
            $description ?: null,
            $id
        ]);

        log_activity(
            $pdo,
            current_user()['id'],
            'update',
            'category',
            $id,
            'تعديل تصنيف: ' . $name
        );

        set_flash('success', 'تم تعديل التصنيف.');

        redirect('categories/index.php');
    }
}

$display = is_post_request()
    ? [
        'name' => $_POST['name'] ?? $category['name'],
        'description' => $_POST['description'] ?? $category['description']
    ]
    : $category;

$page_title = 'تعديل تصنيف';
$active = 'categories';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>تعديل التصنيف</h1>
    </div>

    <a
        class="btn btn-outline-secondary"
        href="<?= e(url('categories/index.php')) ?>"
    >
        رجوع
    </a>
</div>

<?php input_errors($errors); ?>

<form class="card app-card p-4" method="post" novalidate>
    <?= csrf_field() ?>

    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="mb-3">
        <label class="form-label required" for="name">
            اسم التصنيف
        </label>

        <input
            class="form-control"
            id="name"
            name="name"
            value="<?= e($display['name']) ?>"
            required
            maxlength="100"
        >
    </div>

    <div class="mb-4">
        <label class="form-label" for="description">
            الوصف
        </label>

        <textarea
            class="form-control"
            id="description"
            name="description"
            rows="4"
            maxlength="500"
        ><?= e($display['description'] ?? '') ?></textarea>
    </div>

    <button class="btn btn-primary">
        حفظ التعديلات
    </button>

    <a
        class="btn btn-outline-secondary me-1"
        href="<?= e(url('categories/index.php')) ?>"
    >
        إلغاء
    </a>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>