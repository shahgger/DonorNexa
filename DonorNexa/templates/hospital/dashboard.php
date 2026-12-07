<div class="container page-content">
    <div class="dashboard-header">
        <div>
            <h1 class="dashboard-title"><i class="fa-solid fa-hospital text-danger"></i> <?= e($hospital->hospital_name) ?></h1>
            <p class="text-muted">
                <i class="fa-solid fa-certificate"></i> Licence: <code><?= e($hospital->licence_no) ?></code>
                &nbsp;|&nbsp;
                <i class="fa-solid fa-location-dot"></i> <?= e($hospital->city_name) ?>
                &nbsp;|&nbsp;
                <i class="fa-solid fa-shield-halved text-success"></i> Trust Score: <strong><?= (int)$hospital->trust_score ?>/100</strong>
            </p>
        </div>

        <div>
            <button type="button" class="btn btn-danger btn-lg pulse-glow" onclick="document.getElementById('createRequestCard').scrollIntoView({behavior: 'smooth'})">
                <i class="fa-solid fa-circle-plus"></i> Broadcast Emergency Blood Request
            </button>
        </div>
    </div>

    <!-- Blood Inventory Stock Grid -->
    <div class="inventory-section mt-4">
        <div class="section-title-row">
            <h2><i class="fa-solid fa-boxes-stacked text-primary"></i> Hospital Blood Bank Inventory Stock</h2>
            <small class="text-muted">Auto-replenished on verified donation completion</small>
        </div>
        <div class="inventory-grid">
            <?php foreach ($bloodGroups as $bg): ?>
                <?php
                $stock = 0;
                foreach ($inventory as $inv) {
                    if ($inv['blood_group'] === $bg) {
                        $stock = (int)$inv['units_available'];
                        break;
                    }
                }
                ?>
                <div class="inventory-pill-card <?= $stock < 3 ? 'low-stock' : '' ?>">
                    <span class="inv-bg"><?= e($bg) ?></span>
                    <span class="inv-units"><?= $stock ?> <small>units</small></span>
                    <?php if ($stock < 3): ?>
                        <span class="badge-critical-stock"><i class="fa-solid fa-triangle-exclamation"></i> Low</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Create Request Card (Section 4.3 & 5: Anti-misuse max 3 critical requests) -->
    <div class="card mt-4 p-4 request-form-card" id="createRequestCard">
        <div class="card-header-styled">
            <h3><i class="fa-solid fa-bullhorn text-danger"></i> Raise New Emergency Blood Request</h3>
            <p class="text-muted">The DonorNexa matching engine will instantly scan all eligible registered donors, compute multi-factor scores, and dispatch emergency alerts.</p>
        </div>

        <?php if ($hospital->open_critical_count >= 3): ?>
            <div class="alert alert-warning mt-3">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <strong>Anti-Misuse Policy Active:</strong> Your hospital has <?= $hospital->open_critical_count ?> open Critical requests. You can only create Urgent or Normal requests until open critical requests are fulfilled or resolved.
            </div>
        <?php endif; ?>

        <form action="<?= url('hospital_dashboard.php') ?>" method="POST" class="mt-3">
            <input type="hidden" name="form_action" value="create_request">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-row">
                <div class="form-group col">
                    <label for="req_bg"><i class="fa-solid fa-droplet text-danger"></i> Blood Group Needed *</label>
                    <select id="req_bg" name="blood_group" class="form-control" required>
                        <option value="">Select Blood Group</option>
                        <?php foreach ($bloodGroups as $bg): ?>
                            <option value="<?= $bg ?>"><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col">
                    <label for="req_units"><i class="fa-solid fa-box-open"></i> Units Needed *</label>
                    <input type="number" id="req_units" name="units_needed" min="1" max="10" value="1" class="form-control" required>
                </div>

                <div class="form-group col">
                    <label for="req_urgency"><i class="fa-solid fa-bell"></i> Urgency Priority *</label>
                    <select id="req_urgency" name="urgency" class="form-control" required>
                        <option value="Normal">Normal (Elective surgery / Planned transfusion)</option>
                        <option value="Urgent">Urgent (Needed within 12-24 hours)</option>
                        <option value="Critical" <?= $hospital->open_critical_count >= 3 ? 'disabled' : '' ?>>
                            Critical (Trauma / ICU / Code Red emergency) <?= $hospital->open_critical_count >= 3 ? '(Limit Reached)' : '' ?>
                        </option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col">
                    <label for="req_required_by"><i class="fa-solid fa-clock"></i> Required By Date & Time *</label>
                    <input type="datetime-local" id="req_required_by" name="required_by" class="form-control" required>
                </div>

                <div class="form-group col">
                    <label for="req_notes"><i class="fa-solid fa-notes-medical"></i> Department / Ward / Case Notes</label>
                    <input type="text" id="req_notes" name="ward_notes" class="form-control" placeholder="e.g. ICU Bed 4, Cardiac OT, Trauma triage...">
                </div>
            </div>

            <button type="submit" class="btn btn-danger btn-lg mt-2">
                <i class="fa-solid fa-tower-broadcast"></i> Match & Broadcast Request to Donors
            </button>
        </form>
    </div>

    <!-- Active and Past Requests Table -->
    <div class="content-block mt-4">
        <div class="block-header">
            <h2><i class="fa-solid fa-list-check text-primary"></i> Broadcasted Requests & Responses</h2>
        </div>

        <?php if (empty($requests)): ?>
            <p class="text-muted">No blood requests created yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Req #</th>
                            <th>Blood Group</th>
                            <th>Urgency</th>
                            <th>Units Needed</th>
                            <th>Fulfilled</th>
                            <th>Required By</th>
                            <th>Status</th>
                            <th>Donors Responded</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td>#<?= (int)$r['id'] ?></td>
                                <td><span class="blood-badge-sm"><?= e($r['blood_group']) ?></span></td>
                                <td>
                                    <span class="urgency-badge badge-<?= strtolower(e($r['urgency'])) ?>">
                                        <?= e($r['urgency']) ?>
                                    </span>
                                </td>
                                <td><?= (int)$r['units_needed'] ?> units</td>
                                <td>
                                    <strong><?= (int)$r['units_fulfilled'] ?></strong> / <?= (int)$r['units_needed'] ?>
                                </td>
                                <td><?= e($r['required_by']) ?></td>
                                <td>
                                    <span class="status-pill status-<?= e($r['status']) ?>">
                                        <?= ucfirst(e($r['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= (int)$r['accepted_count'] ?></strong> accepted (<?= (int)$r['match_count'] ?> notified)
                                </td>
                                <td>
                                    <a href="<?= url('hospital_request.php?id=' . (int)$r['id']) ?>" class="btn btn-sm btn-primary">
                                        <i class="fa-solid fa-users-viewfinder"></i> View Donors
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
