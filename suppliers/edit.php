<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
$st->execute([$id]);

$supplier = $st->fetch();

if (!$supplier) {
    set_flash('danger', 'المورد غير موجود.');

    redirect('suppliers/index.php');
}

$errors = [];

if (is_post_request()) {
    verify_csrf();

    $name = trim((string)($_POST['name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'اسم المورد يجب أن يكون بين 2 و120 حرف.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح.';
    }

    if (mb_strlen($phone) > 30 || mb_strlen($address) > 255) {
        $errors[] = 'بعض البيانات أطول من الحد المسموح.';
    }

    if ($errors === []) {
        $check = $pdo->prepare(
            'SELECT id FROM suppliers WHERE name = ? AND id <> ?'
        );

        $check->execute([$name, $id]);

        if ($check->fetch()) {
            $errors[] = 'اسم المورد مستخدم مسبقًا.';
        }
    }

    if ($errors === []) {
        $update = $pdo->prepare(
            'UPDATE suppliers
             SET name = ?, phone = ?, email = ?, address = ?
             WHERE id = ?'
        );

        $update->execute([
            $name,
            $phone ?: null,
            $email ?: null,
            $address ?: null,
            $id
        ]);

        log_activity(
            $pdo,
            current_user()['id'],
            'update',
            'supplier',
            $id,
            'تعديل مورد: ' . $name
        );

        set_flash('success', 'تم تعديل المورد.');

        redirect('suppliers/index.php');
    }
}

$d = is_post_request()
    ? [
        'name' => $_POST['name'] ?? $supplier['name'],
        'phone' => $_POST['phone'] ?? $supplier['phone'],
        'email' => $_POST['email'] ?? $supplier['email'],
        'address' => $_POST['address'] ?? $supplier['address']
    ]
    : $supplier;

$page_title = 'تعديل مورد';
$active = 'suppliers';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>تعديل المورد</h1>
    </div>

    <a
        class="btn btn-outline-secondary"
        href="<?= e(url('suppliers/index.php')) ?>"
    >
        رجوع
    </a>
</div>

<?php input_errors($errors); ?>

<form class="card app-card p-4" method="post" novalidate>
    <?= csrf_field() ?>

    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label required" for="name">
                اسم المورد
            </label>

            <input
                class="form-control"
                id="name"
                name="name"
                value="<?= e($d['name']) ?>"
                required
                maxlength="120"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label" for="phone">
                الهاتف
            </label>

            <input
                class="form-control"
                id="phone"
                name="phone"
                value="<?= e($d['phone'] ?? '') ?>"
                maxlength="30"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label" for="email">
                البريد الإلكتروني
            </label>

            <input
                class="form-control"
                type="email"
                id="email"
                name="email"
                value="<?= e($d['email'] ?? '') ?>"
                maxlength="150"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label" for="address">
                العنوان
            </label>

            <input
                class="form-control"
                id="address"
                name="address"
                value="<?= e($d['address'] ?? '') ?>"
                maxlength="255"
            >
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-primary">
            حفظ التعديلات
        </button>

        <a
            class="btn btn-outline-secondary me-1"
            href="<?= e(url('suppliers/index.php')) ?>"
        >
            إلغاء
        </a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>