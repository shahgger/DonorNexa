<div class="container page-content">
    <div class="breadcrumb mb-3">
        <a href="<?= url('admin_dashboard.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="card p-4 max-w-700 mx-auto">
        <div class="card-header-styled">
            <h2><i class="fa-solid fa-sliders text-danger"></i> System Business Rules & Parameters</h2>
            <p class="text-muted">Configure operational thresholds for donor eligibility and hospital request limits.</p>
        </div>

        <form action="<?= url('admin_settings.php') ?>" method="POST" class="mt-3">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <?php
            $cooldownVal = 90;
            $criticalMaxVal = 3;
            foreach ($settings as $s) {
                if ($s['setting_key'] === 'cooldown_days') $cooldownVal = (int)$s['setting_value'];
                if ($s['setting_key'] === 'critical_max_open') $criticalMaxVal = (int)$s['setting_value'];
            }
            ?>

            <div class="form-group">
                <label for="cooldown_days"><i class="fa-solid fa-clock-rotate-left"></i> Donor Biological Cooldown (Days)</label>
                <input type="number" id="cooldown_days" name="cooldown_days" class="form-control" value="<?= $cooldownVal ?>" min="30" max="180" required>
                <small class="form-text text-muted">Mandatory rest period required before a donor can be matched for subsequent blood donations (Default: 90 days).</small>
            </div>

            <div class="form-group mt-3">
                <label for="critical_max_open"><i class="fa-solid fa-triangle-exclamation"></i> Hospital Anti-Misuse: Maximum Open Critical Requests</label>
                <input type="number" id="critical_max_open" name="critical_max_open" class="form-control" value="<?= $criticalMaxVal ?>" min="1" max="10" required>
                <small class="form-text text-muted">A hospital cannot raise more than this number of open Critical requests simultaneously to prevent misuse.</small>
            </div>

            <button type="submit" class="btn btn-primary mt-4">
                <i class="fa-solid fa-floppy-disk"></i> Save System Rules
            </button>
        </form>
    </div>
</div>
