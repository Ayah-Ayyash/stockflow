<?php
declare(strict_types=1);

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return APP_URL . ($path === '' ? '' : '/' . $path);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('انتهت صلاحية النموذج أو أن الطلب غير صالح. عودي للصفحة السابقة وحاولي مرة أخرى.');
    }
}

function is_post_request(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function require_post_request(): void
{
    if (!is_post_request()) {
        http_response_code(405);
        exit('هذه العملية تقبل طلب POST فقط.');
    }
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function input_errors(array $errors): void
{
    if ($errors === []) {
        return;
    }

    echo '<div class="alert alert-danger"><strong>يرجى تصحيح الآتي:</strong><ul class="mb-0 mt-2">';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}

function money(float|int|string $amount): string
{
    return number_format((float) $amount, 2) . ' ₪';
}

function role_label(string $role): string
{
    return $role === 'admin' ? 'مسؤول' : 'مستخدم';
}

function status_badge(int|string $status): string
{
    return (int) $status === 1
        ? '<span class="badge text-bg-success">نشط</span>'
        : '<span class="badge text-bg-secondary">موقوف</span>';
}
