<div class="container page-content">
    <div class="page-header text-center">
        <span class="section-tag"><i class="fa-solid fa-dna"></i> Medical Guidelines</span>
        <h1 class="page-title">ABO & Rh Blood Compatibility Guide</h1>
        <p class="page-subtitle">Full scientific ABO and Rhesus compatibility matrix implemented data-driven in DonorNexa.</p>
    </div>

    <div class="compatibility-grid-card">
        <div class="table-responsive">
            <table class="compatibility-table">
                <thead>
                    <tr>
                        <th class="matrix-corner">Donor ↓ \ Recipient →</th>
                        <?php foreach ($groups as $grp): ?>
                            <th class="bg-header"><?= e($grp) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $donor): ?>
                        <tr>
                            <td class="donor-cell">
                                <strong><?= e($donor) ?></strong>
                                <?php if ($donor === 'O-'): ?>
                                    <span class="badge-mini text-danger">Universal Donor</span>
                                <?php endif; ?>
                            </td>
                            <?php foreach ($groups as $recipient): ?>
                                <?php $isComp = !empty($matrix[$donor][$recipient]); ?>
                                <td class="compat-cell <?= $isComp ? 'cell-match' : 'cell-mismatch' ?>">
                                    <?php if ($isComp): ?>
                                        <i class="fa-solid fa-circle-check"></i>
                                    <?php else: ?>
                                        <span class="cell-cross">&times;</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="facts-grid mt-4">
        <div class="fact-card">
            <h3><i class="fa-solid fa-hand-holding-droplet text-danger"></i> O Negative (O-)</h3>
            <p><strong>Universal Red Cell Donor:</strong> Can donate to any of the 8 blood types. Vital during trauma emergencies before patient blood typing is ready.</p>
        </div>
        <div class="fact-card">
            <h3><i class="fa-solid fa-heart-circle-check text-primary"></i> AB Positive (AB+)</h3>
            <p><strong>Universal Red Cell Recipient:</strong> Can receive packed red blood cells from all 8 blood groups safely.</p>
        </div>
        <div class="fact-card">
            <h3><i class="fa-solid fa-clock-rotate-left text-success"></i> 90-Day Cooldown</h3>
            <p><strong>Biological Safety:</strong> Ensures the donor's body fully replenishes hemoglobin, ferritin, and red blood cells prior to subsequent donations.</p>
        </div>
    </div>
</div>
