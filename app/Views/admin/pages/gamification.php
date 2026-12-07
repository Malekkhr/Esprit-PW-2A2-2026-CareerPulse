<div class="adm-head">
    <div>
        <p class="adm-eyebrow">PROGRESSION ÉTUDIANTE</p>
        <h1 class="adm-title">Centre de gamification</h1>
        <p class="adm-sub">Suivez les points gagnés, corrigez un solde avec un motif et attribuez des badges visibles dans l’espace étudiant.</p>
    </div>
</div>

<section class="gm-metrics" aria-label="Indicateurs de gamification">
    <article class="gm-metric"><span class="gm-metric-icon">👥</span><span><small>Étudiants</small><strong><?= number_format((int) ($metrics['student_count'] ?? 0), 0, ',', ' ') ?></strong></span></article>
    <article class="gm-metric"><span class="gm-metric-icon gm-metric-icon--gold">✦</span><span><small>Points cumulés</small><strong><?= number_format((int) ($metrics['points_total'] ?? 0), 0, ',', ' ') ?></strong></span></article>
    <article class="gm-metric"><span class="gm-metric-icon gm-metric-icon--violet">🏅</span><span><small>Badges attribués</small><strong><?= number_format((int) ($metrics['badge_total'] ?? 0), 0, ',', ' ') ?></strong></span></article>
    <article class="gm-metric"><span class="gm-metric-icon gm-metric-icon--blue">%</span><span><small>Coupons débloqués</small><strong><?= number_format((int) ($metrics['coupon_total'] ?? 0), 0, ',', ' ') ?></strong></span></article>
</section>

