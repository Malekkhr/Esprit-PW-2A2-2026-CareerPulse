<section class="gs-hero">
    <div class="gs-hero-orbit" aria-hidden="true"><img src="app/Views/assets/front/img/badges/badge-studio-crown-violet.svg" alt=""></div>
    <div class="gs-hero-copy"><p class="gs-kicker">CAREERPULSE · CREATIVE STUDIO</p><h1>Centre de gamification</h1><p>Pilotez les récompenses, créez des badges et personnalisez la boutique étudiante.</p></div>
    <nav class="gs-nav" aria-label="Sections du studio"><a href="#atelier-badges">✦ Atelier badges</a><a href="#palette-boutique">◈ Palette</a><a href="#configuration-boutique">◈ Boutique</a><a href="#gestion-etudiants">◎ Étudiants</a></nav>
</section>

<section class="gm-metrics gx-admin-metrics" aria-label="Indicateurs de gamification">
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

<section class="adm-card gx-insights" aria-labelledby="gx-insights-title">
    <div class="gx-insights-head"><div><p class="gs-kicker">ANALYSE DU PARCOURS</p><h2 id="gx-insights-title">Répartition des niveaux</h2><p>Distribution des étudiants affichés dans le tableau.</p></div><span class="gx-insights-total"><?= count($students) ?> étudiants</span></div>
    <?php $levelCounts = array_count_values(array_column($students, 'level_name')); ?>
    <div class="gx-level-bars">
    <?php foreach (\CareerPulse\RewardsCatalog::LEVELS as $level): $count = (int)($levelCounts[$level['name']] ?? 0); $percent = count($students) ? round(100 * $count / count($students)) : 0; ?>
        <div class="gx-level-bar"><span><?= e($level['name']) ?></span><div><i style="width:<?= (int)$percent ?>%"></i></div><strong><?= $count ?></strong></div>
    <?php endforeach; ?>
    </div>
</section>
<section class="adm-card st-config" id="palette-boutique">
    <div class="gx-insights-head"><div><p class="gs-kicker">DIRECTION ARTISTIQUE</p><h2>Palette de la boutique</h2><p>Choisissez une ambiance ou composez vos couleurs. Le thème est visible par tous les étudiants.</p></div></div>
    <form method="post" action="<?= e(route('admin/gamification')) ?>#palette-boutique" class="st-config-form">
        <?= csrf_input() ?><input type="hidden" name="action" value="save_shop_theme">
        <div class="st-palettes">
        <?php foreach (\CareerPulse\Controllers\ShopTheme::PALETTES as $key => $p): ?>
            <label class="st-swatch" style="--a:<?= e($p[1]) ?>;--b:<?= e($p[3]) ?>;--c:<?= e($p[4]) ?>">
                <input type="radio" name="theme_key" value="<?= e($key) ?>" <?= $shopTheme === $key ? 'checked' : '' ?>>
                <span><i></i><strong><?= e($p[0]) ?></strong><small>Choisir cette palette</small></span>
            </label>
        <?php endforeach; ?>
        </div>
        <?php $custom = \CareerPulse\Controllers\ShopTheme::isCustom($shopTheme) ? explode(':',$shopTheme) : ['custom','#9455ed','#26c8b2']; ?>
        <div class="st-custom"><label><input type="radio" name="theme_key" value="custom" <?= \CareerPulse\Controllers\ShopTheme::isCustom($shopTheme) ? 'checked' : '' ?>> Palette personnalisée</label>
            <label>Couleur principale <input type="color" name="primary_color" value="<?= e($custom[1]) ?>"></label>
            <label>Accent <input type="color" name="accent_color" value="<?= e($custom[2]) ?>"></label>
        </div>
                <div class="st-preview-stage" aria-label="Aperçu de la boutique avec la palette sélectionnée">
            <div class="st-preview-label">● LIVE · Aperçu de la boutique</div>
            <div class="st-theme-preview"><span>CAREERPULSE · COLLECTION</span><strong>La boutique</strong><small>Ton univers de récompenses</small><img src="app/Views/assets/front/img/shop/avatar-phoenix.svg" alt="Aperçu du phénix"></div>
            <div class="st-preview-cards"><div><i>✦</i><strong>Avatar</strong><small>Légendaire</small><b>450 pts</b></div><div><i>◉</i><strong>Cadre</strong><small>Édition spéciale</small><b>280 pts</b></div></div>
        </div>
        <button class="gs-primary" type="submit">Appliquer la palette</button>
    </form>
