<?php
// Compétences : « PHP · HTML · CSS » ou « PHP, HTML, CSS » => liste de tags.
$skillList = array_values(array_filter(array_map('trim', preg_split('/[·,;|]/u', $course->getSkills()) ?: []), static fn (string $s): bool => $s !== ''));
$isLoggedIn = !empty($_SESSION['user_id']);
?>
<main class="cp-section">
    <div class="cp-container cp-course-detail">
        <nav class="cp-breadcrumb" aria-label="Fil d’Ariane">
            <a href="<?= e(route('courses')) ?>"><i class="fa fa-arrow-left" aria-hidden="true"></i> Retour aux formations</a>
        </nav>

        <div class="cp-course-detail-grid">
            <article class="cp-course-detail-main">
                <div class="cp-course-detail-hero">
                    <img src="<?= e($course->getImageUrl()) ?>" alt="Illustration de la formation <?= e($course->getTitle()) ?>">
                    <span class="cp-course-label"><?= e($course->getCategory()) ?></span>
                </div>

                <p class="cp-eyebrow">PRÉSENTATION DE LA FORMATION</p>
                <h1><?= e($course->getTitle()) ?></h1>
                <?php if ($course->getStatus() !== 'Publiée'): ?>
                    <p><span class="cp-badge cp-badge--admin">Brouillon (visible uniquement par les administrateurs)</span></p>
                <?php endif; ?>

                <section class="cp-detail-block">
                    <h2>À propos de cette formation</h2>
                    <?php if (trim($course->getDescription()) !== ''): ?>
                        <p><?= nl2br(e($course->getDescription())) ?></p>
                    <?php else: ?>
                        <p class="cp-muted">Aucune description détaillée n’a encore été renseignée pour cette formation.</p>
                    <?php endif; ?>
                </section>

                <?php if ($skillList !== []): ?>
                    <section class="cp-detail-block">
                        <h2>Compétences que vous allez acquérir</h2>
                        <ul class="cp-skill-tags">
                            <?php foreach ($skillList as $skill): ?>
                                <li><i class="fa fa-check" aria-hidden="true"></i> <?= e($skill) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <?php if ($category !== null): ?>
                    <section class="cp-detail-block">
                        <h2>Catégorie : <?= e($category->getName()) ?></h2>
                        <p class="cp-muted"><?= e($category->getDescription() !== '' ? $category->getDescription() : 'Aucune description pour cette catégorie.') ?></p>
                    </section>
                <?php endif; ?>
            </article>

            <aside class="cp-panel cp-course-detail-side" aria-label="Informations et inscription">
                <h2 class="cp-panel-title">En bref</h2>
                <table class="cp-table">
                    <tr><th>Catégorie</th><td><?= e($course->getCategory()) ?></td></tr>
                    <tr><th>Durée</th><td><?= e($course->getDuration()) ?></td></tr>
                    <tr><th>Niveau</th><td><?= e($course->getLevel()) ?></td></tr>
                    <tr><th>Tarif</th><td><?= number_format($course->getPrice(), 2, ',', ' ') ?> DT</td></tr>
                </table>

                <div class="cp-mt">
                    <?php if (!$isLoggedIn): ?>
                        <p class="cp-muted cp-small">Connectez-vous pour vous inscrire à cette formation.</p>
                        <a href="<?= e(route('login')) ?>" class="cp-btn cp-btn--primary cp-btn--block">Se connecter pour s’inscrire</a>
                        <p class="cp-small cp-mt">Pas encore de compte ? <a href="<?= e(route('register')) ?>">Créer un compte</a></p>
                    <?php elseif ($isEnrolled): ?>
                        <form method="post" action="<?= e(route('course', ['id' => $course->getId()])) ?>">
                            <?= csrf_input() ?>
                            <input type="hidden" name="course_id" value="<?= (int) $course->getId() ?>">
                            <p><span class="cp-type-tag"><i class="bi bi-check2-circle" aria-hidden="true"></i>&nbsp;Vous êtes inscrit</span></p>
                            <input type="hidden" name="action" value="unenroll">
                            <button type="submit" class="cp-btn cp-btn--outline cp-btn--block">Annuler mon inscription</button>
                        </form>
                    <?php elseif (($enrollmentStatus ?? null) === 'pending'): ?>
                        <form method="post" action="<?= e(route('course', ['id' => $course->getId()])) ?>">
                            <?= csrf_input() ?>
                            <input type="hidden" name="course_id" value="<?= (int) $course->getId() ?>">
                            <p><span class="cp-type-tag"><i class="bi bi-hourglass-split" aria-hidden="true"></i>&nbsp;Demande envoyée · en attente de validation</span></p>
                            <p class="cp-muted cp-small">Un administrateur doit accepter votre inscription avant que vous puissiez suivre la formation.</p>
                            <input type="hidden" name="action" value="unenroll">
                            <button type="submit" class="cp-btn cp-btn--outline cp-btn--block">Annuler ma demande</button>
                        </form>
                    <?php elseif (!empty($gate['needsQuiz'])): ?>
                        <p class="cp-lock-note"><i class="fa fa-lock" aria-hidden="true"></i> Passez d’abord le quiz de niveau pour débloquer les formations qui vous correspondent.</p>
                        <a href="<?= e(route('quiz')) ?>" class="cp-btn cp-btn--primary cp-btn--block">Passer le quiz</a>
                    <?php elseif ($locked): ?>
                        <p class="cp-lock-note">
                            <i class="fa fa-lock" aria-hidden="true"></i>
                            Cette formation est de niveau <strong><?= e($course->getLevel()) ?></strong>.
                            Votre niveau actuel (<strong><?= e((string) $gate['userLevel']) ?></strong>) ne vous y donne pas encore accès.
                        </p>
                        <a href="<?= e(route('courses')) ?>" class="cp-btn cp-btn--primary cp-btn--block">Voir les formations de mon niveau</a>
                        <a href="<?= e(route('quiz', ['retake' => 1])) ?>" class="cp-btn cp-btn--outline cp-btn--block cp-mt">Repasser le quiz</a>
                    <?php else: ?>
                        <form method="post" action="<?= e(route('course', ['id' => $course->getId()])) ?>">
                            <?= csrf_input() ?>
                            <input type="hidden" name="course_id" value="<?= (int) $course->getId() ?>">
                            <input type="hidden" name="action" value="enroll">
                            <?php if (($enrollmentStatus ?? null) === 'refused'): ?>
                                <p class="cp-lock-note"><i class="bi bi-x-circle" aria-hidden="true"></i> Votre dernière demande d’inscription a été refusée par l’administrateur. Vous pouvez refaire une demande.</p>
                            <?php else: ?>
                                <p class="cp-muted cp-small">Votre inscription sera validée par un administrateur.</p>
                            <?php endif; ?>
                            <label class="cp-small" for="promo-code">Code promo (facultatif)</label>
                            <input id="promo-code" name="promo_code" type="text" maxlength="30" pattern="[A-Za-z0-9_-]{3,30}" autocomplete="off" class="cp-input" placeholder="Ex. CAREER20">
                            <button type="submit" class="cp-btn cp-btn--primary cp-btn--block"><?= ($enrollmentStatus ?? null) === 'refused' ? 'Refaire une demande d’inscription' : 'S’inscrire à cette formation' ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </aside>
        </div>

        <?php if (!empty($related)): ?>
            <section class="cp-detail-related">
                <h2>Autres formations en <?= e($course->getCategory()) ?></h2>
                <div class="cp-grid-courses">
                    <?php foreach ($related as $other): ?>
                        <article class="cp-course-card">
                            <div class="cp-course-media">
                                <img src="<?= e($other->getImageUrl()) ?>" alt="Illustration de la formation <?= e($other->getTitle()) ?>">
                                <span class="cp-course-label"><?= e($other->getCategory()) ?></span>
                            </div>
                            <div class="cp-course-body">
                                <h3><a href="<?= e(route('course', ['id' => $other->getId()])) ?>"><?= e($other->getTitle()) ?></a></h3>
                                <p class="cp-course-skills"><?= e($other->getSkills()) ?></p>
                            </div>
                            <div class="cp-course-action">
                                <a href="<?= e(route('course', ['id' => $other->getId()])) ?>" class="cp-btn cp-btn--outline cp-btn--sm cp-btn--block">Voir les détails</a>
                            </div>
                            <div class="cp-course-meta">
                                <small><i class="fa fa-clock" aria-hidden="true"></i><?= e($other->getDuration()) ?></small>
                                <small><i class="fa fa-signal" aria-hidden="true"></i><?= e($other->getLevel()) ?></small>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>
