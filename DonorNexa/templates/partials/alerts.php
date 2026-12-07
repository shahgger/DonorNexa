<?php if (!empty($flashSuccess) || !empty($flashError) || !empty($flashInfo)): ?>
<div class="container alerts-container" role="region" aria-live="polite">
    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="alert">
            <i class="fa-solid fa-circle-check"></i>
            <div><?= e($flashSuccess) ?></div>
            <button type="button" class="close-alert" onclick="this.parentElement.remove()" aria-label="Close alert">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <div><?= $flashError /* contains <br> between validation errors (built server-side) */ ?></div>
            <button type="button" class="close-alert" onclick="this.parentElement.remove()" aria-label="Close alert">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashInfo)): ?>
        <div class="alert alert-info" role="alert">
            <i class="fa-solid fa-circle-info"></i>
            <div><?= e($flashInfo) ?></div>
            <button type="button" class="close-alert" onclick="this.parentElement.remove()" aria-label="Close alert">&times;</button>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>
