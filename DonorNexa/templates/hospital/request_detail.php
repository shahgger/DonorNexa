<div class="container page-content">
    <div class="breadcrumb mb-3">
        <a href="<?= url('hospital_dashboard.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to Hospital Dashboard</a>
    </div>

    <!-- Request Overview Card -->
    <div class="request-summary-card">
        <div class="summary-main">
            <span class="blood-badge-lg"><?= e($request->blood_group) ?></span>
            <div>
                <h2>Emergency Request #<?= (int)$request->id ?></h2>
                <p class="text-muted">
                    <strong>Urgency:</strong> <span class="urgency-badge badge-<?= strtolower(e($request->urgency)) ?>"><?= e($request->urgency) ?></span>
                    &nbsp;|&nbsp;
                    <strong>Required By:</strong> <?= e($request->required_by) ?>
                    &nbsp;|&nbsp;
                    <strong>Ward/Notes:</strong> <?= e($request->ward_notes ?? 'None provided') ?>
                </p>
            </div>
        </div>

        <div class="summary-status-wrap">
            <div class="units-progress-pill">
                <span class="count"><?= (int)$request->units_fulfilled ?> / <?= (int)$request->units_needed ?></span>
                <span class="label">Units Fulfilled</span>
            </div>

            <?php if ($request->status === 'open'): ?>
                <form action="<?= url('hospital_request.php?id=' . (int)$request->id) ?>" method="POST" onsubmit="return confirm('Cancelling an emergency request lowers hospital trust score. Are you sure?');">
                    <input type="hidden" name="form_action" value="cancel_request">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="request_id" value="<?= (int)$request->id ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="fa-solid fa-ban"></i> Cancel Request
                    </button>
                </form>
            <?php else: ?>
                <span class="status-pill status-<?= e($request->status) ?>"><?= ucfirst(e($request->status)) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Ranked Donors List (Section 4.3: donor phone stays masked until donor accepts!) -->
    <div class="content-block mt-4">
        <div class="block-header">
            <div>
                <h3><i class="fa-solid fa-ranking-star text-gold"></i> Algorithmic Ranked Matched Donors</h3>
                <p class="text-muted">Ranked by Exact Match, Geographic Proximity, Cooldown Recency, and Historic Reliability.</p>
            </div>
            <div class="privacy-notice">
                <i class="fa-solid fa-lock text-success"></i> <strong>Privacy Protocol:</strong> Phone numbers are masked until the donor accepts. Contact reveal events are permanently audited.
            </div>
        </div>

        <?php if (empty($matches)): ?>
            <div class="card p-4 text-center">
                <i class="fa-solid fa-user-slash fa-3x text-muted mb-2"></i>
                <p>No donors currently matched for this query.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank & Match Score</th>
                            <th>Donor Name</th>
                            <th>Blood Group</th>
                            <th>City</th>
                            <th>Response Status</th>
                            <th>Donor Contact Info</th>
                            <th>Verification Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matches as $idx => $m): ?>
                            <?php $isAccepted = ($m['status'] === 'accepted' || $m['status'] === 'donated'); ?>
                            <tr class="<?= $isAccepted ? 'row-accepted' : '' ?>">
                                <td>
                                    <span class="rank-index">#<?= $idx + 1 ?></span>
                                    <span class="score-pill"><?= number_format((float)$m['score'], 1) ?> pts</span>
                                </td>
                                <td>
                                    <strong><?= e($m['donor_name']) ?></strong>
                                </td>
                                <td>
                                    <span class="blood-badge-sm"><?= e($m['donor_blood_group']) ?></span>
                                </td>
                                <td><?= e($m['donor_city']) ?></td>
                                <td>
                                    <span class="status-pill status-<?= e($m['status']) ?>">
                                        <?= ucfirst(e($m['status'])) ?>
                                    </span>
                                    <?php if ($m['status'] === 'declined' && !empty($m['decline_reason'])): ?>
                                        <br><small class="text-muted">(<?= e($m['decline_reason']) ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isAccepted): ?>
                                        <div class="revealed-contact">
                                            <span class="contact-number"><i class="fa-solid fa-phone text-success"></i> <strong><?= e($m['phone']) ?></strong></span>
                                            <span class="badge badge-success-outline"><i class="fa-solid fa-unlock"></i> Revealed & Audited</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="masked-contact" title="Masked until donor accepts to prevent unsolicited calls">
                                            <i class="fa-solid fa-lock"></i>
                                            <?= preg_match('/^(\d{4})-(.*?)(\d{4})$/', $m['phone'], $matchesPhone) ? $matchesPhone[1] . '-***' . $matchesPhone[3] : '03XX-*******' ?>
                                            <small class="text-muted d-block">(Masked)</small>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($m['status'] === 'accepted'): ?>
                                        <button type="button" class="btn btn-sm btn-success" onclick="openCompleteModal(<?= (int)$m['id'] ?>, '<?= e(addslashes($m['donor_name'])) ?>')">
                                            <i class="fa-solid fa-heart-circle-check"></i> Mark Donated
                                        </button>
                                    <?php elseif ($m['status'] === 'donated'): ?>
                                        <span class="text-success"><i class="fa-solid fa-check-double"></i> Donation Verified</span>
                                    <?php else: ?>
                                        <span class="text-muted">Awaiting donor</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Mark Donation Completed -->
<div id="completeModal" class="modal-backdrop" style="display:none;">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Verify Blood Donation</h3>
            <button type="button" class="close-modal" onclick="closeCompleteModal()">&times;</button>
        </div>
        <form action="<?= url('hospital_request.php?id=' . (int)$request->id) ?>" method="POST">
            <input type="hidden" name="form_action" value="complete_donation">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="match_id" id="modalMatchId" value="">
            <input type="hidden" name="request_id" value="<?= (int)$request->id ?>">

            <p>You are certifying that donor <strong id="modalDonorName"></strong> has successfully completed screening and donated blood at your facility.</p>

            <div class="form-group">
                <label for="donation_units">Units Collected:</label>
                <input type="number" id="donation_units" name="units" value="1" min="1" max="5" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="donation_notes">Clinical Transfusion / Bag ID Notes:</label>
                <input type="text" id="donation_notes" name="notes" placeholder="e.g. Bag #PK-7821, standard screening negative" class="form-control">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline-secondary" onclick="closeCompleteModal()">Cancel</button>
                <button type="submit" class="btn btn-success">
                    <i class="fa-solid fa-circle-check"></i> Certify & Update Inventory
                </button>
            </div>
        </form>
    </div>
</div>
