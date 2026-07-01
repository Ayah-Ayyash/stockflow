<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$page_title = $page_title ?? APP_NAME;
$active = $active ?? '';
$user = current_user();
$flashes = pull_flashes();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url('dashboard/index.php')) ?>">
            <i class="bi bi-box-seam-fill ms-2"></i>نظام أسامة لإدارة المخزون
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="فتح القائمة">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <?php if ($user): ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link <?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('dashboard/index.php')) ?>">الرئيسية</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'products' ? 'active' : '' ?>" href="<?= e(url('products/index.php')) ?>">المنتجات</a></li>
                    <?php if (is_admin()): ?>
                        <li class="nav-item"><a class="nav-link <?= $active === 'categories' ? 'active' : '' ?>" href="<?= e(url('categories/index.php')) ?>">التصنيفات</a></li>
                        <li class="nav-item"><a class="nav-link <?= $active === 'suppliers' ? 'active' : '' ?>" href="<?= e(url('suppliers/index.php')) ?>">الموردون</a></li>
                        <li class="nav-item"><a class="nav-link <?= $active === 'stock' ? 'active' : '' ?>" href="<?= e(url('stock/index.php')) ?>">حركة المخزون</a></li>
                        <li class="nav-item"><a class="nav-link <?= $active === 'users' ? 'active' : '' ?>" href="<?= e(url('users/index.php')) ?>">المستخدمون</a></li>
                    <?php endif; ?>
                </ul>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle ms-1"></i><?= e($user['full_name']) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-start shadow">
                        <li><span class="dropdown-item-text text-muted small"><?= e(role_label($user['role'])) ?></span></li>
                        <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person-gear ms-2"></i>الملف الشخصي</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= e(url('auth/logout.php')) ?>"><i class="bi bi-box-arrow-right ms-2"></i>تسجيل الخروج</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="ms-auto"><a class="btn btn-outline-light btn-sm" href="<?= e(url('auth/login.php')) ?>">تسجيل الدخول</a></div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="py-4">
    <div class="container">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
            </div>
        <?php endforeach; ?>
