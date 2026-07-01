<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard/index.php');
}

$errors = [];
if (is_post_request()) {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
        $errors[] = 'الاسم يجب أن يكون بين 3 و100 حرف.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'أدخلي بريدًا إلكترونيًا صحيحًا.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'تأكيد كلمة المرور غير مطابق.';
    }

    $pdo = Database::connect();
    if ($errors === []) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'هذا البريد الإلكتروني مستخدم مسبقًا.';
        }
    }

    if ($errors === []) {
        $insert = $pdo->prepare(
            'INSERT INTO users (full_name, email, password, role, status) VALUES (?, ?, ?, "user", 1)'
        );
        $insert->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $newId = (int) $pdo->lastInsertId();
        log_activity($pdo, $newId, 'create', 'user', $newId, 'إنشاء حساب مستخدم جديد');
        set_flash('success', 'تم إنشاء الحساب بنجاح. يمكنكِ تسجيل الدخول الآن.');
        redirect('auth/login.php');
    }
}

$page_title = 'إنشاء حساب';
$public_page = true;
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
    <section class="card auth-card p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="auth-brand fs-3"><i class="bi bi-person-plus-fill ms-2"></i>حساب جديد</div>
            <p class="text-muted mb-0">سيُنشأ الحساب بصلاحية مستخدم عادي.</p>
        </div>
        <?php input_errors($errors); ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label required" for="full_name">الاسم الكامل</label>
                <input class="form-control" id="full_name" name="full_name" value="<?= old('full_name') ?>" required maxlength="100" autocomplete="name">
            </div>
            <div class="mb-3">
                <label class="form-label required" for="email">البريد الإلكتروني</label>
                <input class="form-control" type="email" id="email" name="email" value="<?= old('email') ?>" required autocomplete="email">
            </div>
            <div class="mb-3">
                <label class="form-label required" for="password">كلمة المرور</label>
                <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="mb-4">
                <label class="form-label required" for="confirm_password">تأكيد كلمة المرور</label>
                <input class="form-control" type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit">إنشاء الحساب</button>
        </form>
        <p class="text-center small text-muted mt-4 mb-0">لديك حساب بالفعل؟ <a href="<?= e(url('auth/login.php')) ?>">تسجيل الدخول</a></p>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
