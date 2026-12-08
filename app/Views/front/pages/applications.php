<?php
use CareerPulse\ApplicationStatus;
/** @var CareerPulse\Models\ApplicationModel[] $applications */
$byStatus = $stats['by_status'];
?>
<main class="cp-section cp-apps-page">
    <div class="cp-container">
        <header class="cp-page-heading">
            <p class="cp-eyebrow">CANDIDATURE &amp; SUIVI DE CARRIÈRE</p>
            <h1>Mes candidatures</h1>
            <p class="cp-muted">Suivez l’avancement de chaque candidature, vos entretiens et vos notes au même endroit.</p>
        </header>

        <section class="cp-app-kpis" aria-label="Statistiques de mes candidatures">
            <article class="cp-panel cp-app-kpi"><strong><?= (int) $stats['total'] ?></strong><span>Candidature(s) envoyée(s)</span></article>
            <article class="cp-panel cp-app-kpi"><strong><?= (int) $stats['open'] ?></strong><span>En attente de décision</span></article>
            <article class="cp-panel cp-app-kpi"><strong><?= (int) $byStatus[ApplicationStatus::ACCEPTED] ?></strong><span>Acceptée(s)</span></article>
            <article class="cp-panel cp-app-kpi"><strong><?= (int) $stats['response_rate'] ?> %</strong><span>Taux de réponse</span></article>
        </section>

        <div class="cp-app-grid">
            <section class="cp-panel" aria-labelledby="cp-app-breakdown">
                <h2 class="cp-panel-title" id="cp-app-breakdown">Répartition par statut</h2>
                <?php if ((int) $stats['total'] === 0): ?>
                    <p class="cp-muted">Aucune candidature pour le moment.</p>
                <?php else: ?>
                    <ul class="cp-app-bars">
                        <?php foreach (ApplicationStatus::ALL as $status): ?>
                            <?php $count = (int) $byStatus[$status]; $percent = (int) round($count / max(1, (int) $stats['total']) * 100); ?>
                            <li>
                                <span class="cp-app-bar-label"><?= e($status) ?></span>
                                <span class="cp-app-bar" role="img" aria-label="<?= $count ?> candidature(s) <?= e(mb_strtolower($status)) ?>(s)"><span class="cp-app-bar-fill cp-app-bar-fill--<?= e(ApplicationStatus::tone($status)) ?>" style="width: <?= $percent ?>%"></span></span>
                                <strong><?= $count ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="cp-panel" aria-labelledby="cp-app-reminders">
                <h2 class="cp-panel-title" id="cp-app-reminders">Prochains entretiens</h2>
                <?php if (empty($upcoming)): ?>
                    <p class="cp-muted">Aucun entretien à venir. Ajoutez-en un depuis le suivi d’une candidature.</p>
                <?php else: ?>
                    <ul class="cp-app-reminders">
                        <?php foreach ($upcoming as $interview): ?>
                            <li>
                                <i class="fa fa-calendar" aria-hidden="true"></i>
                                <span><strong><?= e(date('d/m/Y H:i', strtotime((string) $interview['event_at']))) ?></strong>
                                    <small><?= e($interview['title']) ?> · <a href="<?= e(route('applications/show', ['id' => $interview['application_id']])) ?>"><?= e($interview['offer_title']) ?> — <?= e($interview['company']) ?></a></small></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <nav class="cp-app-filters" aria-label="Filtrer par statut">
            <a class="cp-pill<?= $statusFilter === '' ? ' is-active' : '' ?>" href="<?= e(route('applications')) ?>">Toutes</a>
            <?php foreach (ApplicationStatus::ALL as $status): ?>
                <a class="cp-pill<?= $statusFilter === $status ? ' is-active' : '' ?>" href="<?= e(route('applications', ['status' => $status])) ?>"><?= e($status) ?> (<?= (int) $byStatus[$status] ?>)</a>
            <?php endforeach; ?>
        </nav>

        <?php if ($applications === []): ?>
            <div class="cp-panel cp-empty-state">
                <h2><?= $statusFilter !== '' ? 'Aucune candidature avec ce statut' : 'Vous n’avez pas encore postulé' ?></h2>
                <p class="cp-muted">Parcourez les offres, ouvrez le détail de celle qui vous intéresse et envoyez votre candidature.</p>
                <a class="cp-btn cp-btn--primary" href="<?= e(route('offers')) ?>">Voir les offres</a>
            </div>
        <?php else: ?>
            <div class="cp-app-list">
                <?php foreach ($applications as $application): ?>
                    <article class="cp-panel cp-app-card">
                        <div class="cp-app-card-main">
                            <h2><a href="<?= e(route('applications/show', ['id' => $application->getId()])) ?>"><?= e($application->getOfferTitle()) ?></a></h2>
                            <p class="cp-muted"><?= e($application->getCompany()) ?> · <?= e($application->getTypeName()) ?> · envoyée le <?= e(date('d/m/Y', strtotime((string) $application->getCreatedAt()))) ?></p>
                            <?php if ($application->getNextInterviewAt() !== ''): ?>
                                <p class="cp-app-next"><i class="fa fa-calendar" aria-hidden="true"></i> Entretien le <?= e(date('d/m/Y H:i', strtotime((string) $application->getNextInterviewAt()))) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="cp-app-card-side">
                            <span class="cp-status-chip cp-status-chip--<?= e(ApplicationStatus::tone($application->getStatus())) ?>"><?= e($application->getStatus()) ?></span>
                            <a class="cp-btn cp-btn--outline cp-btn--sm" href="<?= e(route('applications/show', ['id' => $application->getId()])) ?>">Voir le suivi</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
