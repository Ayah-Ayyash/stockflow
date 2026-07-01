<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$pdo = Database::connect();

$id = (int)current_user()['id'];

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);

$profile = $stmt->fetch();

if (!$profile) {
    session_destroy();
    redirect('auth/login.php');
}

$errors = [];

if (is_post_request()) {
    verify_csrf();

    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));

    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $errors[] = 'الاسم يجب أن يكون بين 3 و100 حرف.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح.';
    }

    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل.';
    }

    if ($password !== $confirm) {
        $errors[] = 'تأكيد كلمة المرور غير مطابق.';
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
                 SET full_name = ?, email = ?, password = ?
                 WHERE id = ?'
            );

            $update->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $id
            ]);
        } else {
            $update = $pdo->prepare(
                'UPDATE users
                 SET full_name = ?, email = ?
                 WHERE id = ?'
            );

            $update->execute([
                $name,
                $email,
                $id
            ]);
        }

        $_SESSION['user']['full_name'] = $name;
        $_SESSION['user']['email'] = $email;

        log_activity(
            $pdo,
            $id,
            'update',
            'user',
            $id,
            'تعديل الملف الشخصي'
        );

        set_flash('success', 'تم حفظ بياناتك.');

        redirect('profile.php');
    }
}

$d = is_post_request()
    ? [
        'full_name' => $_POST['full_name'] ?? $profile['full_name'],
        'email' => $_POST['email'] ?? $profile['email']
    ]
    : $profile;

$page_title = 'الملف الشخصي';

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>الملف الشخصي</h1>
        <p>يمكنك تعديل بياناتك وكلمة المرور.</p>
    </div>
</div>

<?php input_errors($errors); ?>

<form class="card app-card p-4" method="post" novalidate>
    <?= csrf_field() ?>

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

            <div class="form-text">
                اتركيه فارغًا للإبقاء على كلمة المرور الحالية.
            </div>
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
    </div>

    <div class="mt-4">
        <button class="btn btn-primary">
            حفظ التغييرات
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>