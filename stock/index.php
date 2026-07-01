<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

$errors = [];

if (is_post_request()) {
    verify_csrf();

    $productId = (int)($_POST['product_id'] ?? 0);
    $type = (string)($_POST['movement_type'] ?? '');
    $quantityRaw = $_POST['quantity'] ?? '';
    $notes = trim((string)($_POST['notes'] ?? ''));

    if (!in_array($type, ['in', 'out'], true)) {
        $errors[] = 'نوع الحركة غير صحيح.';
    }

    if (
        filter_var($quantityRaw, FILTER_VALIDATE_INT) === false ||
        (int)$quantityRaw < 1
    ) {
        $errors[] = 'الكمية يجب أن تكون عددًا صحيحًا أكبر من صفر.';
    }

    if (mb_strlen($notes) > 500) {
        $errors[] = 'الملاحظات طويلة جدًا.';
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();

            $select = $pdo->prepare(
                'SELECT id, name, quantity
                 FROM products
                 WHERE id = ?
                 FOR UPDATE'
            );

            $select->execute([$productId]);

            $product = $select->fetch();

            if (!$product) {
                $errors[] = 'المنتج غير موجود.';
            } else {
                $quantity = (int)$quantityRaw;
                $previous = (int)$product['quantity'];

                $new = $type === 'in'
                    ? $previous + $quantity
                    : $previous - $quantity;

                if ($new < 0) {
                    $errors[] = 'لا يمكن إخراج كمية أكبر من المتاح في المخزون.';
                } else {
                    $change = $type === 'in'
                        ? $quantity
                        : -$quantity;

                    $update = $pdo->prepare(
                        'UPDATE products
                         SET quantity = ?
                         WHERE id = ?'
                    );

                    $update->execute([$new, $productId]);

                    $move = $pdo->prepare(
                        'INSERT INTO stock_movements (
                            product_id,
                            user_id,
                            movement_type,
                            quantity_change,
                            previous_quantity,
                            new_quantity,
                            notes
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );

                    $move->execute([
                        $productId,
                        current_user()['id'],
                        $type,
                        $change,
                        $previous,
                        $new,
                        $notes ?: null
                    ]);

                    log_activity(
                        $pdo,
                        current_user()['id'],
                        'stock_' . $type,
                        'product',
                        $productId,
                        ($type === 'in' ? 'إدخال' : 'إخراج') .
                        ' ' . $quantity .
                        ' من المنتج: ' . $product['name']
                    );

                    $pdo->commit();

                    set_flash(
                        'success',
                        'تم تسجيل حركة المخزون وتحديث الكمية.'
                    );

                    redirect('stock/index.php');
                }
            }

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'تعذر تسجيل الحركة، حاولي مرة أخرى.';
        }
    }
}

$products = $pdo->query(
    'SELECT id, product_code, name, quantity
     FROM products
     WHERE status = 1
     ORDER BY name'
)->fetchAll();

$movements = $pdo->query(
    'SELECT
        sm.*,
        p.name AS product_name,
        p.product_code,
        u.full_name
     FROM stock_movements sm
     JOIN products p ON p.id = sm.product_id
     LEFT JOIN users u ON u.id = sm.user_id
     ORDER BY sm.created_at DESC
     LIMIT 80'
)->fetchAll();

$page_title = 'حركة المخزون';
$active = 'stock';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>حركة المخزون</h1>
        <p>سجلي الإدخال والإخراج؛ وسيتم احتساب الكمية تلقائيًا.</p>
    </div>
</div>

<?php input_errors($errors); ?>

<section class="card app-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">
        تسجيل حركة جديدة
    </h2>

    <form method="post" class="row g-3" novalidate>
        <?= csrf_field() ?>

        <div class="col-md-5">
            <label class="form-label required" for="product_id">
                المنتج
            </label>

            <select
                class="form-select"
                id="product_id"
                name="product_id"
                required
            >
                <option value="">اختاري المنتج</option>

                <?php foreach ($products as $product): ?>
                    <option
                        value="<?= (int)$product['id'] ?>"
                        <?= (string)$product['id'] === ($_POST['product_id'] ?? '') ? 'selected' : '' ?>
                    >
                        <?= e(
                            $product['product_code'] .
                            ' - ' .
                            $product['name'] .
                            ' (المتاح: ' .
                            $product['quantity'] .
                            ')'
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label required" for="movement_type">
                النوع
            </label>

            <select
                class="form-select"
                id="movement_type"
                name="movement_type"
            >
                <option
                    value="in"
                    <?= ($_POST['movement_type'] ?? '') === 'in' ? 'selected' : '' ?>
                >
                    إدخال
                </option>

                <option
                    value="out"
                    <?= ($_POST['movement_type'] ?? '') === 'out' ? 'selected' : '' ?>
                >
                    إخراج
                </option>
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label required" for="quantity">
                الكمية
            </label>

            <input
                class="form-control"
                type="number"
                min="1"
                id="quantity"
                name="quantity"
                value="<?= old('quantity') ?>"
                required
            >
        </div>

        <div class="col-md-3">
            <label class="form-label" for="notes">
                ملاحظات
            </label>

            <input
                class="form-control"
                id="notes"
                name="notes"
                value="<?= old('notes') ?>"
                maxlength="500"
            >
        </div>

        <div class="col-12">
            <button class="btn btn-primary" type="submit">
                حفظ الحركة
            </button>
        </div>
    </form>
</section>

<section class="card app-card">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h2 class="h5 fw-bold mb-0">
            سجل الحركات
        </h2>
    </div>

    <div class="table-responsive px-4 pb-4">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>المنتج</th>
                    <th>النوع</th>
                    <th>قبل</th>
                    <th>التغير</th>
                    <th>بعد</th>
                    <th>المستخدم</th>
                    <th>ملاحظة</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($movements === []): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            لا توجد حركات مسجلة.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($movements as $m): ?>
                    <tr>
                        <td>
                            <?= e(date('Y/m/d H:i', strtotime($m['created_at']))) ?>
                        </td>

                        <td>
                            <strong>
                                <?= e($m['product_name']) ?>
                            </strong>

                            <br>

                            <small class="text-muted">
                                <?= e($m['product_code']) ?>
                            </small>
                        </td>

                        <td>
                            <?php if ($m['movement_type'] === 'in'): ?>
                                <span class="badge text-bg-success">
                                    إدخال
                                </span>
                            <?php elseif ($m['movement_type'] === 'out'): ?>
                                <span class="badge text-bg-danger">
                                    إخراج
                                </span>
                            <?php else: ?>
                                <span class="badge text-bg-warning">
                                    تعديل
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?= (int)$m['previous_quantity'] ?>
                        </td>

                        <td
                            class="fw-bold <?= (int)$m['quantity_change'] >= 0 ? 'text-success' : 'text-danger' ?>"
                        >
                            <?= (int)$m['quantity_change'] >= 0 ? '+' : '' ?>
                            <?= (int)$m['quantity_change'] ?>
                        </td>

                        <td>
                            <?= (int)$m['new_quantity'] ?>
                        </td>

                        <td>
                            <?= e($m['full_name'] ?? '—') ?>
                        </td>

                        <td>
                            <?= e($m['notes'] ?? '—') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>