<section class="adm-card gm-students-card">
    <div class="gm-section-heading">
        <div><h2>Preuves à vérifier</h2><p class="adm-sub">Les points ne sont ajoutés qu’après validation. Choisissez aussi le badge à remettre à l’étudiant.</p></div>
        <span class="gm-collection-count"><?= count($pendingSubmissions) ?> en attente</span>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table gm-table">
            <thead><tr><th>Étudiant</th><th>Formation</th><th>Preuve</th><th>Reçue le</th><th>Décision et badge</th></tr></thead>
            <tbody>
            <?php if (empty($pendingSubmissions)): ?><tr><td colspan="5" class="adm-empty">Aucune preuve n’attend de validation.</td></tr><?php endif; ?>
            <?php foreach ($pendingSubmissions as $submission): ?>
                <tr>
                    <td><span class="adm-strong"><?= e($submission['username']) ?></span><small><?= e($submission['email']) ?></small></td>
                    <td><?= e($submission['course_title']) ?></td>
                    <td><a class="adm-btn adm-btn--sm" target="_blank" rel="noopener" href="<?= e(route('admin/gamification/evidence', ['id' => (int) $submission['id']])) ?>">Voir la preuve</a><small><?= e($submission['original_name']) ?> · <?= number_format((int) $submission['proof_size'] / 1024, 0) ?> Ko</small></td>
                    <td><?= e($submission['submitted_at']) ?></td>
                    <td>
                        <form method="post" action="<?= e(route('admin/gamification')) ?>" class="adm-game-review">
                            <?= csrf_input() ?><input type="hidden" name="action" value="review_submission"><input type="hidden" name="submission_id" value="<?= (int) $submission['id'] ?>"><input type="hidden" name="decision" value="approve">
                            <label class="sr-only" for="review-badge-<?= (int) $submission['id'] ?>">Badge après validation</label>
                            <select class="adm-select" id="review-badge-<?= (int) $submission['id'] ?>" name="badge_key" required><option value="">Choisir un badge</option><?php foreach ($badges as $badge): ?><option value="<?= e($badge['key']) ?>"><?= e($badge['name']) ?> · <?= e($rarities[$badge['rarity']]['label']) ?></option><?php endforeach; ?></select>
                            <label class="sr-only" for="review-note-<?= (int) $submission['id'] ?>">Note pour l’étudiant</label><input class="adm-input" id="review-note-<?= (int) $submission['id'] ?>" name="review_note" maxlength="250" placeholder="Note (facultative)">
                            <button class="adm-btn adm-btn--primary" type="submit">Valider · +100 pts</button>
                        </form>
                        <form method="post" action="<?= e(route('admin/gamification')) ?>" class="adm-game-review adm-game-review--reject">
                            <?= csrf_input() ?><input type="hidden" name="action" value="review_submission"><input type="hidden" name="submission_id" value="<?= (int) $submission['id'] ?>"><input type="hidden" name="decision" value="reject">
                            <label class="sr-only" for="reject-note-<?= (int) $submission['id'] ?>">Motif du refus</label><input class="adm-input" id="reject-note-<?= (int) $submission['id'] ?>" name="review_note" maxlength="250" placeholder="Motif du refus" required>
                            <button class="adm-btn adm-btn--sm" type="submit">Refuser</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="adm-card gm-badge-card">
    <div class="gm-section-heading">
        <div><h2>Collection de badges</h2><p class="adm-sub">Badges attribués à la validation des preuves. Le token mythique est obtenu par tirage rare.</p></div>
        <span class="gm-collection-count"><?= count($badges) ?> badges disponibles</span>
    </div>
    <div class="gm-badge-gallery">
        <?php foreach ($badges as $badge): ?>
            <article class="gm-badge-art">
                <img src="app/Views/assets/front/img/badges/<?= e($badge['icon']) ?>" alt="Badge <?= e($badge['name']) ?>" width="76" height="76" loading="lazy">
                <div><strong><?= e($badge['name']) ?></strong><small><?= e($badge['description']) ?></small><em class="adm-rarity adm-rarity--<?= e($badge['rarity']) ?>"><?= e($rarities[$badge['rarity']]['label']) ?></em>
                    <?php if (!empty($badge['secret'])): ?>
                        <span>Token secret mythique · pass boutique gratuit pendant 7 jours après activation</span>
                    <?php else: ?>
                        <span>Attribué par l’admin après vérification · repère : <?= (int) ($badge['required'] ?? 0) ?> formation(s)</span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="adm-card gm-students-card">
    <div class="gm-section-heading gm-students-heading">
        <div><h2>Points et badges des étudiants</h2><p class="adm-sub">Les points automatiques et les corrections admin sont additionnés ensemble.</p></div>
        <form class="gm-search" method="get" action="index.php">
            <input type="hidden" name="action" value="admin/gamification">
            <label class="sr-only" for="gm-search">Rechercher un étudiant</label>
            <input class="adm-input" id="gm-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Nom ou e-mail">
            <button class="adm-btn" type="submit">Rechercher</button>
            <?php if ($search !== ''): ?><a class="adm-btn" href="<?= e(route('admin/gamification')) ?>">Effacer</a><?php endif; ?>
        </form>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table gm-table">
            <thead><tr><th>Étudiant</th><th>Points</th><th>Niveau</th><th>Formations</th><th>Badges</th><th>Coupons</th><th>Compte</th><th>Gestion</th></tr></thead>
            <tbody>
            <?php if (empty($students)): ?>
                <tr><td colspan="8" class="adm-empty">Aucun étudiant trouvé.</td></tr>
            <?php endif; ?>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td><span class="adm-strong"><?= e($student['username']) ?></span><small><?= e($student['email']) ?></small></td>
                    <td><strong class="gm-point-total"><?= number_format((int) $student['points'], 0, ',', ' ') ?> pts</strong><small><?= number_format((int) $student['course_points'], 0, ',', ' ') ?> pts formation · <?= (int) $student['manual_points'] >= 0 ? '+' : '' ?><?= number_format((int) $student['manual_points'], 0, ',', ' ') ?> admin</small></td>
                    <td><span class="gm-level-pill"><?= e($student['level_name']) ?></span></td>
                    <td><?= (int) $student['completed_count'] ?></td>
                    <td>
                        <div class="gm-student-badges" aria-label="<?= (int) $student['badge_count'] ?> badge(s) débloqué(s)">
                            <?php foreach ($student['unlocked_badges'] as $unlockedBadge): ?>
                                <img src="app/Views/assets/front/img/badges/<?= e($unlockedBadge['icon']) ?>" alt="<?= e($unlockedBadge['name']) ?>" title="<?= e($unlockedBadge['name']) ?>" width="30" height="34" loading="lazy">
                            <?php endforeach; ?>
                            <?php if (empty($student['unlocked_badges'])): ?><span class="adm-empty">—</span><?php endif; ?>
                        </div>
                        <small><?= (int) $student['badge_count'] ?> badge(s)</small>
                    </td>
                    <td><?= (int) $student['coupon_count'] ?></td>
                    <td><span class="adm-badge <?= $student['status'] === 'active' ? 'adm-badge--ok' : 'adm-badge--off' ?>"><?= $student['status'] === 'active' ? 'Actif' : 'Suspendu' ?></span></td>
                    <td>
                        <details class="gm-actions">
                            <summary class="adm-btn adm-btn--sm">Gérer</summary>
                            <div class="gm-actions-panel">
                                <form method="post" action="<?= e(route('admin/gamification')) ?>" class="gm-action-form">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="gamification_action" value="adjust_points">
                                    <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
                                    <h3>Corriger les points</h3>
                                    <label for="gm-points-<?= (int) $student['id'] ?>">Variation (de −5 000 à +5 000)</label>
                                    <input class="adm-input" id="gm-points-<?= (int) $student['id'] ?>" type="number" name="points_delta" min="-5000" max="5000" step="1" placeholder="Ex. 100 ou -25" required>
                                    <small>Un retrait annule les achats payés les plus récents jusqu’à couvrir le montant (le dernier peut le dépasser). Les articles gratuits restent acquis.</small>
                                    <label for="gm-points-reason-<?= (int) $student['id'] ?>">Motif obligatoire</label>
                                    <input class="adm-input" id="gm-points-reason-<?= (int) $student['id'] ?>" type="text" name="reason" maxlength="180" placeholder="Ex. bonus challenge" required>
                                    <button class="adm-btn adm-btn--primary" type="submit">Enregistrer les points</button>
                                </form>
                                <form method="post" action="<?= e(route('admin/gamification')) ?>" class="gm-action-form">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="gamification_action" value="award_badge">
                                    <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
                                    <h3>Attribuer un badge</h3>
                                    <label for="gm-badge-<?= (int) $student['id'] ?>">Badge</label>
                                    <select class="adm-select" id="gm-badge-<?= (int) $student['id'] ?>" name="badge_key" required>
                                        <option value="">Choisir un badge</option>
                                        <?php foreach ($badges as $badge): ?>
                                            <option value="<?= e($badge['key']) ?>"><?= e($badge['name']) ?> · <?= e($rarities[$badge['rarity']]['label']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="gm-badge-reason-<?= (int) $student['id'] ?>">Message à garder dans le suivi (facultatif)</label>
                                    <input class="adm-input" id="gm-badge-reason-<?= (int) $student['id'] ?>" type="text" name="reason" maxlength="180" placeholder="Ex. réussite du défi hebdomadaire">
                                    <button class="adm-btn adm-btn--primary" type="submit">Attribuer le badge</button>
                                </form>
                                <?php if (!empty($student['unlocked_badges'])): ?>
                                    <form method="post" action="<?= e(route('admin/gamification')) ?>" class="gm-action-form">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="gamification_action" value="remove_badge">
                                        <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
                                        <h3>Retirer un badge</h3>
                                        <label for="gm-remove-badge-<?= (int) $student['id'] ?>">Badge à retirer</label>
                                        <select class="adm-select" id="gm-remove-badge-<?= (int) $student['id'] ?>" name="badge_key" required>
                                            <option value="">Choisir un badge possédé</option>
                                            <?php foreach ($student['unlocked_badges'] as $ownedBadge): ?>
                                                <option value="<?= e($ownedBadge['key']) ?>"><?= e($ownedBadge['name']) ?> · <?= e($rarities[$ownedBadge['rarity']]['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label class="gm-remove-confirm"><input type="checkbox" required> Je confirme le retrait de ce badge.</label>
                                        <small>Si tu retires le Secret doré, son Pass boutique actif sera aussi révoqué.</small>
                                        <button class="adm-btn adm-btn--danger" type="submit">Retirer le badge</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="gm-list-note">Maximum affiché : 150 étudiants. Utilisez la recherche pour retrouver un compte précis.</p>
</section>

<section class="adm-card gm-history-card">
    <div class="gm-section-heading"><div><h2>Badges attribués par l’administration</h2><p class="adm-sub">Les attributions récentes sont historisées avec l’administrateur et le motif.</p></div></div>
    <div class="adm-table-wrap">
        <table class="adm-table gm-history-table">
            <thead><tr><th>Badge</th><th>Étudiant</th><th>Attribué le</th><th>Motif</th><th>Administrateur</th></tr></thead>
            <tbody>
            <?php if (empty($badgeActivity)): ?><tr><td colspan="5" class="adm-empty">Aucun badge manuel attribué pour le moment.</td></tr><?php endif; ?>
            <?php foreach ($badgeActivity as $entry): ?>
                <?php $badgeInfo = array_values(array_filter($badges, static fn (array $badge): bool => $badge['key'] === $entry['badge_key']))[0] ?? null; ?>
                <?php if ($badgeInfo !== null): ?>
                    <tr>
                        <td><span class="gm-history-badge"><img src="app/Views/assets/front/img/badges/<?= e($badgeInfo['icon']) ?>" alt="" width="34" height="38"><strong><?= e($badgeInfo['name']) ?></strong></span></td>
                        <td class="adm-strong"><?= e($entry['student_name']) ?></td>
                        <td><?= e($entry['awarded_at']) ?></td>
                        <td><?= e($entry['reason'] ?? '—') ?></td>
                        <td><?= e($entry['admin_name'] ?? 'Compte admin supprimé') ?></td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="adm-card gm-history-card">
    <div class="gm-section-heading"><div><h2>Historique des corrections de points</h2><p class="adm-sub">Chaque ajout ou retrait conserve son motif et le nom de l’administrateur.</p></div></div>
    <div class="adm-table-wrap">
        <table class="adm-table gm-history-table">
            <thead><tr><th>Date</th><th>Étudiant</th><th>Variation</th><th>Motif</th><th>Administrateur</th></tr></thead>
            <tbody>
            <?php if (empty($activity)): ?><tr><td colspan="5" class="adm-empty">Aucune correction enregistrée pour le moment.</td></tr><?php endif; ?>
            <?php foreach ($activity as $entry): ?>
                <tr>
                    <td><?= e($entry['created_at']) ?></td>
                    <td class="adm-strong"><?= e($entry['student_name']) ?></td>
                    <td><strong class="<?= (int) $entry['points_delta'] > 0 ? 'gm-delta-positive' : 'gm-delta-negative' ?>"><?= (int) $entry['points_delta'] > 0 ? '+' : '' ?><?= number_format((int) $entry['points_delta'], 0, ',', ' ') ?> pts</strong></td>
                    <td><?= e($entry['reason']) ?></td>
                    <td><?= e($entry['admin_name'] ?? 'Compte admin supprimé') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
