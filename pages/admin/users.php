<?php
if (!Auth::requireAdmin()) {
    return;
}

if (requestMethod() === 'POST' && isset($pageParams['userId'])) {
    if (!verifyCsrf()) {
        redirectTo('/admin/users');
        return;
    }

    $targetId = (int) $pageParams['userId'];
    $user = currentUser();

    if ($targetId === (int) $user['id']) {
        setFlash('error', lang('msg.user_self_protect'));
        redirectTo('/admin/users');
        return;
    }

    if ($targetId <= 0 || !User::find($targetId)) {
        setFlash('error', lang('error.404_title'));
        redirectTo('/admin/users');
        return;
    }

    $role = postParam('role') === 'admin' ? 'admin' : 'customer';
    $isActive = (int) postParam('is_active', 1) === 1 ? 1 : 0;

    User::updateRoleAndStatus($targetId, $role, $isActive);
    setFlash('success', lang('msg.user_updated'));
    redirectTo('/admin/users');
    return;
}

$users = User::all();
$title = lang('admin.users.title');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.users.total', ['count' => count($users)]) ?></p>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= elang('admin.users.id') ?></th>
                <th><?= elang('admin.users.user') ?></th>
                <th><?= elang('admin.users.email') ?></th>
                <th><?= elang('admin.users.role_status') ?></th>
                <th><?= elang('admin.users.joined') ?></th>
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
                        <?php if ((int) $u['id'] === (int) currentUser()['id']): ?>
                            <span class="tag tag-success"><?= e(statusText($u['role'])) ?> <?= elang('admin.users.you') ?></span>
                        <?php else: ?>
                            <form action="<?= e(siteUrl('/admin/users/' . $u['id'] . '/update')) ?>" method="POST" class="inline-edit-form">
                                <?= csrfInput() ?>
                                <select name="role" aria-label="User role">
                                    <option value="customer" <?= $u['role'] === 'customer' ? 'selected' : '' ?>><?= elang('status.customer') ?></option>
                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>><?= elang('status.admin') ?></option>
                                </select>
                                <select name="is_active" aria-label="Account status">
                                    <option value="1" <?= (int) $u['is_active'] === 1 ? 'selected' : '' ?>><?= elang('status.active') ?></option>
                                    <option value="0" <?= (int) $u['is_active'] === 0 ? 'selected' : '' ?>><?= elang('status.disabled') ?></option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-secondary"><?= elang('cart.update') ?></button>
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

<?php require rootPath('includes/admin_footer.php'); ?>
