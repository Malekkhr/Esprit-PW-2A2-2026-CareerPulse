<div class="adm-head">
    <div>
        <p class="adm-eyebrow">FIDÉLITÉ CAREERPULSE</p>
        <h1 class="adm-title">Récompenses &amp; coupons</h1>
        <p class="adm-sub">Vérifiez un code présenté par un étudiant et enregistrez son utilisation une seule fois.</p>
    </div>
</div>

<section class="adm-card" style="margin-bottom:20px">
    <h2 class="adm-strong" style="margin:0 0 12px">Valider une remise</h2>
    <form method="post" action="<?= e(route('admin/rewards')) ?>" class="adm-toolbar">
        <?= csrf_input() ?>
        <label class="sr-only" for="reward-coupon-code">Code de réduction</label>
        <input class="adm-input" id="reward-coupon-code" type="text" name="coupon_code" maxlength="20" placeholder="Ex. CP5-8A31FD290C" autocomplete="off" required>
        <button class="adm-btn adm-btn--primary" type="submit">Vérifier et marquer utilisé</button>
    </form>
    <p class="adm-sub" style="margin:10px 0 0">Après avoir accordé la réduction lors de l’inscription, validez son code ici. Un code déjà utilisé sera refusé.</p>
</section>

<section class="adm-card">
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Étudiant</th><th>Récompense</th><th>Code</th><th>Émise le</th><th>État</th></tr></thead>
            <tbody>
            <?php if (empty($coupons)): ?>
                <tr><td colspan="5" class="adm-empty">Aucun code de réduction n’a encore été débloqué.</td></tr>
            <?php endif; ?>
            <?php foreach ($coupons as $coupon): ?>
                <tr>
                    <td><span class="adm-strong"><?= e($coupon['username']) ?></span><small><?= e($coupon['email']) ?></small></td>
                    <td><?= (int) $coupon['reward_percent'] ?> %</td>
                    <td><code><?= e($coupon['coupon_code']) ?></code></td>
                    <td><?= e($coupon['granted_at']) ?></td>
                    <td>
                        <?php if ($coupon['redeemed_at'] !== null): ?>
                            <span class="adm-badge adm-badge--off">Utilisé</span>
                            <small><?= e($coupon['redeemed_at']) ?> · <?= e($coupon['redeemed_by_name'] ?? '') ?></small>
                        <?php else: ?>
                            <span class="adm-badge adm-badge--ok">Disponible</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
