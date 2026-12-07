<?php
$user = $currentUser ?? null;
// Highlight the link of the page we are on
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$isActive = function (string ...$pages) use ($currentPage): string {
    return in_array($currentPage, $pages, true) ? ' is-active' : '';
};
?>
<div class="topline">
    <div class="container topline-inner">
        <span><i class="fa-solid fa-circle pulse-dot"></i> National emergency blood network &middot; Pakistan</span>
        <span class="topline-urdu">خون کا عطیہ &bull; زندگی کی امید</span>
    </div>
</div>
<header class="site-header" role="banner">
    <div class="container header-container">
        <a href="<?= url('') ?>" class="brand-logo" aria-label="DonorNexa Homepage">
            <span class="logo-mark"><i class="fa-solid fa-droplet"></i></span>
            <span class="logo-text">
                <span class="logo-title">DonorNexa</span>
                <span class="logo-subtitle">Blood coordination ledger</span>
            </span>
        </a>

        <button class="mobile-toggle" id="mobileNavToggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="mainNav">
            <i class="fa-solid fa-bars"></i>
        </button>

        <nav class="main-navigation" role="navigation" id="mainNav" aria-label="Main">
            <ul class="nav-menu">
                <li><a href="<?= url('') ?>" class="nav-link<?= $isActive('index.php') ?>">Home</a></li>
                <li><a href="<?= url('index.php') ?>#emergencies" class="nav-link">Emergencies</a></li>
                <li><a href="<?= url('compatibility.php') ?>" class="nav-link<?= $isActive('compatibility.php') ?>">Compatibility</a></li>

                <?php if ($user): ?>
                    <?php if ($user->role === 'donor'): ?>
                        <li><a href="<?= url('donor_dashboard.php') ?>" class="nav-link highlight<?= $isActive('donor_dashboard.php') ?>"><i class="fa-solid fa-hand-holding-heart"></i> Donor Portal</a></li>
                    <?php elseif ($user->role === 'hospital'): ?>
                        <li><a href="<?= url('hospital_dashboard.php') ?>" class="nav-link highlight<?= $isActive('hospital_dashboard.php', 'hospital_request.php') ?>"><i class="fa-solid fa-hospital"></i> Hospital Portal</a></li>
                    <?php elseif ($user->role === 'admin'): ?>
                        <li><a href="<?= url('admin_dashboard.php') ?>" class="nav-link highlight<?= $isActive('admin_dashboard.php', 'admin_hospitals.php', 'admin_users.php', 'admin_audit_logs.php', 'admin_settings.php') ?>"><i class="fa-solid fa-gauge-high"></i> Admin Control</a></li>
                    <?php endif; ?>

                    <li class="user-dropdown">
                        <span class="user-greeting">
                            <span class="user-initial"><?= e(strtoupper(substr($user->name, 0, 1))) ?></span>
                            <span><?= e($user->name) ?></span>
                            <small class="role-badge role-<?= e($user->role) ?>"><?= e(ucfirst($user->role)) ?></small>
                        </span>
                        <a href="<?= url('logout.php') ?>" class="btn btn-ghost btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="<?= url('login.php') ?>" class="btn btn-ghost btn-sm<?= $isActive('login.php') ?>">Sign In</a></li>
                    <li><a href="<?= url('register.php') ?>" class="btn btn-primary btn-sm">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
