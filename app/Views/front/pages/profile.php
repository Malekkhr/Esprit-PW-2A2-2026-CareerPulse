<main class="cp-section">
    <div class="cp-container cp-profile">
        <div class="cp-page-heading cp-profile-heading">
            <p class="cp-eyebrow">ESPACE ÉTUDIANT</p>
            <h1>Mon compte &amp; mes formations</h1>
            <p class="cp-muted">Vos informations personnelles et vos inscriptions aux formations sont enregistrées dans la base de données CareerPulse.</p>
        </div>

        <form class="cp-panel cp-profile-form" method="post" action="<?= e(route('profile')) ?>" id="profile-form" data-cp-validate novalidate>
            <?= csrf_input() ?>
            <?php if (!empty($errors)): ?>
                <div class="cp-alert cp-alert--error cp-form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <div><?= e($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="cp-form-grid">
                <div class="cp-field"><label for="username">Nom d’utilisateur</label><input class="cp-input" id="username" name="username" value="<?= e($user->getUsername()) ?>" maxlength="50" data-v="required username" required></div>
                <div class="cp-field"><label for="email">Adresse e-mail</label><input class="cp-input" id="email" name="email" type="email" value="<?= e($user->getEmail()) ?>" maxlength="150" data-v="required email" required></div>
                <div class="cp-field cp-field--full"><label for="study">Filière / Formation actuelle</label><input class="cp-input" id="study" name="study" value="<?= e($user->getStudy()) ?>" maxlength="160" data-label="La filière" data-v="max" data-max="160"></div>
                <div class="cp-field cp-field--full"><label for="skills">Compétences</label><textarea class="cp-input" id="skills" name="skills" rows="3" maxlength="1000" data-label="Les compétences" data-v="max" data-max="1000"><?= e($user->getSkills()) ?></textarea><span class="cp-help">Séparez les compétences par des virgules.</span></div>
                <div class="cp-field cp-field--full"><label for="goal">Objectif d’apprentissage</label><textarea class="cp-input" id="goal" name="goal" rows="3" maxlength="1000" data-label="L’objectif" data-v="max" data-max="1000"><?= e($user->getGoal()) ?></textarea></div>
                <div class="cp-field cp-field--full"><h2 class="cp-panel-title">Changer mon mot de passe <small class="cp-muted">(facultatif)</small></h2></div>
                <div class="cp-field cp-field--full"><label for="current_password">Mot de passe actuel</label><input class="cp-input" id="current_password" name="current_password" type="password" autocomplete="current-password" maxlength="72" data-label="Le mot de passe actuel" data-required-if="#new_password,#new_password_confirm"></div>
                <div class="cp-field"><label for="new_password">Nouveau mot de passe</label><input class="cp-input" id="new_password" name="new_password" type="password" autocomplete="new-password" maxlength="72" data-label="Le nouveau mot de passe" data-v="password" data-required-if="#current_password,#new_password_confirm"><span class="cp-help">8 caractères minimum, avec au moins une lettre et un chiffre.</span></div>
                <div class="cp-field"><label for="new_password_confirm">Confirmer le nouveau mot de passe</label><input class="cp-input" id="new_password_confirm" name="new_password_confirm" type="password" autocomplete="new-password" maxlength="72" data-label="La confirmation" data-v="match" data-match="#new_password" data-required-if="#current_password,#new_password"></div>
                <div class="cp-field--full"><button class="cp-btn cp-btn--primary" type="submit">Enregistrer mon compte</button></div>
            </div>
        </form>

        <aside class="cp-panel cp-profile-side">
            <div class="cp-profile-appearance">
                <div class="cp-game-avatar cp-frame--<?= e($rewardLoadout['frame_style'] ?? $rewardLoadout['frame_key']) ?>"><img src="<?= e($activeAvatarAsset) ?>" alt="Avatar de <?= e($user->getUsername()) ?>"></div>
                <div class="cp-profile-identity">
                    <strong><?= e($user->getUsername()) ?></strong>
                    <?php if (!empty($ownedRewardBadges)): ?>
                        <span class="cp-profile-identity__badges" aria-label="Badges de <?= e($user->getUsername()) ?>">
                            <?php foreach ($ownedRewardBadges as $ownedBadge): ?>
                                <img src="<?= e(\CareerPulse\BadgeStudio::image($ownedBadge['icon'])) ?>" alt="<?= e($ownedBadge['name']) ?>" title="<?= e($ownedBadge['name']) ?>">
                            <?php endforeach; ?>
                        </span>
                    <?php endif; ?>
                    <small>Apparence du profil</small>
                    <a href="<?= e(route('dashboard', ['tab' => 'shop'])) ?>">Personnaliser dans la boutique →</a>
                </div>
            </div>
            <section class="cp-profile-badges" id="mes-badges" aria-labelledby="cp-profile-badges-title">
                <div class="cp-side-head"><h2 id="cp-profile-badges-title">Mes badges</h2><span class="cp-status-label"><?= count($ownedRewardBadges) ?></span></div>
                <?php if (empty($ownedRewardBadges)): ?>
                    <p class="cp-muted">Tes badges débloqués apparaîtront ici.</p>
                <?php else: ?>
                    <div class="cp-profile-badge-list">
                        <?php foreach ($ownedRewardBadges as $ownedBadge): ?>
                            <?php if ($ownedBadge['key'] === 'secret_shop_pass' && $pendingShopPass !== null && $activeShopPass === null): ?>
                                <form class="cp-profile-badge cp-profile-badge--token" method="post" action="<?= e(route('dashboard', ['tab' => 'shop'])) ?>" data-cp-token-activation title="<?= e($ownedBadge['description']) ?>">
                                    <?= csrf_input() ?><input type="hidden" name="action" value="shop_pass_activate"><input type="hidden" name="pass_id" value="<?= (int) ($pendingShopPass['id'] ?? 0) ?>">
                                    <button class="cp-profile-token__trigger" type="submit" aria-label="Toucher le jeton mythique pour activer la boutique gratuite">
                                        <img class="cp-profile-token__art" src="app/Views/assets/front/img/shop/free-shop-token.png" alt="">
                                        <span><strong><?= e($ownedBadge['name']) ?></strong><small>La boutique devient gratuite pendant 7 jours.</small></span>
                                        <span class="cp-profile-token__hint">Toucher pour activer ✨</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="cp-profile-badge" title="<?= e($ownedBadge['description']) ?>">
                                    <img src="<?= e(\CareerPulse\BadgeStudio::image($ownedBadge['icon'])) ?>" alt="">
                                    <span><strong><?= e($ownedBadge['name']) ?></strong><small class="cp-rarity cp-rarity--<?= e($ownedBadge['rarity']) ?>"><?= e(\CareerPulse\RewardsCatalog::RARITIES[$ownedBadge['rarity']]['label']) ?></small></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <?php if ($pendingShopPass === null && $activeShopPass !== null): ?>
                <div class="cp-profile-token cp-profile-token--active">
                    <img class="cp-profile-token__art" src="app/Views/assets/front/img/shop/free-shop-token.png" alt="">
                    <span><strong>Pass boutique activé</strong><small>La boutique est gratuite · <?= max(1, (int) ceil((int) $activeShopPass['seconds_left'] / 86400)) ?> jour(s) restant(s).</small></span>
                </div>
            <?php endif; ?>
            <div class="cp-side-head">
                <h2>Mes formations inscrites</h2>
                <span class="cp-status-label"><?= count($enrolledCourses) ?></span>
            </div>
            <?php if (empty($enrolledCourses)): ?>
                <p class="cp-muted">Vous n’êtes inscrit à aucune formation pour le moment.</p>
                <a href="<?= e(route('courses')) ?>" class="cp-btn cp-btn--primary cp-btn--sm">Parcourir le catalogue</a>
            <?php else: ?>
                <ul class="cp-enrolled">
                    <?php foreach ($enrolledCourses as $ec): ?>
                        <li>
                            <div>
                                <strong><?= e($ec->getTitle()) ?></strong>
                                <small class="cp-muted"><?= e($ec->getCategory()) ?> · <?= e($ec->getDuration()) ?> · <?= e($ec->getLevel()) ?></small>
                            </div>
                            <span class="cp-type-tag">Inscrit</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= e(route('courses')) ?>" class="cp-btn cp-btn--outline cp-btn--sm cp-mt">Gérer mes inscriptions</a>
            <?php endif; ?>
        </aside>

        <section class="cp-panel cp-profile-favorites">
            <div class="cp-side-head"><h2>Mes offres favorites</h2><span class="cp-status-label"><?= count($favoriteOffers ?? []) ?></span></div>
            <?php if (empty($favoriteOffers)): ?>
                <p class="cp-muted">Vous n’avez pas encore enregistré d’offre favorite.</p>
                <a href="<?= e(route('offers')) ?>" class="cp-btn cp-btn--outline cp-btn--sm">Découvrir les offres</a>
            <?php else: ?>
                <ul class="cp-enrolled">
                    <?php foreach ($favoriteOffers as $favoriteOffer): ?>
                        <li><div><strong><a href="<?= e(route('offers', ['id' => $favoriteOffer->getId()])) ?>"><?= e($favoriteOffer->getTitle()) ?></a></strong><small class="cp-muted"><?= e($favoriteOffer->getCompany()) ?> · <?= e($favoriteOffer->getTypeName()) ?></small></div>
                            <form method="post" action="<?= e(route('offers/favorites')) ?>">
                                <?= csrf_input() ?><input type="hidden" name="offer_id" value="<?= (int) $favoriteOffer->getId() ?>"><input type="hidden" name="favorite_action" value="remove"><input type="hidden" name="return_action" value="offers/favorites">
                                <button class="cp-btn cp-btn--outline cp-btn--sm" type="submit" aria-label="Retirer <?= e($favoriteOffer->getTitle()) ?> des favoris">Retirer</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= e(route('offers/favorites')) ?>" class="cp-btn cp-btn--outline cp-btn--sm cp-mt">Gérer mes offres favorites</a>
            <?php endif; ?>
        </section>
    </div>
</main>
