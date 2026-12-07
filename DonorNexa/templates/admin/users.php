<div class="container page-content">
    <div class="breadcrumb mb-3">
        <a href="<?= url('admin_dashboard.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="content-block">
        <div class="block-header">
            <div>
                <h2><i class="fa-solid fa-users text-primary"></i> User Directory & Access Management</h2>
                <p class="text-muted">Manage system users, oversee access roles, and block fraudulent or abusive accounts.</p>
            </div>

            <!-- Search and Filter Bar -->
            <form action="<?= url('admin_users.php') ?>" method="GET" class="filter-form-inline">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name or email..." value="<?= e($search ?? '') ?>">
                <select name="role" class="form-control form-control-sm">
                    <option value="">All Roles</option>
                    <option value="donor" <?= ($role === 'donor') ? 'selected' : '' ?>>Donors</option>
                    <option value="hospital" <?= ($role === 'hospital') ? 'selected' : '' ?>>Hospitals</option>
                    <option value="admin" <?= ($role === 'admin') ? 'selected' : '' ?>>Admins</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Name</th>
                        <th>Email Address</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?= (int)$u->id ?></td>
                                <td><strong><?= e($u->name) ?></strong></td>
                                <td><?= e($u->email) ?></td>
                                <td>
                                    <span class="role-badge role-<?= e($u->role) ?>">
                                        <?= ucfirst(e($u->role)) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-pill status-<?= e($u->status) ?>">
                                        <?= ucfirst(e($u->status)) ?>
                                    </span>
                                </td>
                                <td><small><?= e($u->created_at) ?></small></td>
                                <td>
                                    <?php if ($u->role !== 'admin'): ?>
                                        <form action="<?= url('admin_users.php') ?>" method="POST" style="display:inline;">
                                            <input type="hidden" name="form_action" value="toggle_user_status">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="user_id" value="<?= (int)$u->id ?>">
                                            <?php if ($u->status === 'blocked'): ?>
                                                <input type="hidden" name="status" value="active">
                                                <button type="submit" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-user-check"></i> Unblock</button>
                                            <?php else: ?>
                                                <input type="hidden" name="status" value="blocked">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Block this user?')"><i class="fa-solid fa-user-slash"></i> Block</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted"><i class="fa-solid fa-shield"></i> Protected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination-row mt-3">
                <span>Page <?= $currentPage ?> of <?= $totalPages ?></span>
                <div class="pagination-buttons">
                    <?php if ($currentPage > 1): ?>
                        <a href="<?= url('admin_users.php') ?>?page=<?= $currentPage - 1 ?>&role=<?= urlencode($role ?? '') ?>&q=<?= urlencode($search ?? '') ?>" class="btn btn-sm btn-outline-secondary">Previous</a>
                    <?php endif; ?>
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= url('admin_users.php') ?>?page=<?= $currentPage + 1 ?>&role=<?= urlencode($role ?? '') ?>&q=<?= urlencode($search ?? '') ?>" class="btn btn-sm btn-outline-secondary">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
