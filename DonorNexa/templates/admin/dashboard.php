<div class="container page-content">
    <div class="dashboard-header">
        <div>
            <h1 class="dashboard-title"><i class="fa-solid fa-gauge-high text-danger"></i> Mission Control & Analytics</h1>
            <p class="text-muted">DonorNexa Central Administration and Real-time Healthcare Intelligence</p>
        </div>
        <div class="action-buttons-inline">
            <a href="<?= url('admin_export.php') ?>?type=requests" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-file-csv"></i> Export Requests CSV</a>
            <a href="<?= url('admin_export.php') ?>?type=donors" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-file-csv"></i> Export Donors CSV</a>
            <a href="<?= url('admin_export.php') ?>?type=audit" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-file-csv"></i> Export Audit Logs CSV</a>
        </div>
    </div>

    <!-- Quick Stat Counters -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-bell-concierge text-danger"></i></div>
            <div class="stat-value"><?= (int)$stats['active_requests'] ?></div>
            <div class="stat-label">Active Emergencies</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-users text-primary"></i></div>
            <div class="stat-value"><?= (int)$stats['registered_donors'] ?></div>
            <div class="stat-label">Registered Donors</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-hospital text-info"></i></div>
            <div class="stat-value"><?= (int)$stats['verified_hospitals'] ?></div>
            <div class="stat-label">Verified Hospitals</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-percent text-success"></i></div>
            <div class="stat-value"><?= $fulfilmentRate ?>%</div>
            <div class="stat-label">Fulfilment Rate</div>
        </div>
    </div>

    <!-- Dynamic Analytics Charts (Section 4.4 Requirement) -->
    <div class="charts-grid mb-4">
        <!-- Chart 1: Blood Group Demand vs Supply -->
        <div class="card p-3">
            <div class="chart-header">
                <h3><i class="fa-solid fa-chart-column text-danger"></i> Blood Group Demand vs. Supply</h3>
                <small class="text-muted">Total units needed vs available in blood banks</small>
            </div>
            <div class="chart-container" style="position: relative; height:280px;">
                <canvas id="demandSupplyChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Requests Per Week -->
        <div class="card p-3">
            <div class="chart-header">
                <h3><i class="fa-solid fa-chart-line text-primary"></i> Requests Per Week Trend</h3>
                <small class="text-muted">Weekly volume of emergency broadcasts</small>
            </div>
            <div class="chart-container" style="position: relative; height:280px;">
                <canvas id="weeklyRequestsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Admin Navigation Quick Tabs -->
    <div class="admin-quick-links mb-4">
        <a href="<?= url('admin_hospitals.php') ?>" class="admin-pill-link">
            <i class="fa-solid fa-hospital-user"></i> Hospital Verification Queue
            <?php if (!empty($pendingHospitals)): ?>
                <span class="badge badge-warning"><?= count($pendingHospitals) ?> Pending</span>
            <?php endif; ?>
        </a>
        <a href="<?= url('admin_users.php') ?>" class="admin-pill-link"><i class="fa-solid fa-users-gear"></i> User Directory & Access</a>
        <a href="<?= url('admin_audit_logs.php') ?>" class="admin-pill-link"><i class="fa-solid fa-shield-halved"></i> Audit Trail & Traceability</a>
        <a href="<?= url('admin_settings.php') ?>" class="admin-pill-link"><i class="fa-solid fa-sliders"></i> Business Rules & Cooldown Settings</a>
    </div>

    <!-- Pending Hospital Approvals Table -->
    <?php if (!empty($pendingHospitals)): ?>
        <div class="content-block mb-4">
            <div class="block-header">
                <h2><i class="fa-solid fa-clock-rotate-left text-warning"></i> Pending Hospital License Verifications</h2>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hospital Name</th>
                            <th>City</th>
                            <th>Licence No.</th>
                            <th>Licence Document</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingHospitals as $ph): ?>
                            <tr>
                                <td><strong><?= e($ph->hospital_name) ?></strong></td>
                                <td><?= e($ph->city_name) ?></td>
                                <td><code><?= e($ph->licence_no) ?></code></td>
                                <td>
                                    <?php if (!empty($ph->licence_file)): ?>
                                        <a href="<?= e(url($ph->licence_file)) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                            <i class="fa-solid fa-file-pdf"></i> View PDF
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">No file</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form action="<?= url('admin_hospitals.php') ?>" method="POST" style="display:inline;">
                                        <input type="hidden" name="form_action" value="verify_hospital">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="hospital_id" value="<?= (int)$ph->id ?>">
                                        <input type="hidden" name="decision" value="verified">
                                        <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i> Verify</button>
                                    </form>
                                    <form action="<?= url('admin_hospitals.php') ?>" method="POST" style="display:inline;">
                                        <input type="hidden" name="form_action" value="verify_hospital">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="hospital_id" value="<?= (int)$ph->id ?>">
                                        <input type="hidden" name="decision" value="rejected">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-xmark"></i> Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Recent Audit Activity -->
    <div class="content-block">
        <div class="block-header">
            <h2><i class="fa-solid fa-list-ul text-secondary"></i> Recent System Audit Logs</h2>
            <a href="<?= url('admin_audit_logs.php') ?>" class="btn btn-sm btn-outline-primary">View All Logs</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Target Entity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentAudits as $log): ?>
                        <tr>
                            <td><small><?= e($log->created_at) ?></small></td>
                            <td><?= e($log->user_name ?? 'System/Guest') ?></td>
                            <td><code><?= e($log->action) ?></code></td>
                            <td><?= e($log->entity) ?></td>
                            <td><small><?= e($log->new_value ?? $log->old_value ?? '-') ?></small></td>
                            <td><small><?= e($log->ip_address) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart initialization script -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    if (typeof Chart === "undefined") { return; } // offline: CDN not loaded
    Chart.defaults.font.family = "Manrope, system-ui, sans-serif";
    Chart.defaults.color = "#3a3d45";
    // 1. Demand vs Supply Chart
    var demandData = <?= json_encode($demandSupply) ?>;
    var bgLabels = demandData.map(function(item) { return item.blood_group; });
    var demandedUnits = demandData.map(function(item) { return parseInt(item.units_demanded) || 0; });
    var suppliedUnits = demandData.map(function(item) { return parseInt(item.units_supplied) || 0; });

    var ctxDemand = document.getElementById('demandSupplyChart').getContext('2d');
    new Chart(ctxDemand, {
        type: 'bar',
        data: {
            labels: bgLabels,
            datasets: [
                {
                    label: 'Units Demanded (Requests)',
                    data: demandedUnits,
                    backgroundColor: 'rgba(155, 28, 44, 0.85)',
                    borderColor: '#6e1320',
                    borderWidth: 1.5,
                    borderRadius: 2
                },
                {
                    label: 'Units in Stock (Supply)',
                    data: suppliedUnits,
                    backgroundColor: 'rgba(46, 107, 79, 0.85)',
                    borderColor: '#1f4d38',
                    borderWidth: 1.5,
                    borderRadius: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // 2. Weekly Requests Chart
    var weeklyData = <?= json_encode($requestsPerWeek) ?>;
    var weekLabels = weeklyData.map(function(w) { return 'Week ' + w.year_week; });
    var weekCounts = weeklyData.map(function(w) { return parseInt(w.request_count) || 0; });

    var ctxWeekly = document.getElementById('weeklyRequestsChart').getContext('2d');
    new Chart(ctxWeekly, {
        type: 'line',
        data: {
            labels: weekLabels,
            datasets: [{
                label: 'Broadcasted Requests',
                data: weekCounts,
                borderColor: '#2f5476',
                backgroundColor: 'rgba(47, 84, 118, 0.12)',
                borderWidth: 3,
                fill: true,
                tension: 0.35,
                pointRadius: 5,
                pointBackgroundColor: '#2f5476'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
</script>
