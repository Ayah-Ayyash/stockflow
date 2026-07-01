<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = Database::connect();

$users = $pdo->query(
    'SELECT id, full_name, email, role, status, created_at 
     FROM users 
     ORDER BY created_at DESC'
)->fetchAll();

$page_title = 'المستخدمون';
$active = 'users';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>المستخدمون والصلاحيات</h1>
        <p>إدارة الحسابات وتحديد مسؤول أو مستخدم عادي.</p>
    </div>

    <a class="btn btn-primary" href="<?= e(url('users/create.php')) ?>">
        <i class="bi bi-person-plus ms-1"></i>
        إضافة مستخدم
    </a>
</div>

<section class="card app-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>الاسم</th>
                    <th>البريد</th>
                    <th>الدور</th>
                    <th>الحالة</th>
                    <th>تاريخ الإنشاء</th>
                    <th>إجراءات</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-bold">
                            <?= e($u['full_name']) ?>

                            <?php if ((int)$u['id'] === (int)current_user()['id']): ?>
                                <span class="small text-muted">(أنتِ)</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?= e($u['email']) ?>
                        </td>

                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                <?= e(role_label($u['role'])) ?>
                            </span>
                        </td>

                        <td>
                            <?= status_badge($u['status']) ?>
                        </td>

                        <td>
                            <?= e(date('Y/m/d', strtotime($u['created_at']))) ?>
                        </td>

                        <td class="text-nowrap">
                            <a
                                class="btn btn-sm btn-outline-primary"
                                href="<?= e(url('users/edit.php?id=' . $u['id'])) ?>"
                            >
                                <i class="bi bi-pencil"></i>
                            </a>

                            <?php if ((int)$u['id'] !== (int)current_user()['id']): ?>
                                <form
                                    class="d-inline"
                                    method="post"
                                    action="<?= e(url('users/delete.php')) ?>"
                                    data-confirm="هل تريدين حذف حساب هذا المستخدم؟"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$u['id'] ?>"
                                    >

                                    <button class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>