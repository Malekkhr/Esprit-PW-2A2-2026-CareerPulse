<?php
use CareerPulse\ApplicationStatus;
/** @var CareerPulse\Models\ApplicationModel[] $applications */
$byStatus = $stats['by_status'];
?>
<div class="adm-head">
    <div>
        <p class="adm-eyebrow">CANDIDATURE &amp; SUIVI DE CARRIÈRE</p>
        <h1 class="adm-title">Candidatures</h1>
        <p class="adm-sub"><?= count($applications) ?> affichée(s) sur <?= (int) $stats['total'] ?> candidature(s). Traitez les statuts, planifiez les entretiens et commentez.</p>
    </div>
</div>

<div class="adm-kpis">
    <article class="adm-card adm-kpi"><strong><?= (int) $stats['total'] ?></strong><span>Candidatures</span></article>
    <article class="adm-card adm-kpi"><strong><?= (int) $byStatus[ApplicationStatus::SENT] ?></strong><span>À traiter (envoyées)</span></article>
    <article class="adm-card adm-kpi"><strong><?= (int) $byStatus[ApplicationStatus::INTERVIEW] ?></strong><span>En entretien</span></article>
    <article class="adm-card adm-kpi"><strong><?= (int) $byStatus[ApplicationStatus::ACCEPTED] ?></strong><span>Acceptées</span></article>
</div>

<?php if (!empty($upcoming)): ?>
<section class="adm-card">
    <h2>Entretiens à venir</h2>
    <ul class="adm-reminders">
        <?php foreach ($upcoming as $interview): ?>
            <li><strong><?= e(date('d/m/Y H:i', strtotime((string) $interview['event_at']))) ?></strong> — <?= e($interview['title']) ?> · <a href="<?= e(route('admin/applications/show', ['id' => $interview['application_id']])) ?>"><?= e($interview['username']) ?> → <?= e($interview['offer_title']) ?> (<?= e($interview['company']) ?>)</a></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="adm-card">
    <form class="adm-toolbar" method="get" action="index.php">
        <input type="hidden" name="action" value="admin/applications">
        <input class="adm-input" type="search" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Rechercher (étudiant, e-mail, offre, entreprise)…" aria-label="Rechercher une candidature">
        <select class="adm-select" name="status" aria-label="Filtrer par statut">
            <option value="">Tous les statuts</option>
            <?php foreach (ApplicationStatus::ALL as $status): ?>
                <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e($status) ?> (<?= (int) $byStatus[$status] ?>)</option>
            <?php endforeach; ?>
        </select>
        <button class="adm-btn" type="submit">Filtrer</button>
        <?php if ($search !== '' || $statusFilter !== ''): ?><a class="adm-btn" href="<?= e(route('admin/applications')) ?>">Réinitialiser</a><?php endif; ?>
    </form>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Étudiant</th><th>Offre</th><th>Statut</th><th>Entretien</th><th>Dernière activité</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($applications === []): ?>
                <tr><td colspan="6" class="adm-empty">Aucune candidature ne correspond à la recherche.</td></tr>
            <?php endif; ?>
            <?php foreach ($applications as $application): ?>
                <tr>
                    <td><span class="adm-strong"><?= e($application->getUsername()) ?></span><small><?= e($application->getEmail()) ?></small></td>
                    <td><span class="adm-strong"><?= e($application->getOfferTitle()) ?></span><small><?= e($application->getCompany()) ?> · <?= e($application->getTypeName()) ?></small></td>
                    <td><span class="adm-badge adm-tone-<?= e(ApplicationStatus::tone($application->getStatus())) ?>"><?= e($application->getStatus()) ?></span></td>
                    <td><?= $application->getNextInterviewAt() !== '' ? e(date('d/m/Y H:i', strtotime((string) $application->getNextInterviewAt()))) : '—' ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime((string) $application->getUpdatedAt()))) ?></td>
                    <td class="adm-actions">
                        <a class="adm-btn adm-btn--sm" href="<?= e(route('admin/applications/show', ['id' => $application->getId()])) ?>">Traiter</a>
                        <form method="post" action="<?= e(route('admin/applications/delete')) ?>" class="adm-inline" data-confirm="Supprimer définitivement cette candidature et son CV ?">
                            <?= csrf_input() ?><input type="hidden" name="application_id" value="<?= (int) $application->getId() ?>">
                            <button class="adm-btn adm-btn--sm adm-btn--danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
