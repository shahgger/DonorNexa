<div class="container page-content">
    <div class="error-box">
        <span class="error-code"><?= e((string)($errorCode ?? 404)) ?></span>
        <h1 class="error-title"><?= e($errorTitle ?? 'Page Not Found') ?></h1>
        <p class="error-message">
            <?= e($errorMessage ?? 'The page you are looking for might have been moved or is unavailable.') ?>
        </p>
        <div class="error-actions">
            <a href="<?= url('') ?>" class="btn btn-primary"><i class="fa-solid fa-house"></i> Return to Home</a>
            <a href="javascript:history.back()" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i> Go Back</a>
        </div>
    </div>
</div>
