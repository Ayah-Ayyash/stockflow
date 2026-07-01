<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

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
            'SELECT id FROM categories WHERE name = ?'
        );

        $check->execute([$name]);

        if ($check->fetch()) {
            $errors[] = 'هذا التصنيف موجود مسبقًا.';
        }
    }

    if ($errors === []) {
        $insert = $pdo->prepare(
            'INSERT INTO categories (name, description)
             VALUES (?, ?)'
        );

        $insert->execute([
            $name,
            $description ?: null
        ]);

        $id = (int)$pdo->lastInsertId();

        log_activity(
            $pdo,
            current_user()['id'],
            'create',
            'category',
            $id,
            'إضافة تصنيف: ' . $name
        );

        set_flash('success', 'تمت إضافة التصنيف.');

        redirect('categories/index.php');
    }
}

$page_title = 'إضافة تصنيف';
$active = 'categories';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>إضافة تصنيف</h1>
        <p>التصنيفات تسهل تنظيم وعرض المنتجات.</p>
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

    <div class="mb-3">
        <label class="form-label required" for="name">
            اسم التصنيف
        </label>

        <input
            class="form-control"
            id="name"
            name="name"
            value="<?= old('name') ?>"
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
        ><?= old('description') ?></textarea>
    </div>

    <button class="btn btn-primary">
        حفظ
    </button>

    <a
        class="btn btn-outline-secondary me-1"
        href="<?= e(url('categories/index.php')) ?>"
    >
        إلغاء
    </a>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>