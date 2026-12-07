<div class="container page-content">
    <div class="breadcrumb mb-3">
        <a href="<?= url('admin_dashboard.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="content-block">
        <div class="block-header">
            <div>
                <h2><i class="fa-solid fa-hospital text-danger"></i> Hospital Accreditation & Verification</h2>
                <p class="text-muted">Review institutional healthcare commission licences, verify authentic hospitals, or revoke credentials.</p>
            </div>
            <div class="filter-pills">
                <a href="<?= url('admin_hospitals.php') ?>" class="btn btn-sm <?= empty($currentFilter) ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
                <a href="<?= url('admin_hospitals.php') ?>?status=pending" class="btn btn-sm <?= $currentFilter === 'pending' ? 'btn-primary' : 'btn-outline-secondary' ?>">Pending</a>
                <a href="<?= url('admin_hospitals.php') ?>?status=verified" class="btn btn-sm <?= $currentFilter === 'verified' ? 'btn-primary' : 'btn-outline-secondary' ?>">Verified</a>
                <a href="<?= url('admin_hospitals.php') ?>?status=rejected" class="btn btn-sm <?= $currentFilter === 'rejected' ? 'btn-primary' : 'btn-outline-secondary' ?>">Rejected</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Hospital Name</th>
                        <th>City / Province</th>
                        <th>Licence Number</th>
                        <th>Trust Score</th>
                        <th>Status</th>
                        <th>Licence PDF</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($hospitals)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No hospital records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($hospitals as $h): ?>
                            <tr>
                                <td>
                                    <strong><?= e($h->hospital_name) ?></strong><br>
                                    <small class="text-muted"><i class="fa-solid fa-envelope"></i> <?= e($h->email) ?> | <i class="fa-solid fa-phone"></i> <?= e($h->phone) ?></small>
                                </td>
                                <td><?= e($h->city_name) ?>, <?= e($h->province) ?></td>
                                <td><code><?= e($h->licence_no) ?></code></td>
                                <td>
                                    <span class="score-pill"><?= (int)$h->trust_score ?>/100</span>
                                </td>
                                <td>
                                    <span class="status-pill status-<?= e($h->verification_status) ?>">
                                        <?= ucfirst(e($h->verification_status)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($h->licence_file)): ?>
                                        <a href="<?= e(url($h->licence_file)) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                            <i class="fa-solid fa-file-pdf"></i> View PDF
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons-inline">
                                        <?php if ($h->verification_status !== 'verified'): ?>
                                            <form action="<?= url('admin_hospitals.php') ?>" method="POST" style="display:inline;">
                                                <input type="hidden" name="form_action" value="verify_hospital">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="hospital_id" value="<?= (int)$h->id ?>">
                                                <input type="hidden" name="decision" value="verified">
                                                <button type="submit" class="btn btn-sm btn-success" title="Accredit Hospital"><i class="fa-solid fa-check"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($h->verification_status !== 'rejected'): ?>
                                            <form action="<?= url('admin_hospitals.php') ?>" method="POST" style="display:inline;">
                                                <input type="hidden" name="form_action" value="verify_hospital">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="hospital_id" value="<?= (int)$h->id ?>">
                                                <input type="hidden" name="decision" value="rejected">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Reject / Revoke"><i class="fa-solid fa-ban"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
