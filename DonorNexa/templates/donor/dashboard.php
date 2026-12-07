<div class="container page-content">
    <div class="dashboard-header">
        <div class="user-profile-badge">
            <div class="avatar-wrapper">
                <?php if (!empty($donor->photo) && file_exists(APP_ROOT . '/' . $donor->photo)): ?>
                    <img src="<?= e(url($donor->photo)) ?>" alt="Donor Photo" class="profile-avatar">
                <?php else: ?>
                    <div class="profile-avatar-placeholder">
                        <i class="fa-solid fa-user"></i>
                    </div>
                <?php endif; ?>
                <span class="blood-type-tag"><?= e($donor->blood_group) ?></span>
            </div>
            <div>
                <h1 class="dashboard-title"><?= e($donor->name) ?></h1>
                <p class="text-muted">
                    <i class="fa-solid fa-location-dot"></i> <?= e($donor->city_name) ?>, <?= e($donor->province) ?>
                    &nbsp;|&nbsp;
                    <i class="fa-solid fa-cake-candles"></i> Age: <?= $donor->getAge() ?> yrs
                    &nbsp;|&nbsp;
                    <i class="fa-solid fa-weight-scale"></i> <?= $donor->weight ?> kg
                </p>
            </div>
        </div>

        <div class="status-action-pill">
            <div class="availability-status">
                <span class="status-indicator <?= $donor->is_available ? 'active' : 'inactive' ?>"></span>
                <span>Status: <strong><?= $donor->is_available ? 'Available to Donate' : 'Unavailable' ?></strong></span>
            </div>
            <form action="<?= url('donor_dashboard.php') ?>" method="POST" style="margin: 0;">
                <input type="hidden" name="form_action" value="toggle_availability">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="btn btn-sm <?= $donor->is_available ? 'btn-outline-secondary' : 'btn-success' ?>">
                    <i class="fa-solid fa-power-off"></i> <?= $donor->is_available ? 'Mark Unavailable' : 'Mark Available' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Eligibility & Biological Cooldown Status Banner -->
    <div class="cooldown-banner-card <?= $donor->isMedicallyEligible($cooldownDays) ? 'eligible' : 'cooldown' ?>">
        <div class="banner-icon">
            <i class="fa-solid <?= $donor->isMedicallyEligible($cooldownDays) ? 'fa-circle-check text-success' : 'fa-hourglass-half text-warning' ?> fa-2x"></i>
        </div>
        <div class="banner-details">
            <h3>Medical Cooldown & Eligibility Status</h3>
            <p>
                <strong>Last Donation Date:</strong> <?= $donor->last_donation_date ? e($donor->last_donation_date) : 'No recorded donations yet (Ready)' ?><br>
                <strong>Automatic "Eligible Again On" Date:</strong> <span class="highlight-date"><?= $donor->getEligibleAgainDate($cooldownDays) ?></span>
                <?php if ($donor->last_donation_date && $donor->getDaysSinceLastDonation() < $cooldownDays): ?>
                    <span class="badge badge-warning">(<?= $cooldownDays - $donor->getDaysSinceLastDonation() ?> days remaining in biological recovery)</span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Earned Badges Showcase (Section 4.2: 1st, 5th, 10th donation) -->
    <div class="badges-showcase-card mt-4">
        <h3><i class="fa-solid fa-award text-gold"></i> Life Saver Badges Earned (<?= (int)$donor->total_donations ?> Lifetime Donations)</h3>
        <div class="badges-flex">
            <?php if (empty($badges)): ?>
                <p class="text-muted">Complete your first blood donation to unlock the <strong>First Pulse (Bronze)</strong> badge!</p>
            <?php else: ?>
                <?php foreach ($badges as $b): ?>
                    <div class="badge-item <?= e($b['class']) ?>">
                        <div class="badge-icon"><i class="fa-solid <?= e($b['icon']) ?>"></i></div>
                        <div class="badge-info">
                            <h4><?= e($b['title']) ?></h4>
                            <p><?= e($b['desc']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Matched Emergency Requests (Section 4.2) -->
    <div class="content-block mt-4">
        <div class="block-header">
            <h2><i class="fa-solid fa-bell text-danger"></i> Matched Blood Requests For You</h2>
            <p class="text-muted">Smart algorithms matched your blood group (<?= e($donor->blood_group) ?>) with verified hospital emergencies.</p>
        </div>

        <?php if (empty($matches)): ?>
            <div class="card p-4 text-center">
                <i class="fa-solid fa-inbox fa-3x text-muted mb-2"></i>
                <p class="text-muted">No pending emergency matches at this moment. You will be notified when a patient in your area needs your blood group.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hospital</th>
                            <th>Urgency</th>
                            <th>Required By</th>
                            <th>Match Score</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matches as $m): ?>
                            <tr>
                                <td>
                                    <strong><?= e($m['hospital_name']) ?></strong><br>
                                    <small class="text-muted"><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?></small>
                                </td>
                                <td>
                                    <span class="urgency-badge badge-<?= strtolower(e($m['urgency'])) ?>">
                                        <?= e($m['urgency']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= e($m['required_by']) ?>
                                </td>
                                <td>
                                    <span class="score-pill"><?= number_format((float)$m['score'], 0) ?> pts</span>
                                </td>
                                <td>
                                    <span class="status-pill status-<?= e($m['match_status']) ?>">
                                        <?= ucfirst(e($m['match_status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($m['match_status'] === 'notified'): ?>
                                        <div class="action-buttons-inline">
                                            <form action="<?= url('donor_dashboard.php') ?>" method="POST" style="display:inline;">
                                                <input type="hidden" name="form_action" value="respond_match">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="match_id" value="<?= (int)$m['match_id'] ?>">
                                                <input type="hidden" name="action" value="accept">
                                                <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Confirm acceptance of this emergency request?')">
                                                    <i class="fa-solid fa-check"></i> Accept
                                                </button>
                                            </form>

                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="openDeclineModal(<?= (int)$m['match_id'] ?>)">
                                                <i class="fa-solid fa-xmark"></i> Decline
                                            </button>
                                        </div>
                                    <?php elseif ($m['match_status'] === 'accepted'): ?>
                                        <span class="text-success"><i class="fa-solid fa-circle-check"></i> Contact shared with hospital</span>
                                    <?php elseif ($m['match_status'] === 'donated'): ?>
                                        <span class="text-primary"><i class="fa-solid fa-heart"></i> Donated & verified</span>
                                    <?php else: ?>
                                        <span class="text-muted"><?= ucfirst(e($m['match_status'])) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Donation History -->
    <div class="content-block mt-4">
        <div class="block-header">
            <h2><i class="fa-solid fa-clock-rotate-left text-primary"></i> Verified Donation History</h2>
        </div>
        <?php if (empty($history)): ?>
            <p class="text-muted">No completed donations on record yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Hospital</th>
                            <th>Blood Group</th>
                            <th>Units Donated</th>
                            <th>Verification</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td><?= e($h['donated_on']) ?></td>
                                <td><strong><?= e($h['hospital_name']) ?></strong> (<?= e($h['city_name']) ?>)</td>
                                <td><span class="blood-badge-sm"><?= e($h['blood_group']) ?></span></td>
                                <td><?= (int)$h['units'] ?> unit(s)</td>
                                <td><span class="badge badge-success"><i class="fa-solid fa-shield-halved"></i> Verified by <?= e($h['verifier_name'] ?? 'Hospital Admin') ?></span></td>
                                <td><?= e($h['notes'] ?? 'Standard donation') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Profile & Photo Modal / Card -->
    <div class="card mt-4 p-4">
        <h3><i class="fa-solid fa-user-pen"></i> Update Profile & Photo</h3>
        <form action="<?= url('donor_dashboard.php') ?>" method="POST" enctype="multipart/form-data" class="mt-3">
            <input type="hidden" name="form_action" value="update_profile">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="form-row">
                <div class="form-group col">
                    <label for="p_weight">Current Weight (kg)</label>
                    <input type="number" step="0.5" id="p_weight" name="weight" class="form-control" value="<?= $donor->weight ?>" required>
                </div>
                <div class="form-group col">
                    <label for="p_phone">Mobile Number</label>
                    <input type="text" id="p_phone" name="phone" class="form-control" value="<?= e($donor->phone) ?>" required>
                </div>
                <div class="form-group col">
                    <label for="p_photo">Profile Photo (JPG/PNG, max 2MB)</label>
                    <input type="file" id="p_photo" name="photo" class="form-control" accept="image/jpeg,image/png">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Profile Updates</button>
        </form>
    </div>
</div>

<!-- Decline Reason Modal -->
<div id="declineModal" class="modal-backdrop" style="display:none;">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Decline Blood Request</h3>
            <button type="button" class="close-modal" onclick="closeDeclineModal()">&times;</button>
        </div>
        <form action="<?= url('donor_dashboard.php') ?>" method="POST">
            <input type="hidden" name="form_action" value="respond_match">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="match_id" id="modalDeclineMatchId" value="">
            <input type="hidden" name="action" value="decline">
            <div class="form-group">
                <label for="decline_reason">Optional Reason for Declining:</label>
                <select name="decline_reason" id="decline_reason" class="form-control">
                    <option value="Temporarily unwell / fever">Temporarily unwell / fever</option>
                    <option value="Traveling out of city">Traveling out of city</option>
                    <option value="Work / Exam commitment">Work / Exam commitment</option>
                    <option value="Donated elsewhere recently">Donated elsewhere recently</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline-secondary" onclick="closeDeclineModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Decline</button>
            </div>
        </form>
    </div>
</div>
