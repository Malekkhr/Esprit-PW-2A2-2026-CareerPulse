<?php
$messages = [
    'Débutant' => 'Vous débutez, et c’est un très bon point de départ : nous avons débloqué les formations de niveau Débutant pour bien poser les bases.',
    'Intermédiaire' => 'Vous maîtrisez déjà les bases : les formations de niveau Débutant et Intermédiaire sont débloquées.',
    'Avancé' => 'Excellent niveau ! Toutes les formations du catalogue sont débloquées pour vous.',
];
?>
<main class="cp-section">
    <div class="cp-container cp-quiz-result">
        <div class="cp-page-heading">
            <p class="cp-eyebrow">RÉSULTAT DU QUIZ</p>
            <h1>Votre niveau : <?= e($level) ?></h1>
        </div>

        <section class="cp-panel cp-quiz-summary">
            <div class="cp-quiz-score" aria-label="Score">
                <strong><?= (int) $score ?></strong><span>/ <?= (int) $total ?></span>
            </div>
            <div>
                <p><span class="cp-badge cp-badge--user">Niveau <?= e($level) ?></span></p>
                <p><?= e($messages[$level] ?? '') ?></p>
                <?php if ($lockedCount > 0): ?>
                    <p class="cp-muted cp-small"><i class="fa fa-lock" aria-hidden="true"></i> <?= (int) $lockedCount ?> formation(s) de niveau supérieur restent verrouillées pour le moment.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="cp-panel">
            <div class="cp-side-head"><h2>Formations débloquées pour vous</h2><span class="cp-status-label"><?= count($accessibleCourses) ?></span></div>
            <?php if (empty($accessibleCourses)): ?>
                <p class="cp-muted">Aucune formation de votre niveau n’est publiée pour le moment.</p>
            <?php else: ?>
                <ul class="cp-enrolled">
                    <?php foreach ($accessibleCourses as $course): ?>
                        <li>
                            <div>
                                <strong><a href="<?= e(route('course', ['id' => $course->getId()])) ?>"><?= e($course->getTitle()) ?></a></strong>
                                <small class="cp-muted"><?= e($course->getCategory()) ?> · <?= e($course->getDuration()) ?> · <?= e($course->getLevel()) ?></small>
                            </div>
                            <a href="<?= e(route('course', ['id' => $course->getId()])) ?>" class="cp-btn cp-btn--outline cp-btn--sm">Voir</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <div class="cp-btn-row cp-mt">
                <a href="<?= e(route('courses')) ?>" class="cp-btn cp-btn--primary">Parcourir le catalogue</a>
                <?php if (!empty($canRetake)): ?>
                    <a href="<?= e(route('quiz', ['retake' => 1])) ?>" class="cp-btn cp-btn--outline">Repasser le quiz</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
