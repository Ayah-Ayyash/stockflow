<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);

$target = $stmt->fetch();

if (!$target) {
    set_flash('danger', 'المستخدم غير موجود.');
    redirect('users/index.php');
}

$errors = [];

if (is_post_request()) {
    verify_csrf();

    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $role = (string)($_POST['role'] ?? 'user');
    $status = isset($_POST['status']) ? 1 : 0;

    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $errors[] = 'الاسم يجب أن يكون بين 3 و100 حرف.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح.';
    }

    if (!in_array($role, ['admin', 'user'], true)) {
        $errors[] = 'الدور غير صحيح.';
    }

    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل.';
    }

    if ($password !== $confirm) {
        $errors[] = 'تأكيد كلمة المرور غير مطابق.';
    }

    if ((int)current_user()['id'] === $id && $status === 0) {
        $errors[] = 'لا يمكنك إيقاف حسابك أثناء تسجيل الدخول.';
    }

    if (
        $target['role'] === 'admin' &&
        (int)$target['status'] === 1 &&
        ($role !== 'admin' || $status === 0)
    ) {
        $admins = (int)$pdo
            ->query('SELECT COUNT(*) FROM users WHERE role = "admin" AND status = 1')
            ->fetchColumn();

        if ($admins <= 1) {
            $errors[] = 'لا يمكن إلغاء آخر مسؤول نشط في النظام.';
        }
    }

    if ($errors === []) {
        $check = $pdo->prepare(
            'SELECT id FROM users WHERE email = ? AND id <> ?'
        );

        $check->execute([$email, $id]);

        if ($check->fetch()) {
            $errors[] = 'البريد مستخدم من حساب آخر.';
        }
    }

    if ($errors === []) {
        if ($password !== '') {
            $update = $pdo->prepare(
                'UPDATE users
                 SET full_name = ?, email = ?, password = ?, role = ?, status = ?
                 WHERE id = ?'
            );

            $update->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
                $status,
                $id
            ]);
        } else {
            $update = $pdo->prepare(
                'UPDATE users
                 SET full_name = ?, email = ?, role = ?, status = ?
                 WHERE id = ?'
            );

            $update->execute([
                $name,
                $email,
                $role,
                $status,
                $id
            ]);
        }

        if ((int)current_user()['id'] === $id) {
            $_SESSION['user']['full_name'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['role'] = $role;
        }

        log_activity(
            $pdo,
            current_user()['id'],
            'update',
            'user',
            $id,
            'تعديل المستخدم: ' . $name
        );

        set_flash('success', 'تم تعديل المستخدم.');
        redirect('users/index.php');
    }
}

$d = is_post_request()
    ? [
        'full_name' => $_POST['full_name'] ?? $target['full_name'],
        'email' => $_POST['email'] ?? $target['email'],
        'role' => $_POST['role'] ?? $target['role'],
        'status' => isset($_POST['status']) ? 1 : 0
    ]
    : $target;

$page_title = 'تعديل مستخدم';
$active = 'users';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>تعديل المستخدم</h1>
        <p>اتركي حقول كلمة المرور فارغة إن لم تريدي تغييرها.</p>
    </div>

    <a
        class="btn btn-outline-secondary"
        href="<?= e(url('users/index.php')) ?>"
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
            <label class="form-label required" for="full_name">
                الاسم الكامل
            </label>

            <input
                class="form-control"
                id="full_name"
                name="full_name"
                value="<?= e($d['full_name']) ?>"
                required
                maxlength="100"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label required" for="email">
                البريد الإلكتروني
            </label>

            <input
                class="form-control"
                type="email"
                id="email"
                name="email"
                value="<?= e($d['email']) ?>"
                required
                maxlength="150"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label" for="password">
                كلمة مرور جديدة
            </label>

            <input
                class="form-control"
                type="password"
                id="password"
                name="password"
                minlength="8"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label" for="confirm_password">
                تأكيد كلمة المرور
            </label>

            <input
                class="form-control"
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label required" for="role">
                الدور
            </label>

            <select class="form-select" id="role" name="role">
                <option
                    value="user"
                    <?= $d['role'] === 'user' ? 'selected' : '' ?>
                >
                    مستخدم عادي
                </option>

                <option
                    value="admin"
                    <?= $d['role'] === 'admin' ? 'selected' : '' ?>
                >
                    مسؤول
                </option>
            </select>
        </div>

        <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input
                    class="form-check-input"
                    type="checkbox"
                    id="status"
                    name="status"
                    <?= (int)$d['status'] === 1 ? 'checked' : '' ?>
                >

                <label class="form-check-label" for="status">
                    الحساب نشط
                </label>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-primary">
            حفظ التعديلات
        </button>

        <a
            class="btn btn-outline-secondary me-1"
            href="<?= e(url('users/index.php')) ?>"
        >
            إلغاء
        </a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>