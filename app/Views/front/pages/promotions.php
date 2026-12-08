<main class="cp-section">
    <div class="cp-container cp-catalog">
        <div class="cp-page-heading cp-catalog-heading">
            <p class="cp-eyebrow">BONS PLANS CAREERPULSE</p>
            <h1>Promotions en cours</h1>
            <p class="cp-muted">Découvrez les campagnes et leurs codes de réduction disponibles actuellement.</p>
        </div>
        <div class="cp-grid-courses">
            <?php foreach ($promotions as $promotion): ?>
                <article class="cp-course-card">
                    <div class="cp-course-body">
                        <p class="cp-eyebrow">-<?= (int) $promotion['discount_percent'] ?> %</p>
                        <h2><?= e($promotion['name']) ?></h2>
                        <p class="cp-muted"><?= e($promotion['description'] ?? '') ?></p>
                        <p>Code promo : <strong><?= e($promotion['promo_code']) ?></strong></p>
                        <p class="cp-muted">Valable jusqu’au <?= e(date('d/m/Y', strtotime($promotion['end_date']))) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (!$promotions): ?>
            <div class="cp-panel"><p>Aucune promotion disponible actuellement. Revenez bientôt !</p></div>
        <?php endif; ?>
        <p class="cp-muted">Les codes sont affichés à titre informatif selon les conditions de chaque campagne.</p>
    </div>
</main>
