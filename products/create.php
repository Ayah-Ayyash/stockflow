<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = Database::connect();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$suppliers = $pdo->query('SELECT id, name FROM suppliers ORDER BY name')->fetchAll();
$errors = [];

if (is_post_request()) {
    verify_csrf();
    $code = strtoupper(trim((string) ($_POST['product_code'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $supplierId = (int) ($_POST['supplier_id'] ?? 0);
    $price = trim((string) ($_POST['price'] ?? ''));
    $quantityRaw = $_POST['quantity'] ?? '';
    $status = isset($_POST['status']) ? 1 : 0;

    if (!preg_match('/^[A-Z0-9-]{3,30}$/', $code)) $errors[] = 'كود المنتج يجب أن يحتوي على 3-30 حرفًا إنجليزيًا أو رقمًا أو شرطة.';
    if (mb_strlen($name) < 3 || mb_strlen($name) > 150) $errors[] = 'اسم المنتج يجب أن يكون بين 3 و150 حرفًا.';
    if (mb_strlen($description) > 1000) $errors[] = 'الوصف طويل جدًا.';
    if (!category_exists($pdo, $categoryId)) $errors[] = 'اختاري تصنيفًا صحيحًا.';
    if (!supplier_exists($pdo, $supplierId)) $errors[] = 'اختاري موردًا صحيحًا.';
    if (!is_numeric($price) || (float) $price < 0) $errors[] = 'أدخلي سعرًا صحيحًا يساوي صفرًا أو أكبر.';
    if (filter_var($quantityRaw, FILTER_VALIDATE_INT) === false || (int) $quantityRaw < 0) $errors[] = 'الكمية يجب أن تكون عددًا صحيحًا غير سالب.';

    if ($errors === []) {
        $check = $pdo->prepare('SELECT id FROM products WHERE product_code = ? LIMIT 1');
        $check->execute([$code]);
        if ($check->fetch()) $errors[] = 'كود المنتج مستخدم مسبقًا.';
    }

    $imageResult = ['filename' => null, 'error' => null];
    if ($errors === []) {
        $imageResult = handle_product_image_upload($_FILES['image'] ?? null);
        if ($imageResult['error']) $errors[] = $imageResult['error'];
    }

    if ($errors === []) {
        $quantity = (int) $quantityRaw;
        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO products (product_code, name, description, category_id, supplier_id, price, quantity, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([$code, $name, $description ?: null, $categoryId, $supplierId, (float) $price, $quantity, $imageResult['filename'], $status]);
            $productId = (int) $pdo->lastInsertId();
            if ($quantity > 0) {
                $move = $pdo->prepare('INSERT INTO stock_movements (product_id, user_id, movement_type, quantity_change, previous_quantity, new_quantity, notes) VALUES (?, ?, "in", ?, 0, ?, ?)');
                $move->execute([$productId, current_user()['id'], $quantity, $quantity, 'رصيد افتتاحي عند إنشاء المنتج']);
            }
            log_activity($pdo, current_user()['id'], 'create', 'product', $productId, 'إضافة المنتج: ' . $name);
            $pdo->commit();
            set_flash('success', 'تمت إضافة المنتج بنجاح.');
            redirect('products/index.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($imageResult['filename']) delete_product_image($imageResult['filename']);
            $errors[] = 'تعذر حفظ المنتج، حاولي مرة أخرى.';
        }
    }
}

$page_title = 'إضافة منتج';
$active = 'products';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>إضافة منتج جديد</h1><p>املئي بيانات المنتج والكمية الافتتاحية.</p></div><a class="btn btn-outline-secondary" href="<?= e(url('products/index.php')) ?>">رجوع</a></div>
<?php input_errors($errors); ?>
<?php if ($categories === [] || $suppliers === []): ?>
    <div class="alert alert-warning">يجب إضافة تصنيف ومورد واحد على الأقل قبل إنشاء منتج. <a href="<?= e(url('categories/create.php')) ?>">إضافة تصنيف</a> / <a href="<?= e(url('suppliers/create.php')) ?>">إضافة مورد</a></div>
<?php endif; ?>
<form class="card app-card p-4" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label required" for="product_code">كود المنتج</label><input class="form-control" id="product_code" name="product_code" value="<?= old('product_code') ?>" placeholder="SF-100" required maxlength="30"></div>
        <div class="col-md-8"><label class="form-label required" for="name">اسم المنتج</label><input class="form-control" id="name" name="name" value="<?= old('name') ?>" required maxlength="150"></div>
        <div class="col-md-6"><label class="form-label required" for="category_id">التصنيف</label><select class="form-select" id="category_id" name="category_id" required><option value="">اختاري التصنيف</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === ($_POST['category_id'] ?? '') ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label required" for="supplier_id">المورد</label><select class="form-select" id="supplier_id" name="supplier_id" required><option value="">اختاري المورد</option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int) $supplier['id'] ?>" <?= (string) $supplier['id'] === ($_POST['supplier_id'] ?? '') ? 'selected' : '' ?>><?= e($supplier['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label required" for="price">السعر (₪)</label><input class="form-control" type="number" step="0.01" min="0" id="price" name="price" value="<?= old('price') ?>" required></div>
        <div class="col-md-4"><label class="form-label required" for="quantity">الكمية الافتتاحية</label><input class="form-control" type="number" min="0" id="quantity" name="quantity" value="<?= old('quantity', '0') ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="image">صورة المنتج</label><input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG / PNG / WEBP حتى 2MB.</div></div>
        <div class="col-12"><label class="form-label" for="description">الوصف</label><textarea class="form-control" rows="4" id="description" name="description" maxlength="1000"><?= old('description') ?></textarea></div>
        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="status" name="status" <?= (!is_post_request() || isset($_POST['status'])) ? 'checked' : '' ?>><label class="form-check-label" for="status">المنتج نشط ومتاح للمستخدمين</label></div></div>
    </div>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-primary" type="submit" <?= $categories === [] || $suppliers === [] ? 'disabled' : '' ?>>حفظ المنتج</button><a class="btn btn-outline-secondary" href="<?= e(url('products/index.php')) ?>">إلغاء</a></div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
