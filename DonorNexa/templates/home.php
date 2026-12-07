<!-- Hero -->
<section class="hero-section">
    <div class="container hero-grid">
        <div class="hero-content">
            <span class="eyebrow"><span class="pulse-dot"></span> Emergency Blood Coordination Network</span>
            <h1 class="hero-title">
                Connecting donors.<br>
                <em>Bridging lives.</em><br>
                Saving hope.
            </h1>
            <p class="hero-description">
                A fair, privacy-first portal that links verified Pakistani hospitals with eligible donors in minutes &mdash;
                without donor fatigue, leaked phone numbers or two donors rushing to the same bed.
            </p>
            <p class="hero-urdu">ہر قطرہ خون ایک زندگی ہے</p>
            <div class="hero-actions">
                <a href="<?= url('register.php') ?>" class="btn btn-primary btn-lg"><i class="fa-solid fa-heart-pulse"></i> Register as a Donor</a>
                <a href="#emergencies" class="btn btn-outline-secondary btn-lg"><i class="fa-solid fa-clock"></i> Live Emergencies</a>
            </div>
        </div>

        <aside class="hero-visual" aria-label="How a request is matched">
            <div class="ledger-card">
                <div class="ledger-head">
                    <span>Match Ledger</span>
                    <span class="live-chip"><span class="pulse-dot"></span> Live</span>
                </div>
                <ol class="ledger-steps">
                    <li>
                        <span class="step-no">01</span>
                        <div><strong>Hospital broadcasts</strong><small>Blood group, units, urgency, deadline</small></div>
                    </li>
                    <li>
                        <span class="step-no">02</span>
                        <div><strong>Engine ranks donors</strong><small>Exact match +40 &middot; same city +30 &middot; recency &middot; reliability</small></div>
                    </li>
                    <li>
                        <span class="step-no">03</span>
                        <div><strong>Donor accepts</strong><small>Phone revealed only now &mdash; and audited</small></div>
                    </li>
                    <li>
                        <span class="step-no">04</span>
                        <div><strong>Donation verified</strong><small>Inventory refilled, 90-day cooldown starts</small></div>
                    </li>
                </ol>
                <div class="ledger-groups">
                    <?php foreach (['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'] as $g): ?>
                        <span class="blood-stamp"><?= e($g) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    </div>
</section>

<!-- Live Statistics Bar (Loaded & Polled via AJAX) -->
<section class="stats-section">
    <div class="container stats-grid" id="statsGrid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-bell-concierge text-danger"></i></div>
            <div class="stat-value" id="statActiveRequests"><?= e($stats['active_requests'] ?? '0') ?></div>
            <div class="stat-label">Active Emergencies</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-users text-primary"></i></div>
            <div class="stat-value" id="statRegisteredDonors"><?= e($stats['registered_donors'] ?? '0') ?></div>
            <div class="stat-label">Verified Donors</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-shield-heart text-success"></i></div>
            <div class="stat-value" id="statUnitsFulfilled"><?= e($stats['units_fulfilled'] ?? '0') ?></div>
            <div class="stat-label">Blood Units Donated</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-hospital text-info"></i></div>
            <div class="stat-value" id="statVerifiedHospitals"><?= e($stats['verified_hospitals'] ?? '0') ?></div>
            <div class="stat-label">Verified Hospitals</div>
        </div>
    </div>
</section>

<!-- Public Active Emergencies Board -->
<!-- Specification 4.1: Public "Active Emergencies" board showing blood group, city, urgency, and countdown timer only. NO patient names or phone numbers! -->
<section class="emergencies-section" id="emergencies">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag"><i class="fa-solid fa-triangle-exclamation"></i> Real-time Triage</span>
                <h2 class="section-title">Public Active Emergencies Board</h2>
                <p class="section-desc">Showing verified active urgent requests with countdown timers. Patient privacy is protected.</p>
            </div>
            <div class="refresh-indicator">
                <i class="fa-solid fa-rotate spin-on-fetch"></i> Live Auto-Updates
            </div>
        </div>

        <div class="emergencies-grid" id="emergenciesGrid">
            <?php if (empty($emergencies)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-circle-check text-success fa-3x"></i>
                    <h3>No Active Critical Emergencies at this Moment</h3>
                    <p>All emergency blood demands are currently matched or fulfilled. Stay registered to receive alerts!</p>
                </div>
            <?php else: ?>
                <?php foreach ($emergencies as $em): ?>
                    <article class="emergency-card urgency-<?= strtolower(e($em['urgency'])) ?>">
                        <div class="card-top">
                            <span class="blood-badge"><?= e($em['blood_group']) ?></span>
                            <span class="urgency-badge badge-<?= strtolower(e($em['urgency'])) ?>">
                                <i class="fa-solid fa-circle-dot"></i> <?= e($em['urgency']) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="em-meta">
                                <div><i class="fa-solid fa-location-dot"></i> <strong>City:</strong> <?= e($em['city_name']) ?>, <?= e($em['province']) ?></div>
                                <div><i class="fa-solid fa-box-open"></i> <strong>Units Needed:</strong> <?= (int)$em['units_needed'] - (int)$em['units_fulfilled'] ?> unit(s)</div>
                            </div>
                            <div class="countdown-wrapper">
                                <span class="countdown-label"><i class="fa-solid fa-hourglass-half"></i> Countdown to Expiry:</span>
                                <div class="countdown-timer" data-seconds="<?= (int)$em['seconds_remaining'] ?>">
                                    Calculating...
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="<?= url('login.php') ?>" class="btn btn-sm btn-outline-danger w-100">
                                <i class="fa-solid fa-hand-holding-medical"></i> Respond as Donor
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Live Donor Search with Debounce -->
<section class="donor-search-section">
    <div class="container">
        <div class="search-box-card">
            <div class="search-header">
                <h2><i class="fa-solid fa-magnifying-glass-location text-danger"></i> Find Available Donors Near You</h2>
                <p>Filter registered voluntary donors ready for humanitarian donation.</p>
            </div>
            <form id="donorSearchForm" class="search-filters-grid" onsubmit="event.preventDefault();">
                <div class="form-group">
                    <label for="searchBloodGroup">Blood Group</label>
                    <select id="searchBloodGroup" class="form-control">
                        <option value="">All Blood Groups</option>
                        <?php foreach ($bloodGroups as $bg): ?>
                            <option value="<?= e($bg) ?>"><?= e($bg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="searchCity">City</label>
                    <select id="searchCity" class="form-control">
                        <option value="">All Pakistani Cities</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['city_name']) ?> (<?= e($c['province']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="searchKeyword">Donor Name or Keyword</label>
                    <input type="text" id="searchKeyword" class="form-control" placeholder="Search by name...">
                </div>
            </form>

            <div id="searchResultsArea" class="search-results-table-wrap">
                <p class="text-muted text-center py-3">Type or select a filter above for live debounced donor lookup.</p>
            </div>
        </div>
    </div>
</section>
