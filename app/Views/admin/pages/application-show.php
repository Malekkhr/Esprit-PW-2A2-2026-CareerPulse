<?php
use CareerPulse\ApplicationStatus;
/** @var CareerPulse\Models\ApplicationModel $application */
$locked = ApplicationStatus::isLocked($application->getStatus());
$kindLabels = ['status' => 'Statut', 'interview' => 'Entretien', 'note' => 'Note'];
?>
<div class="adm-head">
    <div>
        <p class="adm-eyebrow">CANDIDATURE N° <?= (int) $application->getId() ?></p>
        <h1 class="adm-title"><?= e($application->getUsername()) ?> → <?= e($application->getOfferTitle()) ?></h1>
        <p class="adm-sub"><?= e($application->getCompany()) ?> · <?= e($application->getTypeName()) ?> · envoyée le <?= e(date('d/m/Y H:i', strtotime((string) $application->getCreatedAt()))) ?></p>
    </div>
    <div class="adm-actions">
        <a class="adm-btn" href="<?= e(route('admin/applications')) ?>">← Retour à la liste</a>
        <a class="adm-btn" href="<?= e(route('admin/users/show', ['id' => $application->getUserId()])) ?>">Fiche étudiant</a>
    </div>
</div>

<div class="adm-split">
    <div>
        <section class="adm-card">
            <h2>Candidature</h2>
            <dl class="adm-dl">
                <dt>Statut</dt><dd><span class="adm-badge adm-tone-<?= e(ApplicationStatus::tone($application->getStatus())) ?>"><?= e($application->getStatus()) ?></span></dd>
                <dt>Étudiant</dt><dd><?= e($application->getUsername()) ?> · <?= e($application->getEmail()) ?></dd>
                <dt>CV</dt><dd><?php if ($application->hasCv()): ?><a href="<?= e(route('applications/cv', ['id' => $application->getId()])) ?>">Télécharger <?= e($application->getCvOriginalName()) ?></a><?php else: ?>Aucun CV joint<?php endif; ?></dd>
                <dt>Prochain entretien</dt><dd><?= $application->getNextInterviewAt() !== '' ? e(date('d/m/Y H:i', strtotime((string) $application->getNextInterviewAt()))) : '—' ?></dd>
            </dl>
            <h3 class="adm-strong" style="margin:18px 0 8px">Lettre de motivation</h3>
            <p class="adm-letter"><?= nl2br(e($application->getCoverLetter())) ?></p>
        </section>

        <section class="adm-card">
            <h2>Chronologie</h2>
            <ol class="adm-timeline">
                <?php foreach ($events as $event): ?>
                    <li>
                        <span class="adm-badge adm-tone-<?= $event['kind'] === 'interview' ? 'info' : ($event['kind'] === 'note' ? 'warn' : 'off') ?>"><?= e($kindLabels[$event['kind']] ?? $event['kind']) ?></span>
                        <strong><?= e($event['title']) ?></strong>
                        <?php if ($event['kind'] === 'interview' && $event['event_at'] !== null): ?><small>Entretien le <?= e(date('d/m/Y H:i', strtotime((string) $event['event_at']))) ?></small><?php endif; ?>
                        <?php if ($event['details'] !== null && $event['details'] !== ''): ?><p><?= nl2br(e($event['details'])) ?></p><?php endif; ?>
                        <small><?= e(date('d/m/Y H:i', strtotime((string) $event['created_at']))) ?> · <?= $event['author_role'] === 'admin' ? 'Équipe' : 'Étudiant' ?><?= $event['author_name'] !== null ? ' (' . e($event['author_name']) . ')' : '' ?></small>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>

    <div>
        <?php if ($locked): ?>
            <section class="adm-card"><h2>Candidature retirée</h2><p class="adm-sub">L’étudiant a retiré cette candidature : plus aucune modification n’est possible. Vous pouvez encore la supprimer depuis la liste.</p></section>
        <?php else: ?>
            <section class="adm-card">
                <h2>Changer le statut</h2>
                <form method="post" action="<?= e(route('admin/applications/status')) ?>" data-cp-validate novalidate>
                    <?= csrf_input() ?><input type="hidden" name="application_id" value="<?= (int) $application->getId() ?>">
                    <div class="adm-field"><label for="app-status">Nouveau statut</label>
                        <select class="adm-select" id="app-status" name="status">
                            <?php foreach (ApplicationStatus::ADMIN_ASSIGNABLE as $status): ?>
                                <option value="<?= e($status) ?>" <?= $application->getStatus() === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="adm-field"><label for="app-comment">Commentaire (visible de l’étudiant)</label>
                        <textarea class="adm-textarea" id="app-comment" name="comment" rows="3" maxlength="500" data-v="max" data-max="500" data-label="Le commentaire"></textarea></div>
                    <button class="adm-btn adm-btn--primary" type="submit">Mettre à jour</button>
                </form>
            </section>

            <section class="adm-card">
                <h2>Planifier un entretien</h2>
                <form method="post" action="<?= e(route('admin/applications/event')) ?>" data-cp-validate novalidate>
                    <?= csrf_input() ?><input type="hidden" name="application_id" value="<?= (int) $application->getId() ?>"><input type="hidden" name="kind" value="interview">
                    <div class="adm-field"><label for="adm-iv-title">Intitulé</label><input class="adm-input" id="adm-iv-title" name="title" type="text" maxlength="160" data-v="required max" data-max="160" placeholder="Ex. Entretien RH" required></div>
                    <div class="adm-field"><label for="adm-iv-date">Date et heure</label><input class="adm-input" id="adm-iv-date" name="event_at" type="datetime-local" data-v="required" required></div>
                    <div class="adm-field"><label for="adm-iv-details">Détails (lieu, lien visio)</label><textarea class="adm-textarea" id="adm-iv-details" name="details" rows="2" maxlength="1000" data-v="max" data-max="1000" data-label="Les détails"></textarea></div>
                    <button class="adm-btn adm-btn--primary" type="submit">Planifier</button>
                    <p class="adm-help">Une candidature « Envoyée » ou « En étude » passe automatiquement à « Entretien ».</p>
                </form>
            </section>

            <section class="adm-card">
                <h2>Commentaire de l’équipe</h2>
                <form method="post" action="<?= e(route('admin/applications/event')) ?>" data-cp-validate novalidate>
                    <?= csrf_input() ?><input type="hidden" name="application_id" value="<?= (int) $application->getId() ?>"><input type="hidden" name="kind" value="note">
                    <div class="adm-field"><label for="adm-note" class="sr-only">Commentaire</label><textarea class="adm-textarea" id="adm-note" name="details" rows="3" maxlength="1000" data-v="required max" data-max="1000" data-label="Le commentaire" required></textarea></div>
                    <button class="adm-btn" type="submit">Ajouter</button>
                </form>
            </section>
        <?php endif; ?>
    </div>
</div>
