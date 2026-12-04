<main class="cp-section">
    <div class="cp-container cp-quiz">
        <div class="cp-page-heading">
            <p class="cp-eyebrow">QUIZ DE NIVEAU</p>
            <h1><?= !empty($isRetake) ? 'Repasser le quiz de niveau' : 'Bienvenue ! Évaluons votre niveau' ?></h1>
            <p class="cp-muted">
                Répondez aux <?= count($questions) ?> questions ci-dessous. Votre résultat détermine votre niveau
                (Débutant, Intermédiaire ou Avancé) et débloque les formations qui vous correspondent.
                Il n’y a qu’une seule bonne réponse par question.
            </p>
        </div>

        <form class="cp-panel cp-quiz-form" id="quiz-form" method="post" action="<?= e(route('quiz', !empty($isRetake) ? ['retake' => 1] : [])) ?>" novalidate>
            <?= csrf_input() ?>

            <?php if (!empty($errors)): ?>
                <div class="cp-alert cp-alert--error cp-form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <div><?= e($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="cp-quiz-progress" aria-live="polite">
                <progress id="quiz-bar" max="<?= count($questions) ?>" value="<?= count($answers) ?>"></progress>
                <span id="quiz-progress"><?= count($answers) ?> / <?= count($questions) ?> question(s) répondue(s)</span>
            </div>

            <?php foreach ($questions as $i => $q): ?>
                <fieldset class="cp-quiz-question<?= !empty($errors) && !isset($answers[$i]) ? ' is-missing' : '' ?>">
                    <legend><span class="cp-quiz-num"><?= $i + 1 ?></span> <?= e($q['question']) ?></legend>
                    <div class="cp-quiz-options">
                        <?php foreach ($q['options'] as $j => $option): ?>
                            <label class="cp-quiz-option">
                                <input type="radio" name="answers[<?= (int) $i ?>]" value="<?= (int) $j ?>" <?= (isset($answers[$i]) && $answers[$i] === $j) ? 'checked' : '' ?>>
                                <span><?= e($option) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <div class="cp-btn-row cp-mt">
                <button type="submit" class="cp-btn cp-btn--primary cp-btn--lg">Valider mes réponses</button>
                <?php if (!empty($isRetake)): ?>
                    <a href="<?= e(route('quiz/result')) ?>" class="cp-btn cp-btn--outline cp-btn--lg">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</main>
