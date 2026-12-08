<?php
use CareerPulse\ApplicationStatus;
/** @var CareerPulse\Models\ApplicationModel $application */
$locked = ApplicationStatus::isLocked($application->getStatus());
$icons = ['status' => 'fa-flag', 'interview' => 'fa-calendar', 'note' => 'fa-pencil'];
?>
<main class="cp-section cp-apps-page">
    <div class="cp-container">
        <a class="cp-text-link" href="<?= e(route('applications')) ?>">← Mes candidatures</a>

        <header class="cp-page-heading cp-app-heading">
            <p class="cp-eyebrow"><?= e($application->getCompany()) ?> · <?= e($application->getTypeName()) ?></p>
            <h1><?= e($application->getOfferTitle()) ?></h1>
            <p><span class="cp-status-chip cp-status-chip--<?= e(ApplicationStatus::tone($application->getStatus())) ?>"><?= e($application->getStatus()) ?></span>
                <span class="cp-muted">Envoyée le <?= e(date('d/m/Y H:i', strtotime((string) $application->getCreatedAt()))) ?></span></p>
            <p><a class="cp-text-link" href="<?= e(route('offers', ['id' => $application->getOfferId()])) ?>">Revoir l’offre</a></p>
        </header>

        <div class="cp-app-detail-grid">
            <div class="cp-app-detail-main">
                <section class="cp-panel" aria-labelledby="cp-app-timeline">
                    <h2 class="cp-panel-title" id="cp-app-timeline">Chronologie de ma candidature</h2>
                    <ol class="cp-timeline">
                        <?php foreach ($events as $event): ?>
                            <li class="cp-timeline-item cp-timeline-item--<?= e($event['kind']) ?>">
                                <span class="cp-timeline-icon"><i class="fa <?= e($icons[$event['kind']] ?? 'fa-circle') ?>" aria-hidden="true"></i></span>
                                <div>
                                    <p class="cp-timeline-title"><?= e($event['title']) ?></p>
                                    <?php if ($event['kind'] === 'interview' && $event['event_at'] !== null): ?>
                                        <p class="cp-timeline-when"><i class="fa fa-clock-o" aria-hidden="true"></i> <?= e(date('d/m/Y H:i', strtotime((string) $event['event_at']))) ?><?= strtotime((string) $event['event_at']) >= time() ? ' · à venir' : '' ?></p>
                                    <?php endif; ?>
                                    <?php if ($event['details'] !== null && $event['details'] !== ''): ?><p class="cp-timeline-text"><?= nl2br(e($event['details'])) ?></p><?php endif; ?>
                                    <small class="cp-muted"><?= e(date('d/m/Y H:i', strtotime((string) $event['created_at']))) ?> · <?= $event['author_role'] === 'admin' ? 'Équipe CareerPulse' : 'Vous' ?></small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>

                <section class="cp-panel" aria-labelledby="cp-app-letter">
                    <h2 class="cp-panel-title" id="cp-app-letter">Ma lettre de motivation</h2>
                    <p class="cp-app-letter"><?= nl2br(e($application->getCoverLetter())) ?></p>
                    <p><?php if ($application->hasCv()): ?>
                        <a class="cp-btn cp-btn--outline cp-btn--sm" href="<?= e(route('applications/cv', ['id' => $application->getId()])) ?>"><i class="fa fa-file-pdf-o" aria-hidden="true"></i> Télécharger mon CV (<?= e($application->getCvOriginalName()) ?>)</a>
                    <?php else: ?><span class="cp-muted">Aucun CV joint.</span><?php endif; ?></p>
                </section>
            </div>

            <aside class="cp-app-detail-side">
                <?php if ($locked): ?>
                    <section class="cp-panel"><h2 class="cp-panel-title">Candidature retirée</h2><p class="cp-muted">Vous avez retiré cette candidature : elle n’est plus modifiable. L’historique reste consultable.</p></section>
                <?php else: ?>
                    <section class="cp-panel" aria-labelledby="cp-app-add-interview">
                        <h2 class="cp-panel-title" id="cp-app-add-interview">Ajouter un entretien</h2>
                        <p class="cp-muted cp-small">Il apparaîtra dans vos rappels « Prochains entretiens ».</p>
                        <form method="post" action="<?= e(route('applications/event')) ?>" class="cp-app-form" data-cp-validate novalidate>
                            <?= csrf_input() ?>
                            <input type="hidden" name="application_id" value="<?= (int) $application->getId() ?>">
                            <input type="hidden" name="kind" value="interview">
                            <div class="cp-field"><label for="iv-title">Intitulé <span aria-hidden="true">*</span></label><input class="cp-input" id="iv-title" name="title" type="text" maxlength="160" data-v="required max" data-max="160" placeholder="Ex. Entretien technique" required></div>
                            <div class="cp-field"><label for="iv-date">Date et heure <span aria-hidden="true">*</span></label><input class="cp-input" id="iv-date" name="event_at" type="datetime-local" data-v="required" required></div>
                            <div class="cp-field"><label for="iv-details">Détails (lieu, lien, contact)</label><textarea class="cp-input" id="iv-details" name="details" rows="3" maxlength="1000" data-v="max" data-max="1000"></textarea></div>
                            <button class="cp-btn cp-btn--primary cp-btn--sm" type="submit">Ajouter l’entretien</button>
                        </form>
                    </section>

                    <section class="cp-panel" aria-labelledby="cp-app-add-note">
                        <h2 class="cp-panel-title" id="cp-app-add-note">Ajouter une note</h2>
                        <form method="post" action="<?= e(route('applications/event')) ?>" class="cp-app-form" data-cp-validate novalidate>
                            <?= csrf_input() ?>
                            <input type="hidden" name="application_id" value="<?= (int) $application->getId() ?>">
                            <input type="hidden" name="kind" value="note">
                            <div class="cp-field"><label for="note-details" class="sr-only">Note</label><textarea class="cp-input" id="note-details" name="details" rows="3" maxlength="1000" data-v="required max" data-max="1000" data-label="La note" placeholder="Relance envoyée, points à préparer…" required></textarea></div>
                            <button class="cp-btn cp-btn--outline cp-btn--sm" type="submit">Ajouter la note</button>
                        </form>
                    </section>

                    <?php if (ApplicationStatus::canWithdraw($application->getStatus())): ?>
                        <section class="cp-panel">
                            <h2 class="cp-panel-title">Retirer ma candidature</h2>
                            <p class="cp-muted cp-small">Action définitive : l’employeur ne la traitera plus.</p>
                            <form method="post" action="<?= e(route('applications/withdraw')) ?>" data-confirm="Retirer définitivement cette candidature ?">
                                <?= csrf_input() ?>
                                <input type="hidden" name="application_id" value="<?= (int) $application->getId() ?>">
                                <button class="cp-btn cp-btn--outline cp-btn--sm cp-btn--danger" type="submit">Retirer ma candidature</button>
                            </form>
                        </section>
                    <?php endif; ?>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</main>