</section>
<section class="adm-card cp-shop-admin" id="configuration-boutique">
    <div class="gm-section-heading"><div><p class="adm-eyebrow">STUDIO CAREERPULSE</p><h2>Configuration de la boutique</h2><p class="adm-sub">Créez des articles, ajustez les prix et choisissez les articles mis en avant. Les achats existants sont conservés.</p></div><span class="gm-collection-count"><?= count($shopCatalog) ?> articles</span></div>
    <details class="cp-shop-editor"><summary>＋ Créer un article</summary>
        <?php $editItem = null; require __DIR__ . '/shop-item-form.php'; ?>
    </details>
    <div class="cp-shop-admin-grid">
    <?php foreach ($shopCatalog as $editItem): ?>
        <details class="cp-shop-editor"><summary><span class="cp-shop-admin-icon"><?php if ($editItem['type'] === 'avatar'): ?><img src="<?= e($editItem['asset']) ?>" alt=""><?php else: ?>◉<?php endif; ?></span><span><strong><?= e($editItem['name']) ?></strong><small><?= e($editItem['type'] === 'avatar' ? 'Avatar' : 'Cadre') ?> · <?= (int)$editItem['points'] ?> pts · <?= $editItem['enabled'] ? 'Visible' : 'Masqué' ?></small></span><span class="cp-shop-edit-label">Modifier</span></summary>
            <?php require __DIR__ . '/shop-item-form.php'; ?>
        </details>
    <?php endforeach; ?>
    </div>
</section>
<section class="adm-card gs-workshop" id="atelier-badges">
    <div class="gs-section-title"><div><p class="gs-kicker">CRÉATION VISUELLE</p><h2>Atelier de badges</h2><p>Composez une médaille avec un symbole et une couleur. L’aperçu évolue en direct.</p></div><span class="gs-tag">✦ Studio</span></div>
    <form method="post" action="<?= e(route('admin/gamification')) ?>#atelier-badges" class="gs-badge-form">
        <?= csrf_input() ?><input type="hidden" name="action" value="create_badge">
        <div class="gs-workbench">
            <div class="gs-preview"><div class="gs-preview-halo"><img class="gs-badge-preview" src="app/Views/assets/front/img/badges/badge-studio-rocket-violet.svg" alt="Aperçu du badge"></div><span class="gs-preview-caption">APERÇU EN DIRECT</span><strong class="gs-preview-name">Nouveau badge</strong><small class="gs-preview-rarity">Bronze</small></div>
            <div class="gs-controls">
                <fieldset class="gs-field"><legend>01 · Choisir le symbole</legend><div class="gs-symbols">
                    <?php foreach (\CareerPulse\BadgeStudio::SYMBOLS as $symbol => $label): ?>
                    <label class="gs-symbol"><input type="radio" name="badge_symbol" value="<?= e($symbol) ?>" <?= $symbol === 'rocket' ? 'checked' : '' ?>><span><img src="app/Views/assets/front/img/badges/badge-studio-<?= e($symbol) ?>-violet.svg" alt=""><small><?= e($label) ?></small></span></label>
                    <?php endforeach; ?>
                </div></fieldset>
                <fieldset class="gs-field"><legend>02 · Palette de couleurs</legend><div class="gs-colors">
                    <?php foreach (\CareerPulse\BadgeStudio::COLORS as $color => $label): ?>
                    <label class="gs-color gs-color--<?= e($color) ?>"><input type="radio" name="badge_color" value="<?= e($color) ?>" <?= $color === 'violet' ? 'checked' : '' ?>><span><i></i><small><?= e($label) ?></small></span></label>
                    <?php endforeach; ?>
                </div></fieldset>
                <fieldset class="gs-custom-colors"><legend>03 · Couleurs personnalisées</legend>
                    <label><input type="checkbox" name="custom_colors"> Utiliser mes couleurs</label>
                    <label>Couleur principale <input type="color" name="badge_main" value="#9455ed"></label>
                    <label>Détail du symbole <input type="color" name="badge_accent" value="#24304e"></label>
                </fieldset>
            </div>
        </div>
        <div class="gs-form-grid">
            <label>Nom du badge<input class="adm-input" name="badge_name" minlength="3" maxlength="80" pattern="[\p{L}\p{N}][\p{L}\p{N}\p{M} '\u2019&\x2D]{2,79}" title="Utilise des lettres, des chiffres, des espaces, des tirets, des apostrophes et &. Les symboles comme /// et *** sont refusés." placeholder="Ex. Explorateur solaire" required><small>Les symboles comme /// ou *** ne sont pas acceptés.</small></label>
            <label>Comment l’obtenir<input class="adm-input" name="badge_description" minlength="8" maxlength="180" placeholder="Ex. Terminer 8 formations" required></label>
            <label>Rareté<select class="adm-select" name="rarity"><option value="bronze">Bronze</option><option value="silver">Argent</option><option value="gold">Or</option><option value="legendary">Légendaire</option></select></label>
            <label>Règle de déblocage<select class="adm-select" name="criteria_type" id="gm-badge-criteria"><option value="manual">Attribution manuelle</option><option value="courses">Formations terminées</option><option value="points">Points cumulés</option></select></label>
            <label>Seuil<input class="adm-input" name="criteria_value" type="number" min="1" max="1000" value="3" id="gm-badge-threshold" disabled></label>
        </div>
        <div class="gs-form-footer"><span>Les badges automatiques sont attribués lorsque le seuil est atteint.</span><button class="gs-primary" type="submit">✦ Créer le badge</button></div>
    </form>
