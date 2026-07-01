<div class="page-heading">
    <div>
        <h1>إضافة مستخدم</h1>
        <p>يمكن للمسؤول تحديد الدور عند الإنشاء.</p>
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

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label required" for="full_name">
                الاسم الكامل
            </label>

            <input
                class="form-control"
                id="full_name"
                name="full_name"
                value="<?= old('full_name') ?>"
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
                value="<?= old('email') ?>"
                required
                maxlength="150"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label required" for="password">
                كلمة المرور
            </label>

            <input
                class="form-control"
                type="password"
                id="password"
                name="password"
                required
                minlength="8"
            >
        </div>

        <div class="col-md-6">
            <label class="form-label required" for="confirm_password">
                تأكيد كلمة المرور
            </label>

            <input
                class="form-control"
                type="password"
                id="confirm_password"
                name="confirm_password"
                required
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
                    <?= ($_POST['role'] ?? '') === 'user' ? 'selected' : '' ?>
                >
                    مستخدم عادي
                </option>

                <option
                    value="admin"
                    <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>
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
                    <?= (!is_post_request() || isset($_POST['status'])) ? 'checked' : '' ?>
                >

                <label class="form-check-label" for="status">
                    الحساب نشط
                </label>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-primary">
            إضافة المستخدم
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