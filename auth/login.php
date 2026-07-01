<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard/index.php');
}

$email = $_COOKIE['remember_email'] ?? '';
$errors = [];

if (is_post_request()) {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'أدخلي بريدًا إلكترونيًا صحيحًا.';
    }
    if ($password === '') {
        $errors[] = 'أدخلي كلمة المرور.';
    }

    if ($errors === []) {
        $pdo = Database::connect();
        $statement = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $statement->execute([':email' => $email]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
        } elseif (!(int) $user['status']) {
            $errors[] = 'هذا الحساب موقوف. راجعي المسؤول.';
        } else {
            login_user($user);
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            if ($remember) {
                setcookie('remember_email', $email, [
                    'expires' => time() + (30 * 24 * 60 * 60),
                    'path' => '/',
                    'secure' => $secure,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            } else {
                setcookie('remember_email', '', time() - 3600, '/');
            }

            log_activity($pdo, (int) $user['id'], 'login', 'user', (int) $user['id'], 'تسجيل دخول إلى النظام');
            set_flash('success', 'أهلاً بكِ، ' . $user['full_name'] . '.');
            redirect('dashboard/index.php');
        }
    }
}

$page_title = 'تسجيل الدخول';
$public_page = true;
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
    <section class="card auth-card p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="auth-brand fs-3"><i class="bi bi-box-seam-fill ms-2"></i>نظام أسامة لإدارة المخزون</div>
            <p class="text-muted mb-0">سجّلي الدخول لإدارة المخزون.</p>
        </div>
        <?php input_errors($errors); ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label required" for="email">البريد الإلكتروني</label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
            </div>
            <div class="mb-3">
                <label class="form-label required" for="password">كلمة المرور</label>
                <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" <?= isset($_POST['remember']) || $email !== '' ? 'checked' : '' ?>>
                <label class="form-check-label" for="remember">تذكّر بريدي الإلكتروني على هذا الجهاز</label>
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit">تسجيل الدخول <i class="bi bi-arrow-left-short"></i></button>
        </form>
        <p class="text-center small text-muted mt-4 mb-0">لا تملكين حسابًا؟ <a href="<?= e(url('auth/register.php')) ?>">إنشاء حساب مستخدم</a></p>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