</section>
<section class="adm-card gm-badge-card" id="collection-badges">
    <div class="gm-section-heading">
        <div><h2>Collection de badges</h2><p class="adm-sub">Badges attribués à la validation des preuves. Le token mythique est obtenu par tirage rare.</p></div>
        <span class="gm-collection-count"><?= count($badges) ?> badges disponibles</span>
    </div>
    <div class="gm-badge-gallery">
        <?php foreach ($badges as $badge): ?>
            <article class="gm-badge-art">
                <img src="<?= e(\CareerPulse\BadgeStudio::image($badge['icon'])) ?>" alt="Badge <?= e($badge['name']) ?>" width="76" height="76" loading="lazy">
                <div><strong><?= e($badge['name']) ?></strong><small><?= e($badge['description']) ?></small><em class="adm-rarity adm-rarity--<?= e($badge['rarity']) ?>"><?= e($rarities[$badge['rarity']]['label']) ?></em>
                    <?php if (!empty($badge['secret'])): ?>
                        <span>Token secret mythique · pass boutique gratuit pendant 7 jours après activation</span>
                    <?php else: ?>
                        <span><?php if (($badge['criteria_type'] ?? '') === 'courses'): ?>Déblocage après <?= (int) $badge['criteria_value'] ?> formation(s)<?php elseif (($badge['criteria_type'] ?? '') === 'points'): ?>Déblocage à <?= (int) $badge['criteria_value'] ?> points cumulés<?php elseif (isset($badge['criteria_type'])): ?>Attribution manuelle<?php else: ?>Attribué par l’admin après vérification · repère : <?= (int) ($badge['required'] ?? 0) ?> formation(s)<?php endif; ?></span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="adm-card gm-students-card" id="gestion-etudiants">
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
                                <img src="<?= e(\CareerPulse\BadgeStudio::image($unlockedBadge['icon'])) ?>" alt="<?= e($unlockedBadge['name']) ?>" title="<?= e($unlockedBadge['name']) ?>" width="30" height="34" loading="lazy">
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
                        <td><span class="gm-history-badge"><img src="<?= e(\CareerPulse\BadgeStudio::image($badgeInfo['icon'])) ?>" alt="" width="34" height="38"><strong><?= e($badgeInfo['name']) ?></strong></span></td>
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



<script src="app/Views/assets/admin/gamification-studio.js?v=3" defer></script>

<script src="app/Views/assets/admin/shop-theme.js?v=2" defer></script>

<script src="app/Views/assets/admin/badge-custom-colors.js?v=1" defer></script>
