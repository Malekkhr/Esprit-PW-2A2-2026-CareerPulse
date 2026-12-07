<main class="cp-section cp-offers-page">
    <div class="cp-container">
        <?php if ($selectedOffer !== null): ?>
            <a class="cp-text-link" href="<?= e(route($favoritesOnly ? 'offers/favorites' : 'offers')) ?>">← <?= $favoritesOnly ? 'Retour à mes favoris' : 'Retour aux offres' ?></a>
            <article class="cp-panel cp-offer-detail">
                <?php if ($selectedOffer->isFeatured()): ?><span class="cp-offer-featured-badge">★ Offre à la une</span><?php endif; ?>
                <?php if (!empty($matchProfileReady) && !empty($offerMatches[$selectedOffer->getId()]['score'])): ?><div class="cp-offer-match"><strong><?= (int) $offerMatches[$selectedOffer->getId()]['score'] ?>% de correspondance</strong><span><?= e(implode(' · ', $offerMatches[$selectedOffer->getId()]['reasons'])) ?></span></div><?php endif; ?>
                <div class="cp-offer-brand"><?php if ($selectedOffer->getCompanyLogo() !== ''): ?><img src="<?= e($selectedOffer->getCompanyLogo()) ?>" alt="Logo <?= e($selectedOffer->getCompany()) ?>" class="cp-company-logo cp-company-logo--large"><?php else: ?><span class="cp-company-logo cp-company-logo--large cp-company-logo--fallback"><?= e(mb_strtoupper(mb_substr($selectedOffer->getCompany(), 0, 1))) ?></span><?php endif; ?><div><p class="cp-eyebrow">OPPORTUNITÉ CHEZ</p><p class="cp-offer-company"><?= e($selectedOffer->getCompany()) ?></p></div></div>
                <div class="cp-offer-tags"><span class="cp-offer-type"><?= e($selectedOffer->getTypeName()) ?></span><span class="cp-offer-mode"><?= e($selectedOffer->getWorkMode()) ?></span><?php if ($selectedOffer->getRegion() !== ''): ?><span class="cp-offer-region"><?= e($selectedOffer->getRegion()) ?></span><?php endif; ?></div>
                <h1><?= e($selectedOffer->getTitle()) ?></h1>
                <p class="cp-muted"><i class="fa fa-map-marker" aria-hidden="true"></i> <?= e($selectedOffer->getLocation()) ?></p>
                <p class="cp-muted">Date limite : <?= e($selectedOffer->getDeadline() ?: 'Non précisée') ?></p>
                <?php if (!empty($isStudent)): ?>
                    <?php $isFavorite = in_array($selectedOffer->getId(), $favoriteIds, true); ?>
                    <form method="post" action="<?= e(route($favoritesOnly ? 'offers/favorites' : 'offers')) ?>" class="cp-favorite-form">
                        <?= csrf_input() ?><input type="hidden" name="offer_id" value="<?= (int) $selectedOffer->getId() ?>">
                        <input type="hidden" name="favorite_action" value="<?= $isFavorite ? 'remove' : 'add' ?>">
                        <input type="hidden" name="return_action" value="<?= $favoritesOnly ? 'offers/favorites' : 'offers' ?>">
                        <?php if (!$favoritesOnly): ?><input type="hidden" name="return_id" value="<?= (int) $selectedOffer->getId() ?>"><?php endif; ?>
                        <button class="cp-btn cp-btn--outline" type="submit"><?= $isFavorite ? '♥ Retirer des favoris' : '♡ Ajouter aux favoris' ?></button>
                    </form>
                <?php elseif (!empty($isAuthenticated)): ?>
                    <span class="cp-muted">Les favoris sont réservés aux étudiants.</span>
                <?php else: ?>
                    <a class="cp-btn cp-btn--outline" href="<?= e(route('login')) ?>">Connectez-vous pour enregistrer cette offre</a>
                <?php endif; ?>
                <?php
                $appliedHere = $applicationsByOffer[$selectedOffer->getId()] ?? null;
                if (!empty($isStudent)):
                    if ($appliedHere !== null): ?>
                        <div class="cp-apply-box cp-apply-box--done">
                            <p><strong>Vous avez déjà postulé à cette offre.</strong> Statut : <span class="cp-status-chip cp-status-chip--<?= e(\CareerPulse\ApplicationStatus::tone($appliedHere['status'])) ?>"><?= e($appliedHere['status']) ?></span></p>
                            <a class="cp-btn cp-btn--outline cp-btn--sm" href="<?= e(route('applications/show', ['id' => $appliedHere['id']])) ?>">Voir le suivi de ma candidature</a>
                        </div>
                    <?php else: ?>
                        <section class="cp-apply-box" id="postuler" aria-labelledby="cp-apply-title">
                            <h2 id="cp-apply-title">Postuler à cette offre</h2>
                            <form method="post" action="<?= e(route('applications/apply')) ?>" enctype="multipart/form-data" class="cp-app-form" data-cp-validate>
                                <?= csrf_input() ?>
                                <input type="hidden" name="offer_id" value="<?= (int) $selectedOffer->getId() ?>">
                                <div class="cp-field"><label for="cover-letter">Lettre de motivation <span aria-hidden="true">*</span></label><textarea class="cp-input" id="cover-letter" name="cover_letter" rows="7" maxlength="2000" data-v="required max pattern" data-max="2000" data-pattern="^[\s\S]{50,}$" data-pattern-message="La lettre doit contenir au moins 50 caractères." data-label="La lettre de motivation" placeholder="Présentez votre parcours et expliquez pourquoi cette offre vous intéresse (50 à 2000 caractères)."></textarea></div>
                                <div class="cp-field"><label for="cv-file">CV au format PDF (facultatif, 2 Mo max)</label><input class="cp-input" id="cv-file" name="cv" type="file" accept="application/pdf,.pdf" data-cv-input></div>
                                <label class="cp-check"><input type="checkbox" name="share_consent" value="1" required> <span>J’accepte que ma candidature (lettre, CV, nom et e-mail) soit transmise à l’employeur.</span></label>
                                <button class="cp-btn cp-btn--primary" type="submit">Envoyer ma candidature</button>
                            </form>
                        </section>
                    <?php endif;
                endif; ?>
                <hr>
                <h2>Description</h2>
                <p><?= nl2br(e($selectedOffer->getDescription())) ?></p>
                <?php if ($selectedOffer->getRequirements() !== ''): ?><h2>Profil recherché</h2><p><?= nl2br(e($selectedOffer->getRequirements())) ?></p><?php endif; ?>
                <a href="<?= e(route('offers')) ?>" class="cp-btn cp-btn--primary">Parcourir les autres offres</a>
            </article>
        <?php else: ?>
            <header class="cp-page-heading cp-offers-heading">
                <p class="cp-eyebrow">CARRIÈRE &amp; OPPORTUNITÉS</p>
                <h1><?= !empty($favoritesOnly) ? 'Mes offres favorites' : 'Offres de stage et d’emploi' ?></h1>
                <p class="cp-muted"><?= !empty($favoritesOnly) ? 'Retrouvez ici les offres que vous avez enregistrées.' : 'Découvrez des opportunités qui correspondent à votre parcours, puis filtrez par type, région et mode de travail.' ?></p>
                <?php if (!empty($isStudent) && empty($favoritesOnly)): ?><a class="cp-btn cp-btn--outline cp-favorites-link" href="<?= e(route('offers/favorites')) ?>">♥ Mes favoris (<?= count($favoriteIds) ?>)</a><?php endif; ?>
            </header>

            <form method="get" action="index.php" class="cp-panel cp-offer-filters">
                <input type="hidden" name="action" value="offers">
                <div class="cp-field"><label for="offer-search">Mot-clé, entreprise ou ville</label><input class="cp-input" id="offer-search" type="search" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Ex. développeur, stage, Tunis"></div>
                <div class="cp-field"><label for="offer-type-filter">Type d’offre</label><select class="cp-input" id="offer-type-filter" name="type_id"><option value="0">Tous les types</option><?php foreach ($offerTypes as $type): ?><option value="<?= $type->getId() ?>" <?= $selectedType === $type->getId() ? 'selected' : '' ?>><?= e($type->getName()) ?></option><?php endforeach; ?></select></div>
                <div class="cp-field"><label for="offer-mode-filter">Mode de travail</label><select class="cp-input" id="offer-mode-filter" name="work_mode"><option value="">Tous les modes</option><?php foreach (['Sur site','Hybride','Télétravail'] as $mode): ?><option value="<?= e($mode) ?>" <?= $selectedWorkMode === $mode ? 'selected' : '' ?>><?= e($mode) ?></option><?php endforeach; ?></select></div>
                <div class="cp-field"><label for="offer-region-filter">Région</label><select class="cp-input" id="offer-region-filter" name="region"><option value="">Toutes les régions</option><option value="__empty" <?= $selectedRegion === '__empty' ? 'selected' : '' ?>>Région non renseignée</option><?php foreach ($offerRegions as $region): ?><option value="<?= e($region) ?>" <?= $selectedRegion === $region ? 'selected' : '' ?>><?= e($region) ?></option><?php endforeach; ?></select></div>
                <div class="cp-field"><label for="offer-deadline-from">Date limite à partir du</label><input class="cp-input" id="offer-deadline-from" type="date" name="deadline_from" value="<?= e($selectedDeadlineFrom) ?>"></div>
                <div class="cp-field"><label for="offer-deadline-to">Date limite jusqu’au</label><input class="cp-input" id="offer-deadline-to" type="date" name="deadline_to" value="<?= e($selectedDeadlineTo) ?>"></div>
                <div class="cp-offer-filter-actions"><button type="submit" class="cp-btn cp-btn--primary">Rechercher</button><a href="<?= e(route('offers')) ?>" class="cp-btn cp-btn--outline">Réinitialiser</a></div>
            </form>

            <?php if (!empty($isStudent) && empty($matchProfileReady)): ?>
                <div class="cp-panel cp-match-hint"><strong>Personnalisez vos recommandations</strong><span>Ajoutez vos compétences, votre filière ou votre objectif dans votre <a href="<?= e(route('profile')) ?>">profil</a>.</span></div>
            <?php endif; ?>
            <?php if (!empty($matchProfileReady)): ?><div class="cp-match-hint"><strong>CareerPulse Match</strong><span>Le score compare vos compétences, votre filière, votre objectif et votre niveau du quiz avec chaque offre.</span></div><?php endif; ?>
            <div class="cp-offers-results-head"><h2 class="cp-section-title"><?= count($offers) ?> offre(s) disponible(s)</h2></div>
            <?php if ($offers === []): ?>
                <div class="cp-panel cp-empty-state"><h2><?= !empty($favoritesOnly) ? 'Aucune offre favorite pour le moment' : 'Aucune offre trouvée' ?></h2><p class="cp-muted"><?= !empty($favoritesOnly) ? 'Enregistrez une offre avec le bouton « Ajouter aux favoris » pour la retrouver ici.' : 'Essayez un autre mot-clé ou retirez un filtre.' ?></p><a href="<?= e(route('offers')) ?>" class="cp-btn cp-btn--outline">Parcourir les offres</a></div>
            <?php else: ?>
                <div class="cp-offers-grid">
                    <?php foreach ($offers as $offer): ?>
                        <article class="cp-panel cp-offer-card<?= $offer->isFeatured() ? ' cp-offer-card--featured' : '' ?>">
                            <?php if ($offer->isFeatured()): ?><span class="cp-offer-featured-badge">★ À la une</span><?php endif; ?>
                            <?php if (!empty($matchProfileReady) && !empty($offerMatches[$offer->getId()]['score'])): ?><div class="cp-offer-match"><strong><?= (int) $offerMatches[$offer->getId()]['score'] ?>% de correspondance</strong><span><?= e(implode(' · ', $offerMatches[$offer->getId()]['reasons'])) ?></span></div><?php endif; ?>
                            <div class="cp-offer-brand"><?php if ($offer->getCompanyLogo() !== ''): ?><img src="<?= e($offer->getCompanyLogo()) ?>" alt="Logo <?= e($offer->getCompany()) ?>" class="cp-company-logo cp-company-logo--card"><?php else: ?><span class="cp-company-logo cp-company-logo--card cp-company-logo--fallback"><?= e(mb_strtoupper(mb_substr($offer->getCompany(), 0, 1))) ?></span><?php endif; ?><div><p class="cp-offer-company"><?= e($offer->getCompany()) ?></p><p class="cp-muted cp-offer-location"><?= e($offer->getLocation()) ?><?= $offer->getRegion() !== '' ? ' · ' . e($offer->getRegion()) : '' ?></p></div></div>
                            <div class="cp-offer-tags"><span class="cp-offer-type"><?= e($offer->getTypeName()) ?></span><span class="cp-offer-mode"><?= e($offer->getWorkMode()) ?></span><?php if (isset($applicationsByOffer[$offer->getId()])): ?><span class="cp-status-chip cp-status-chip--<?= e(\CareerPulse\ApplicationStatus::tone($applicationsByOffer[$offer->getId()]['status'])) ?>">Candidature : <?= e($applicationsByOffer[$offer->getId()]['status']) ?></span><?php endif; ?></div>
                            <h2><?= e($offer->getTitle()) ?></h2>
                            <p><?= e(mb_substr($offer->getDescription(), 0, 180)) ?><?= mb_strlen($offer->getDescription()) > 180 ? '…' : '' ?></p>
                            <?php if (!empty($isStudent)): ?>
                                <?php $isFavorite = in_array($offer->getId(), $favoriteIds, true); ?>
                                <form method="post" action="<?= e(route($favoritesOnly ? 'offers/favorites' : 'offers')) ?>" class="cp-favorite-form">
                                    <?= csrf_input() ?><input type="hidden" name="offer_id" value="<?= (int) $offer->getId() ?>">
                                    <input type="hidden" name="favorite_action" value="<?= $isFavorite ? 'remove' : 'add' ?>">
                                    <input type="hidden" name="return_action" value="<?= $favoritesOnly ? 'offers/favorites' : 'offers' ?>">
                                    <button class="cp-btn cp-btn--outline cp-btn--sm" type="submit"><?= $isFavorite ? '♥ Retirer des favoris' : '♡ Ajouter aux favoris' ?></button>
                                </form>
                            <?php endif; ?>
                            <div class="cp-offer-card-footer"><small>Date limite : <?= e($offer->getDeadline() ?: 'Non précisée') ?></small><a class="cp-btn cp-btn--primary cp-btn--sm" href="<?= e(route($favoritesOnly ? 'offers/favorites' : 'offers', ['id' => $offer->getId()])) ?>">Voir le détail</a></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
