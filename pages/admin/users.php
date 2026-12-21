<?php
if (!Auth::requireAdmin()) {
    return;
}

if (request_method() === 'POST' && isset($routeParams['userId'])) {
    if (!verify_csrf_request()) {
        redirect_to('/admin/users');
        return;
    }

    $targetId = (int) $routeParams['userId'];
    $currentUser = auth_user();

    if ($targetId === (int) $currentUser['id']) {
        flash('error', __('msg.user_self_protect'));
        redirect_to('/admin/users');
        return;
    }

    $role = post_value('role') === 'admin' ? 'admin' : 'customer';
    $isActive = (int) post_value('is_active', 1) === 1 ? 1 : 0;

    User::updateRoleAndStatus($targetId, $role, $isActive);
    flash('success', __('msg.user_updated'));
    redirect_to('/admin/users');
    return;
}

$users = User::all();
$title = __('admin.users.title');

require base_path('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= e__('admin.users.total', ['count' => count($users)]) ?></p>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= e__('admin.users.id') ?></th>
                <th><?= e__('admin.users.user') ?></th>
                <th><?= e__('admin.users.email') ?></th>
                <th><?= e__('admin.users.role_status') ?></th>
                <th><?= e__('admin.users.joined') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><span class="muted">#<?= (int) $u['id'] ?></span></td>
                    <td>
                        <div class="user-cell">
                            <span class="user-cell-avatar"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></span>
                            <strong><?= e($u['name']) ?></strong>
                        </div>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <?php if ((int) $u['id'] === (int) auth_user()['id']): ?>
                            <span class="tag tag-success"><?= e(translate_status($u['role'])) ?> <?= e__('admin.users.you') ?></span>
                        <?php else: ?>
                            <form action="<?= e(url('/admin/users/' . $u['id'] . '/update')) ?>" method="POST" class="inline-edit-form">
                                <?= csrf_field() ?>
                                <select name="role" aria-label="User role">
                                    <option value="customer" <?= $u['role'] === 'customer' ? 'selected' : '' ?>><?= e__('status.customer') ?></option>
                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>><?= e__('status.admin') ?></option>
                                </select>
                                <select name="is_active" aria-label="Account status">
                                    <option value="1" <?= (int) $u['is_active'] === 1 ? 'selected' : '' ?>><?= e__('status.active') ?></option>
                                    <option value="0" <?= (int) $u['is_active'] === 0 ? 'selected' : '' ?>><?= e__('status.disabled') ?></option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-secondary"><?= e__('cart.update') ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td class="muted"><?= e($u['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require base_path('includes/admin_footer.php'); ?>
