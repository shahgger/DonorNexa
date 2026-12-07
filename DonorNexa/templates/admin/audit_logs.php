<div class="container page-content">
    <div class="breadcrumb mb-3">
        <a href="<?= url('admin_dashboard.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="content-block">
        <div class="block-header">
            <div>
                <h2><i class="fa-solid fa-shield-halved text-success"></i> Full System Audit Trail & Traceability</h2>
                <p class="text-muted">Immutable log of state changes, match requests, donation verifications, and donor privacy reveal events.</p>
            </div>
            <a href="<?= url('admin_export.php') ?>?type=audit" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-download"></i> Export Audit Logs CSV
            </a>
        </div>

        <form action="<?= url('admin_audit_logs.php') ?>" method="GET" class="filter-form-inline mb-3">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search target entity, details..." value="<?= e($search ?? '') ?>">
            <select name="action" class="form-control form-control-sm">
                <option value="">All Actions</option>
                <option value="USER_LOGIN" <?= ($currentAction === 'USER_LOGIN') ? 'selected' : '' ?>>USER_LOGIN</option>
                <option value="REGISTER_DONOR" <?= ($currentAction === 'REGISTER_DONOR') ? 'selected' : '' ?>>REGISTER_DONOR</option>
                <option value="REGISTER_HOSPITAL" <?= ($currentAction === 'REGISTER_HOSPITAL') ? 'selected' : '' ?>>REGISTER_HOSPITAL</option>
                <option value="VERIFY_HOSPITAL" <?= ($currentAction === 'VERIFY_HOSPITAL') ? 'selected' : '' ?>>VERIFY_HOSPITAL</option>
                <option value="CREATE_BLOOD_REQUEST" <?= ($currentAction === 'CREATE_BLOOD_REQUEST') ? 'selected' : '' ?>>CREATE_BLOOD_REQUEST</option>
                <option value="ACCEPT_MATCH" <?= ($currentAction === 'ACCEPT_MATCH') ? 'selected' : '' ?>>ACCEPT_MATCH</option>
                <option value="REVEAL_DONOR_CONTACT" <?= ($currentAction === 'REVEAL_DONOR_CONTACT') ? 'selected' : '' ?>>REVEAL_DONOR_CONTACT</option>
                <option value="COMPLETE_DONATION" <?= ($currentAction === 'COMPLETE_DONATION') ? 'selected' : '' ?>>COMPLETE_DONATION</option>
                <option value="CANCEL_REQUEST" <?= ($currentAction === 'CANCEL_REQUEST') ? 'selected' : '' ?>>CANCEL_REQUEST</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Log ID</th>
                        <th>Timestamp</th>
                        <th>Initiator User</th>
                        <th>Action Performed</th>
                        <th>Target Entity</th>
                        <th>Previous State</th>
                        <th>New Value / Payload</th>
                        <th>Origin IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No audit logs matching query.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td>#<?= (int)$l->id ?></td>
                                <td><small><?= e($l->created_at) ?></small></td>
                                <td>
                                    <strong><?= e($l->user_name ?? 'Guest/System') ?></strong>
                                    <?php if ($l->user_role): ?>
                                        <small class="role-badge role-<?= e($l->user_role) ?>"><?= ucfirst(e($l->user_role)) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= e($l->action) ?></code></td>
                                <td><span class="entity-badge"><?= e($l->entity) ?></span></td>
                                <td><small class="text-muted"><?= e($l->old_value ?? '-') ?></small></td>
                                <td><small class="text-dark"><?= e($l->new_value ?? '-') ?></small></td>
                                <td><small class="text-muted"><?= e($l->ip_address) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination-row mt-3">
                <span>Page <?= $currentPage ?> of <?= $totalPages ?></span>
                <div class="pagination-buttons">
                    <?php if ($currentPage > 1): ?>
                        <a href="<?= url('admin_audit_logs.php') ?>?page=<?= $currentPage - 1 ?>&action=<?= urlencode($currentAction ?? '') ?>&q=<?= urlencode($search ?? '') ?>" class="btn btn-sm btn-outline-secondary">Previous</a>
                    <?php endif; ?>
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= url('admin_audit_logs.php') ?>?page=<?= $currentPage + 1 ?>&action=<?= urlencode($currentAction ?? '') ?>&q=<?= urlencode($search ?? '') ?>" class="btn btn-sm btn-outline-secondary">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
