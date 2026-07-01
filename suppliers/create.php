<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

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
        $errors[] = 'بعض بيانات المورد أطول من الحد المسموح.';
    }

    if ($errors === []) {
        $check = $pdo->prepare(
            'SELECT id FROM suppliers WHERE name = ?'
        );

        $check->execute([$name]);

        if ($check->fetch()) {
            $errors[] = 'هذا المورد موجود مسبقًا.';
        }
    }

    if ($errors === []) {
        $insert = $pdo->prepare(
            'INSERT INTO suppliers (name, phone, email, address)
             VALUES (?, ?, ?, ?)'
        );

        $insert->execute([
            $name,
            $phone ?: null,
            $email ?: null,
            $address ?: null
        ]);

        $id = (int)$pdo->lastInsertId();

        log_activity(
            $pdo,
            current_user()['id'],
            'create',
            'supplier',
            $id,
            'إضافة مورد: ' . $name
        );

        set_flash('success', 'تمت إضافة المورد.');

        redirect('suppliers/index.php');
    }
}

$page_title = 'إضافة مورد';
$active = 'suppliers';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>إضافة مورد</h1>
        <p>احتفظي ببيانات التواصل لتسهيل إدارة المشتريات.</p>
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

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label required" for="name">
                اسم المورد
            </label>

            <input
                class="form-control"
                id="name"
                name="name"
                value="<?= old('name') ?>"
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
                value="<?= old('phone') ?>"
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
                value="<?= old('email') ?>"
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
                value="<?= old('address') ?>"
                maxlength="255"
            >
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-primary">
            حفظ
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