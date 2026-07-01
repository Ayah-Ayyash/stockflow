<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = Database::connect();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$fetch = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$fetch->execute([$id]);
$product = $fetch->fetch();
if (!$product) { set_flash('danger', 'المنتج غير موجود.'); redirect('products/index.php'); }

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
        $check = $pdo->prepare('SELECT id FROM products WHERE product_code = ? AND id <> ? LIMIT 1');
        $check->execute([$code, $id]);
        if ($check->fetch()) $errors[] = 'كود المنتج مستخدم من منتج آخر.';
    }

    $imageResult = ['filename' => $product['image'], 'error' => null];
    if ($errors === []) {
        $imageResult = handle_product_image_upload($_FILES['image'] ?? null, $product['image']);
        if ($imageResult['error']) $errors[] = $imageResult['error'];
    }

    if ($errors === []) {
        $newQuantity = (int) $quantityRaw;
        $oldQuantity = (int) $product['quantity'];
        $difference = $newQuantity - $oldQuantity;
        try {
            $pdo->beginTransaction();
            $update = $pdo->prepare('UPDATE products SET product_code=?, name=?, description=?, category_id=?, supplier_id=?, price=?, quantity=?, image=?, status=? WHERE id=?');
            $update->execute([$code, $name, $description ?: null, $categoryId, $supplierId, (float) $price, $newQuantity, $imageResult['filename'], $status, $id]);
            if ($difference !== 0) {
                $movement = $pdo->prepare('INSERT INTO stock_movements (product_id, user_id, movement_type, quantity_change, previous_quantity, new_quantity, notes) VALUES (?, ?, "adjust", ?, ?, ?, ?)');
                $movement->execute([$id, current_user()['id'], $difference, $oldQuantity, $newQuantity, 'تعديل مباشر لكمية المنتج من شاشة التعديل']);
            }
            log_activity($pdo, current_user()['id'], 'update', 'product', $id, 'تعديل المنتج: ' . $name);
            $pdo->commit();
            set_flash('success', 'تم تعديل المنتج بنجاح.');
            redirect('products/index.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'تعذر تعديل المنتج، حاولي مرة أخرى.';
        }
    }
}

$display = is_post_request() ? [
    'product_code' => $_POST['product_code'] ?? $product['product_code'], 'name' => $_POST['name'] ?? $product['name'],
    'description' => $_POST['description'] ?? $product['description'], 'category_id' => $_POST['category_id'] ?? $product['category_id'],
    'supplier_id' => $_POST['supplier_id'] ?? $product['supplier_id'], 'price' => $_POST['price'] ?? $product['price'],
    'quantity' => $_POST['quantity'] ?? $product['quantity'], 'status' => isset($_POST['status']) ? 1 : 0, 'image' => $product['image']
] : $product;

$page_title = 'تعديل منتج';
$active = 'products';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>تعديل المنتج</h1><p>أي تغيير في الكمية سيُسجّل تلقائيًا كحركة تعديل.</p></div><a class="btn btn-outline-secondary" href="<?= e(url('products/index.php')) ?>">رجوع</a></div>
<?php input_errors($errors); ?>
<form class="card app-card p-4" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label required" for="product_code">كود المنتج</label><input class="form-control" id="product_code" name="product_code" value="<?= e($display['product_code']) ?>" required maxlength="30"></div>
        <div class="col-md-8"><label class="form-label required" for="name">اسم المنتج</label><input class="form-control" id="name" name="name" value="<?= e($display['name']) ?>" required maxlength="150"></div>
        <div class="col-md-6"><label class="form-label required" for="category_id">التصنيف</label><select class="form-select" id="category_id" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $category['id'] === (int) $display['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label required" for="supplier_id">المورد</label><select class="form-select" id="supplier_id" name="supplier_id" required><?php foreach ($suppliers as $supplier): ?><option value="<?= (int) $supplier['id'] ?>" <?= (int) $supplier['id'] === (int) $display['supplier_id'] ? 'selected' : '' ?>><?= e($supplier['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label required" for="price">السعر (₪)</label><input class="form-control" type="number" step="0.01" min="0" id="price" name="price" value="<?= e((string) $display['price']) ?>" required></div>
        <div class="col-md-4"><label class="form-label required" for="quantity">الكمية الحالية</label><input class="form-control" type="number" min="0" id="quantity" name="quantity" value="<?= (int) $display['quantity'] ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="image">استبدال الصورة</label><input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"></div>
        <div class="col-md-4"><img class="product-thumb" src="<?= e(product_image_url($product['image'])) ?>" alt="الصورة الحالية"><span class="small text-muted me-2">الصورة الحالية</span></div>
        <div class="col-12"><label class="form-label" for="description">الوصف</label><textarea class="form-control" rows="4" id="description" name="description" maxlength="1000"><?= e($display['description'] ?? '') ?></textarea></div>
        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="status" name="status" <?= (int) $display['status'] === 1 ? 'checked' : '' ?>><label class="form-check-label" for="status">المنتج نشط ومتاح للمستخدمين</label></div></div>
    </div>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-primary" type="submit">حفظ التعديلات</button><a class="btn btn-outline-secondary" href="<?= e(url('products/index.php')) ?>">إلغاء</a></div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
