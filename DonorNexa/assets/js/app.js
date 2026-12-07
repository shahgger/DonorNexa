/**
 * DonorNexa - Core Frontend Script
 * Handles real-time countdown timers, live Fetch/AJAX polling for stats
 * and active emergencies, debounced donor search, tabs, and modals.
 */

document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initCountdownTimers();
    initLiveStatsPolling();
    initDonorSearchDebounce();
});

function getBaseUrl() {
    return (window.DonorNexaConfig && window.DonorNexaConfig.baseUrl) ? window.DonorNexaConfig.baseUrl : '';
}

// Mobile Navigation Toggle
function initMobileNav() {
    const toggle = document.getElementById('mobileNavToggle');
    const nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            const isExpanded = nav.classList.toggle('show');
            toggle.setAttribute('aria-expanded', isExpanded);
        });
    }
}

// Section 4.1: Live Countdown Timers for Active Emergencies
function initCountdownTimers() {
    const timerElements = document.querySelectorAll('.countdown-timer');

    function updateTimers() {
        timerElements.forEach(el => {
            let seconds = parseInt(el.getAttribute('data-seconds'), 10);
            if (isNaN(seconds) || seconds <= 0) {
                el.innerHTML = '<span class="text-danger"><i class="fa-solid fa-triangle-exclamation"></i> EXPIRED</span>';
                return;
            }

            const hrs = Math.floor(seconds / 3600);
            const mins = Math.floor((seconds % 3600) / 60);
            const secs = seconds % 60;

            const pad = (n) => String(n).padStart(2, '0');
            el.innerHTML = `<i class="fa-solid fa-clock"></i> ${pad(hrs)}h ${pad(mins)}m ${pad(secs)}s`;

            // Decrement
            el.setAttribute('data-seconds', seconds - 1);
        });
    }

    updateTimers();
    setInterval(updateTimers, 1000);
}

// Section 4.1: Live AJAX Statistics Polling (every 30 seconds)
function initLiveStatsPolling() {
    const statActive = document.getElementById('statActiveRequests');
    const statDonors = document.getElementById('statRegisteredDonors');
    const statUnits = document.getElementById('statUnitsFulfilled');
    const statHospitals = document.getElementById('statVerifiedHospitals');

    if (!statActive) return;

    function fetchStats() {
        const url = getBaseUrl() + '/api/stats.php';
        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data && data.status === 'success') {
                    if (statActive) statActive.textContent = data.data.active_requests;
                    if (statDonors) statDonors.textContent = data.data.registered_donors;
                    if (statUnits) statUnits.textContent = data.data.units_fulfilled;
                    if (statHospitals) statHospitals.textContent = data.data.verified_hospitals;
                }
            })
            .catch(err => {
                console.warn('Stats fetch notice: ' + err.message);
            });
    }

    setInterval(fetchStats, 30000);
}

// Section 6: Live Donor Search with Debounce
function initDonorSearchDebounce() {
    const bgSelect = document.getElementById('searchBloodGroup');
    const citySelect = document.getElementById('searchCity');
    const keywordInput = document.getElementById('searchKeyword');
    const resultsArea = document.getElementById('searchResultsArea');

    if (!bgSelect || !resultsArea) return;

    let debounceTimer = null;

    function doSearch() {
        const bg = bgSelect.value;
        const cityId = citySelect.value;
        const q = keywordInput.value.trim();

        resultsArea.innerHTML = '<div class="text-center py-4"><i class="fa-solid fa-spinner fa-spin text-danger fa-2x"></i><p class="text-muted mt-2">Searching eligible verified donors...</p></div>';

        const params = new URLSearchParams();
        if (bg) params.append('blood_group', bg);
        if (cityId) params.append('city_id', cityId);
        if (q) params.append('q', q);

        const url = getBaseUrl() + '/api/donors.php?' + params.toString();

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data && data.status === 'success' && data.data) {
                    renderSearchResults(data.data);
                } else {
                    resultsArea.innerHTML = '<p class="text-center text-muted py-4">No matching donors found.</p>';
                }
            })
            .catch(err => {
                resultsArea.innerHTML = '<p class="text-center text-danger py-4">Error loading donors.</p>';
            });
    }

    function renderSearchResults(donors) {
        if (!donors.length) {
            resultsArea.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-user-xmark fa-2x mb-2"></i><p>No eligible donors found with the chosen criteria.</p></div>';
            return;
        }

        let html = `
            <div class="table-responsive mt-3">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Donor Name</th>
                            <th>Blood Group</th>
                            <th>City</th>
                            <th>Availability</th>
                            <th>Contact Phone</th>
                            <th>Next Eligible Date</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        donors.forEach(d => {
            html += `
                <tr>
                    <td><strong>${escapeHtml(d.name)}</strong></td>
                    <td><span class="blood-badge-sm">${escapeHtml(d.blood_group)}</span></td>
                    <td>${escapeHtml(d.city)}, ${escapeHtml(d.province)}</td>
                    <td><span class="status-pill status-active">Available</span></td>
                    <td><code>${escapeHtml(d.masked_phone)}</code> <small class="text-muted">(Masked)</small></td>
                    <td><small class="text-muted">${escapeHtml(d.eligible_again)}</small></td>
                </tr>
            `;
        });

        html += `</tbody></table></div>`;
        resultsArea.innerHTML = html;
    }

    function scheduleSearch() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(doSearch, 350); // 350ms debounce
    }

    bgSelect.addEventListener('change', scheduleSearch);
    citySelect.addEventListener('change', scheduleSearch);
    keywordInput.addEventListener('input', scheduleSearch);
}

// Utility: HTML Escaper for XSS Defense
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Registration Tab Switcher
function switchRegisterTab(tab, btnElement) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));

    if (btnElement) btnElement.classList.add('active');

    const target = document.getElementById(tab + 'TabContent');
    if (target) target.classList.add('active');
}

// Password Visibility Toggle
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<i class="fa-solid fa-eye-slash"></i>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<i class="fa-solid fa-eye"></i>';
    }
}

// Modals: Donor Decline Modal
function openDeclineModal(matchId) {
    const modal = document.getElementById('declineModal');
    const input = document.getElementById('modalDeclineMatchId');
    if (modal && input) {
        input.value = matchId;
        modal.style.display = 'flex';
    }
}

function closeDeclineModal() {
    const modal = document.getElementById('declineModal');
    if (modal) modal.style.display = 'none';
}

// Modals: Hospital Complete Donation Modal
function openCompleteModal(matchId, donorName) {
    const modal = document.getElementById('completeModal');
    const input = document.getElementById('modalMatchId');
    const nameSpan = document.getElementById('modalDonorName');
    if (modal && input) {
        input.value = matchId;
        if (nameSpan) nameSpan.textContent = donorName;
        modal.style.display = 'flex';
    }
}

function closeCompleteModal() {
    const modal = document.getElementById('completeModal');
    if (modal) modal.style.display = 'none';
}

// Close any open modal with the Escape key or by clicking the dark backdrop
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeDeclineModal();
        closeCompleteModal();
    }
});
document.addEventListener('click', function (e) {
    if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
        e.target.style.display = 'none';
    }
});
