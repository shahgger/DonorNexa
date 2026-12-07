<?php
/**
 * Master layout - every page is wrapped in this file.
 * $content is the HTML produced by the page template.
 */
require __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/navbar.php';
require __DIR__ . '/partials/alerts.php';
?>

<main class="main-content" role="main" id="main-content">
    <?= $content ?? '' ?>
</main>

<?php
require __DIR__ . '/partials/footer.php';
