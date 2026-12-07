<main class="cp-section">
    <div class="cp-container cp-dashboard">
    <?php if ($user->getRole() === 'user'): ?>
        <section class="cp-panel cp-dashboard-applications" aria-labelledby="cp-dash-apps">
            <div class="cp-side-head"><h2 id="cp-dash-apps">Mes candidatures</h2><span class="cp-status-label"><?= (int) $applicationStats['total'] ?></span></div>
            <?php if ((int) $applicationStats['total'] === 0): ?>
                <p class="cp-muted">Vous n’avez pas encore postulé. Trouvez une offre et lancez votre première candidature.</p>
                <a href="<?= e(route('offers')) ?>" class="cp-btn cp-btn--primary cp-btn--sm">Voir les offres</a>
            <?php else: ?>
                <p class="cp-muted"><?= (int) $applicationStats['open'] ?> en attente de décision · <?= (int) $applicationStats['by_status']['Acceptée'] ?> acceptée(s) · taux de réponse <?= (int) $applicationStats['response_rate'] ?> %</p>
                <?php if (!empty($upcomingInterviews)): ?><ul class="cp-app-reminders"><?php foreach ($upcomingInterviews as $interview): ?><li><i class="fa fa-calendar-check" aria-hidden="true"></i><span><strong><?= e($interview['title']) ?></strong> · <?= e(date('d/m/Y H:i', strtotime($interview['event_at']))) ?><small><?= e($interview['offer_title']) ?> — <?= e($interview['company']) ?></small></span></li><?php endforeach; ?></ul><?php endif; ?>
                <a href="<?= e(route('applications')) ?>" class="cp-btn cp-btn--outline cp-btn--sm">Ouvrir mon suivi</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
        <div class="cp-page-heading">
            <p class="cp-eyebrow">ESPACE UTILISATEUR · FRONTOFFICE</p>
            <h1>Bienvenue, <?= e($user->getUsername()) ?></h1>
            <p><span class="cp-badge <?= $user->getRole() === 'admin' ? 'cp-badge--admin' : 'cp-badge--user' ?>">Rôle : <?= e($user->getRole()) ?></span></p>
        </div>

        <?php if ($user->getRole() === 'user'): ?>
            <section class="cp-panel cp-dashboard-gamification" aria-labelledby="cp-reward-title">
                <div class="cp-game-header">
                    <div class="cp-game-avatar cp-frame--<?= e($rewardLoadout['frame_key']) ?>">
                        <img src="<?= e($activeAvatarAsset) ?>" alt="Avatar de profil">
                    </div>
                    <img class="cp-game-emblem" src="app/Views/assets/front/img/cp-crown-emblem.svg" alt="Couronne CareerPulse">
                    <div class="cp-game-title">
                        <p class="cp-eyebrow">TON PARCOURS CAREERPULSE</p>
                        <h2 id="cp-reward-title"><?= e($currentRewardLevel['name']) ?></h2>
                        <p class="cp-muted">Niveau <?= (int) $currentRewardLevel['number'] ?> · <?= (int) $rewardPoints ?> points · <?= (int) $completedCount ?> formation(s) terminée(s)</p>
                    </div>
                    <div class="cp-game-score"><strong><?= (int) $rewardPoints ?></strong><span>POINTS</span></div>
                </div>

                <nav class="cp-game-tabs" aria-label="Récompenses">
                    <a href="<?= e(route('dashboard', ['tab' => 'progress'])) ?>" class="<?= $activeRewardTab === 'progress' ? 'is-active' : '' ?>" <?= $activeRewardTab === 'progress' ? 'aria-current="page"' : '' ?>>Mon parcours</a>
                    <a href="<?= e(route('dashboard', ['tab' => 'shop'])) ?>" class="<?= $activeRewardTab === 'shop' ? 'is-active' : '' ?>" <?= $activeRewardTab === 'shop' ? 'aria-current="page"' : '' ?>>Boutique <span><?= (int) $rewardPoints ?> pts</span></a>
                </nav>

                <?php if ($activeRewardTab === 'progress'): ?>
                <div class="cp-game-progress-wrap">
                    <?php if ($nextRewardLevel !== null): ?>
                        <div class="cp-game-progress-label"><span>Prochain niveau : <?= e($nextRewardLevel['name']) ?></span><strong><?= (int) $pointsToNextLevel ?> pts restants</strong></div>
                    <?php else: ?>
                        <div class="cp-game-progress-label"><span>Niveau maximum atteint</span><strong>CareerPulse te couronne !</strong></div>
                    <?php endif; ?>
                    <div class="cp-game-progress" role="progressbar" aria-label="Progression vers le prochain niveau" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $rewardProgress ?>"><span style="width: <?= (int) $rewardProgress ?>%"></span></div>
                    <p class="cp-game-hint">Les niveaux suivent tes points gagnés au total (<?= (int) $rewardLifetimePoints ?> pts). Les points disponibles servent aux achats de la boutique. Une formation validée rapporte <strong>100 points</strong>.</p>
                </div>

                <div class="cp-game-lower">
                    <div>
                        <h3>Mes badges</h3>
                        <div class="cp-game-badges">
                            <?php foreach ($rewardBadges as $badge): ?>
                                <div class="cp-game-badge<?= $badge['unlocked'] ? ' is-unlocked' : '' ?>" title="<?= e($badge['description']) ?>">
                                    <span class="cp-game-badge-icon"><img src="app/Views/assets/front/img/badges/<?= e($badge['icon']) ?>" alt="" aria-hidden="true"></span>
                                    <span><strong><?= e($badge['name']) ?></strong><small><?= e($badge['description']) ?></small><em class="cp-rarity cp-rarity--<?= e($badge['rarity']) ?>"><?= e(\CareerPulse\RewardsCatalog::RARITIES[$badge['rarity']]['label']) ?></em></span>
                                    <?php if ($badge['unlocked']): ?>
                                        <small class="cp-game-badge-state"><?php if (!empty($badge['secret'])): ?><?= $pendingShopPass !== null ? 'Jeton obtenu · active-le depuis Mon profil' : ($activeShopPass !== null ? 'Pass boutique activé' : 'Badge secret obtenu') ?><?php else: ?>Badge attribué<?php endif; ?></small>
                                    <?php elseif (!empty($badge['secret'])): ?>
                                        <small class="cp-game-badge-state">Un secret mythique se cache dans ton parcours.</small>
                                    <?php else: ?>
                                        <small class="cp-game-badge-state">Attribué par l’admin après vérification</small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="cp-game-rewards">
                        <h3>Mes récompenses</h3>
                        <?php if (!empty($rewardCoupons)): ?>
                            <ul class="cp-coupon-list">
                                <?php foreach ($rewardCoupons as $coupon): ?>
                                    <li><span><strong><?= (int) $coupon['reward_percent'] ?> % de réduction</strong><small><?= $coupon['redeemed_at'] !== null ? 'Code déjà utilisé' : 'Code disponible · à présenter à CareerPulse' ?></small></span><code><?= e($coupon['coupon_code']) ?></code></li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="cp-game-hint">Présentez un code disponible à CareerPulse lors de l’inscription payante. L’équipe applique la remise et valide le code une seule fois.</p>
                        <?php elseif ($nextDiscount !== null): ?>
                            <div class="cp-game-next-reward"><span class="cp-game-discount">−<?= (int) $nextDiscount['percent'] ?>%</span><span><strong>Prochaine réduction</strong><small>Encore <?= (int) $nextDiscount['points'] ?> points à gagner</small></span></div>
                        <?php else: ?>
                            <p class="cp-muted">Vos récompenses apparaîtront ici.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                    <div class="cp-shop-heading">
                        <div><p class="cp-eyebrow">PERSONNALISE TON PROFIL</p><h3>La boutique CareerPulse</h3><p class="cp-muted">Échange tes points contre des avatars et des cadres. Un retrait de points peut annuler les achats payés les plus récents.</p><small class="cp-build-stamp" data-build-id="SKIBIDI-TOKEN-FIX-04">Copie SKIBIDI · version SKIBIDI-TOKEN-FIX-04</small></div>
                        <div class="cp-shop-balance"><strong><?= (int) $rewardPoints ?></strong><span>points disponibles</span></div>
                    </div>
                    <?php if ($activeShopPass !== null): ?>
                        <aside class="cp-shop-pass cp-shop-pass--active">
                            <img src="app/Views/assets/front/img/shop/free-shop-token.png" alt="">
                            <div><span class="cp-shop-pass__eyebrow">PASS BOUTIQUE LÉGENDAIRE</span><strong>Toute la boutique est gratuite</strong><p>Actif jusqu’au <?= e(date('d/m/Y à H:i', strtotime((string) $activeShopPass['expires_at']))) ?>. Les articles débloqués restent à toi.</p></div>
                            <span class="cp-shop-pass__remaining"><?= max(1, (int) ceil((int) $activeShopPass['seconds_left'] / 86400)) ?> j restants</span>
                        </aside>
                    <?php endif; ?>
                    <?php if ($pendingShopPass !== null): ?>
                        <aside class="cp-shop-pass cp-shop-pass--pending">
                            <img src="app/Views/assets/front/img/shop/free-shop-token.png" alt="Jeton doré du Pass boutique">
                            <div><span class="cp-shop-pass__eyebrow">JETON DÉBLOQUÉ</span><strong>Ta boutique gratuite t’attend</strong><p>Touche le jeton dans Mon profil pour activer le pass pendant 7 jours.</p></div>
                            <a class="cp-btn cp-btn--outline cp-btn--sm" href="<?= e(route('profile')) ?>">Mon profil</a>
                        </aside>
                    <?php elseif ($activeShopPass === null): ?>
                        <aside class="cp-shop-pass cp-shop-pass--teaser">
                            <img src="app/Views/assets/front/img/shop/free-shop-token.png" alt="Jeton doré du Pass boutique">
                            <div><span class="cp-shop-pass__eyebrow">SECRET MYTHIQUE</span><strong>Le Pass boutique · 7 jours</strong><p>Un jeton mystérieux peut transformer ta boutique.</p></div>
                        </aside>
                    <?php endif; ?>
                    <div class="cp-shop-section">
                        <h4>Avatars</h4>
                        <div class="cp-shop-grid">
                            <?php foreach ($shopItems as $item): if ($item['type'] !== 'avatar') { continue; } ?>
                                <article class="cp-shop-card cp-shop-card--<?= e($item['rarity']) ?>">
                                    <div class="cp-shop-preview"><img src="<?= e($item['asset']) ?>" alt="Avatar <?= e($item['name']) ?>"></div>
                                    <span class="cp-rarity cp-rarity--<?= e($item['rarity']) ?>"><?= e(\CareerPulse\RewardsCatalog::RARITIES[$item['rarity']]['label']) ?></span>
                                    <h5><?= e($item['name']) ?></h5><p><?= e($item['description']) ?></p>
                                    <form method="post" action="<?= e(route('dashboard', ['tab' => 'shop'])) ?>">
                                        <?= csrf_input() ?><input type="hidden" name="item_key" value="<?= e($item['key']) ?>">
                                        <?php if ($item['active']): ?><button class="cp-btn cp-btn--outline cp-btn--sm" type="button" disabled>Équipé</button>
                                        <?php elseif ($item['owned']): ?><input type="hidden" name="action" value="shop_equip"><button class="cp-btn cp-btn--outline cp-btn--sm" type="submit">Équiper</button>
                                        <?php else: ?><input type="hidden" name="action" value="shop_buy"><button class="cp-btn cp-btn--primary cp-btn--sm" type="submit" <?= !$item['canAfford'] ? 'disabled' : '' ?>><?= $item['freeWithPass'] ? 'Gratuit · Pass actif' : ((int) $item['points']) . ' pts · Acheter' ?></button><?php endif; ?>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="cp-shop-section">
                        <h4>Cadres de profil</h4>
                        <div class="cp-shop-grid">
                            <?php foreach ($shopItems as $item): if ($item['type'] !== 'frame') { continue; } ?>
                                <article class="cp-shop-card cp-shop-card--<?= e($item['rarity']) ?>">
                                    <div class="cp-shop-preview cp-shop-frame-preview cp-frame--<?= e($item['key']) ?>"><img src="<?= e($activeAvatarAsset) ?>" alt="Aperçu du cadre <?= e($item['name']) ?>"></div>
                                    <span class="cp-rarity cp-rarity--<?= e($item['rarity']) ?>"><?= e(\CareerPulse\RewardsCatalog::RARITIES[$item['rarity']]['label']) ?></span>
                                    <h5><?= e($item['name']) ?></h5><p><?= e($item['description']) ?></p>
                                    <form method="post" action="<?= e(route('dashboard', ['tab' => 'shop'])) ?>">
                                        <?= csrf_input() ?><input type="hidden" name="item_key" value="<?= e($item['key']) ?>">
                                        <?php if ($item['active']): ?><button class="cp-btn cp-btn--outline cp-btn--sm" type="button" disabled>Équipé</button>
                                        <?php elseif ($item['owned']): ?><input type="hidden" name="action" value="shop_equip"><button class="cp-btn cp-btn--outline cp-btn--sm" type="submit">Équiper</button>
                                        <?php else: ?><input type="hidden" name="action" value="shop_buy"><button class="cp-btn cp-btn--primary cp-btn--sm" type="submit" <?= !$item['canAfford'] ? 'disabled' : '' ?>><?= $item['freeWithPass'] ? 'Gratuit · Pass actif' : ((int) $item['points']) . ' pts · Acheter' ?></button><?php endif; ?>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <form method="post" action="<?= e(route('dashboard', ['tab' => 'shop'])) ?>" class="cp-shop-reset">
                        <?= csrf_input() ?><input type="hidden" name="action" value="shop_equip"><input type="hidden" name="item_key" value="avatar-default">
                        <button class="cp-btn cp-btn--outline cp-btn--sm" type="submit">Réinitialiser mon avatar</button>
                    </form>
                    <form method="post" action="<?= e(route('dashboard', ['tab' => 'shop'])) ?>" class="cp-shop-reset">
                        <?= csrf_input() ?><input type="hidden" name="action" value="shop_equip"><input type="hidden" name="item_key" value="frame-none">
                        <button class="cp-btn cp-btn--outline cp-btn--sm" type="submit">Retirer mon cadre</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <section class="cp-panel cp-dashboard-info">
            <h2 class="cp-panel-title">Mes informations</h2>
            <table class="cp-table">
                <tr><th>ID</th><td><?= (int) $user->getId() ?></td></tr>
                <tr><th>Nom d’utilisateur</th><td><?= e($user->getUsername()) ?></td></tr>
                <tr><th>E-mail</th><td><?= e($user->getEmail()) ?></td></tr>
                <tr><th>Formation actuelle</th><td><?= e($user->getStudy() !== '' ? $user->getStudy() : '—') ?></td></tr>
                <tr><th>Niveau (quiz)</th><td>
                    <?php if ($user->getRole() === 'admin'): ?>—
                    <?php elseif ($user->getLevel() !== ''): ?>
                        <span class="cp-badge cp-badge--user"><?= e($user->getLevel()) ?></span>
                        <?php if ($user->getQuizScore() !== null): ?><small class="cp-muted">(<?= (int) $user->getQuizScore() ?> bonne(s) réponse(s))</small><?php endif; ?>
                    <?php else: ?>
                        <a href="<?= e(route('quiz')) ?>">Quiz pas encore passé : passer le quiz</a>
                    <?php endif; ?>
                </td></tr>
                <tr><th>Membre depuis</th><td><?= e($user->getCreatedAt()) ?></td></tr>
            </table>
            <div class="cp-btn-row cp-mt">
                <a href="<?= e(route('profile')) ?>" class="cp-btn cp-btn--outline cp-btn--sm">Modifier mon profil</a>
                <?php if ($user->getRole() !== 'admin'): ?>
                    <a href="<?= e(route($user->getLevel() !== '' ? 'quiz/result' : 'quiz')) ?>" class="cp-btn cp-btn--outline cp-btn--sm"><?= $user->getLevel() !== '' ? 'Mon résultat du quiz' : 'Passer le quiz' ?></a>
                <?php endif; ?>
                <?php if ($user->getRole() === 'admin'): ?>
                    <a href="<?= e(route('admin')) ?>" class="cp-btn cp-btn--primary cp-btn--sm">Ouvrir le back-office</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="cp-panel cp-dashboard-courses">
            <div class="cp-side-head"><h2>Mes formations inscrites</h2><span class="cp-status-label"><?= count($enrolledCourses) ?></span></div>
            <?php if (empty($enrolledCourses)): ?>
                <p class="cp-muted">Vous n’êtes inscrit à aucune formation pour le moment.</p>
                <a href="<?= e(route('courses')) ?>" class="cp-btn cp-btn--primary cp-btn--sm">Parcourir le catalogue</a>
            <?php else: ?>
                <ul class="cp-enrolled cp-enrolled--progress">
                    <?php foreach ($enrolledCourses as $course): ?>
                        <?php $courseId = (int) $course->getId(); $isCompleted = in_array($courseId, $completedCourseIds, true); $submission = $completionSubmissionStatuses[$courseId] ?? null; ?>
                        <li>
                            <div>
                                <strong><a href="<?= e(route('course', ['id' => $course->getId()])) ?>"><?= e($course->getTitle()) ?></a></strong>
                                <small class="cp-muted"><?= e($course->getCategory()) ?> · <?= e($course->getDuration()) ?> · <?= e($course->getLevel()) ?></small>
                            </div>
                            <?php if ($user->getRole() === 'user' && $isCompleted): ?>
                                <span class="cp-completed-label"><i class="fa fa-check-circle" aria-hidden="true"></i> Terminée · +100 pts</span>
                            <?php elseif ($user->getRole() === 'user' && ($submission['status'] ?? '') === 'pending'): ?>
                                <span class="cp-completion-state cp-completion-state--pending">Preuve envoyée · en attente</span>
                            <?php elseif ($user->getRole() === 'user'): ?>
                                <?php if (($submission['status'] ?? '') === 'rejected' && !empty($submission['review_note'])): ?><p class="cp-completion-rejected">Preuve refusée : <?= e($submission['review_note']) ?>. Tu peux en envoyer une nouvelle.</p><?php endif; ?>
                                <form method="post" enctype="multipart/form-data" action="<?= e(route('courses')) ?>" class="cp-completion-form">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="action" value="complete">
                                    <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                    <label class="cp-proof-upload">Joindre la preuve (PDF, JPG, PNG)<input type="file" name="completion_proof" accept="application/pdf,image/jpeg,image/png" required></label>
                                    <button type="submit" class="cp-btn cp-btn--outline cp-btn--sm">Envoyer à l’admin</button>
                                </form>
                            <?php else: ?>
                                <span class="cp-type-tag">Inscrit</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="cp-game-hint">Envoie une preuve de fin de formation. L’admin la vérifie avant d’attribuer les 100 points et un badge. Chaque formation ne rapporte des points qu’une seule fois.</p>
            <?php endif; ?>
        </section>

        <p class="cp-muted cp-small">Ceci est votre espace personnel (frontoffice). Seuls les administrateurs peuvent accéder au back-office.</p>
    </div>
    <?php if ($shopPassReveal !== null): ?>
        <div class="cp-token-overlay">
            <section class="cp-token-dialog" role="dialog" aria-modal="true" aria-labelledby="cp-token-title">
                <div class="cp-token-sparkles" aria-hidden="true"><i>✦</i><i>✧</i><i>✦</i><i>✧</i><i>✦</i><i>✧</i><i>✦</i><i>✧</i></div>
                <p class="cp-token-dialog__eyebrow">INCROYABLE · RÉCOMPENSE ULTRA RARE</p>
                <h2 id="cp-token-title">Tu as trouvé le Pass boutique !</h2>
                <p class="cp-token-dialog__lead">Un jeton rare ouvre les portes de toute la boutique pendant sept jours.</p>
                <div class="cp-token-dialog__art"><img src="app/Views/assets/front/img/shop/free-shop-token.png" alt="Jeton doré CareerPulse du Pass boutique"></div>
                <?php if (!empty($shopPassReveal['is_pending'])): ?>
                    <p class="cp-token-dialog__expiry">Ton jeton est dans ton espace. Active-le depuis la boutique quand tu veux : les 7 jours ne commenceront qu’à ce moment-là.</p>
                <?php elseif ((int) $shopPassReveal['seconds_left'] > 0): ?>
                    <p class="cp-token-dialog__expiry">Ton accès est déjà actif jusqu’au <strong><?= e(date('d/m/Y à H:i', strtotime((string) $shopPassReveal['expires_at']))) ?></strong>. Les articles débloqués restent à toi.</p>
                <?php else: ?>
                    <p class="cp-token-dialog__expiry">La période gratuite de ce Pass boutique est terminée.</p>
                <?php endif; ?>
                <form method="post" action="<?= e(route('dashboard', ['tab' => 'shop'])) ?>">
                    <?= csrf_input() ?><input type="hidden" name="action" value="shop_pass_revealed"><input type="hidden" name="pass_id" value="<?= (int) $shopPassReveal['id'] ?>">
                    <button class="cp-btn cp-btn--primary cp-token-dialog__button" type="submit">Voir mon jeton dans la boutique ✨</button>
                </form>
            </section>
        </div>
    <?php endif; ?>
</main>
