<?php
$letters = ['A', 'B', 'C', 'D', 'E', 'F'];
$activeCount = count(array_filter($questions, static fn (array $q): bool => $q['active']));
// Valeurs du formulaire : saisie précédente (après une erreur) sinon question en cours de modification.
$f = [
    'question' => old_input('question', $editing['question'] ?? ''),
    'correct' => old_input('correct', isset($editing) ? (string) $editing['correct'] : '0'),
    'is_active' => old_input('is_active', !isset($editing) || $editing['active'] ? '1' : '0'),
];
$fOptions = [];
for ($i = 0; $i < $optionCount; $i++) {
    $fOptions[$i] = old_input('option' . $i, $editing['options'][$i] ?? '');
}
$tabLink = static fn (string $t): string => route('admin/quiz', ['tab' => $t]);
?>
<div class="adm-head">
    <div>
        <p class="adm-eyebrow">QUIZ DE PLACEMENT</p>
        <h1 class="adm-title">Gestion du quiz</h1>
        <p class="adm-sub">Gérez les questions du quiz de niveau et consultez les notes obtenues par les étudiants.</p>
    </div>
</div>

<?php if ($tableMissing): ?>
    <div class="adm-alert">Les tables du quiz sont introuvables. Importez <code>database/migration_quiz.sql</code> dans phpMyAdmin (base <code>formation</code>), puis rechargez cette page.</div>
<?php else: ?>

<nav class="adm-toolbar" aria-label="Sections du quiz" style="margin-bottom:16px">
    <a class="adm-btn <?= $tab === 'questions' ? 'adm-btn--primary' : '' ?>" href="<?= e($tabLink('questions')) ?>">Questions (<?= count($questions) ?>)</a>
    <a class="adm-btn <?= $tab === 'results' ? 'adm-btn--primary' : '' ?>" href="<?= e($tabLink('results')) ?>">Notes des étudiants</a>
</nav>

<?php if ($tab === 'questions'): ?>

    <?php if (empty($questions)): ?>
        <div class="adm-alert">Aucune question en base : les étudiants voient actuellement les questions par défaut de <code>config/quiz.php</code>.
            <form method="post" action="<?= e(route('admin/quiz')) ?>" style="display:inline">
                <?= csrf_input() ?><input type="hidden" name="action" value="seed">
                <button class="adm-btn adm-btn--sm" type="submit">Importer les questions par défaut pour les modifier</button>
            </form>
        </div>
    <?php endif; ?>

    <section class="adm-card" style="margin-bottom:20px">
        <h2 class="adm-strong" style="margin:0 0 12px"><?= $editing ? 'Modifier la question' : 'Nouvelle question' ?></h2>
        <form method="post" action="<?= e(route('admin/quiz')) ?>" class="adm-form" novalidate>
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
            <?php if ($editing): ?><input type="hidden" name="question_id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

            <div class="adm-field adm-full">
                <label for="quiz-question">Question *</label>
                <textarea class="adm-textarea" id="quiz-question" name="question" rows="2" maxlength="500" required><?= e($f['question']) ?></textarea>
            </div>

            <?php for ($i = 0; $i < $optionCount; $i++): ?>
                <div class="adm-field">
                    <label for="quiz-option-<?= $i ?>">Proposition <?= e($letters[$i]) ?> *</label>
                    <input class="adm-input" id="quiz-option-<?= $i ?>" name="options[<?= $i ?>]" value="<?= e($fOptions[$i]) ?>" maxlength="150" required>
                    <label style="display:flex;gap:6px;align-items:center;margin-top:6px;font-weight:400">
                        <input type="radio" name="correct" value="<?= $i ?>" <?= $f['correct'] === (string) $i ? 'checked' : '' ?> required> Bonne réponse
                    </label>
                </div>
            <?php endfor; ?>

            <div class="adm-field adm-full">
                <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                    <input type="checkbox" name="is_active" value="1" <?= $f['is_active'] === '1' ? 'checked' : '' ?>> Question active (affichée dans le quiz)
                </label>
            </div>

            <div class="adm-actions adm-full">
                <button class="adm-btn adm-btn--primary" type="submit"><?= $editing ? 'Enregistrer' : 'Ajouter la question' ?></button>
                <?php if ($editing): ?><a class="adm-btn" href="<?= e(route('admin/quiz')) ?>">Annuler</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="adm-card">
        <h2 class="adm-strong" style="margin:0 0 4px">Questions du quiz</h2>
        <p class="adm-sub" style="margin:0 0 12px"><?= $activeCount ?> active(s) sur <?= count($questions) ?>. Barème : moins de 50 % = Débutant, moins de 80 % = Intermédiaire, sinon Avancé.</p>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>#</th><th>Question</th><th>Propositions</th><th>État</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (empty($questions)): ?>
                    <tr><td colspan="5" class="adm-empty">Aucune question enregistrée.</td></tr>
                <?php endif; ?>
                <?php foreach ($questions as $n => $q): ?>
                    <tr>
                        <td><?= $n + 1 ?></td>
                        <td class="adm-strong"><?= e($q['question']) ?></td>
                        <td>
                            <?php foreach ($q['options'] as $i => $opt): ?>
                                <small style="display:block<?= $i === $q['correct'] ? ';font-weight:700' : '' ?>"><?= e($letters[$i] ?? '') ?>. <?= e($opt) ?><?= $i === $q['correct'] ? ' ✓' : '' ?></small>
                            <?php endforeach; ?>
                        </td>
                        <td><span class="adm-badge <?= $q['active'] ? 'adm-badge--ok' : 'adm-badge--off' ?>"><?= $q['active'] ? 'Active' : 'Masquée' ?></span></td>
                        <td>
                            <div class="adm-actions">
                                <a class="adm-btn adm-btn--sm" href="<?= e(route('admin/quiz', ['edit' => $q['id']])) ?>">Modifier</a>
                                <form method="post" action="<?= e(route('admin/quiz')) ?>" style="margin:0">
                                    <?= csrf_input() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                                    <button class="adm-btn adm-btn--sm" type="submit"><?= $q['active'] ? 'Masquer' : 'Activer' ?></button>
                                </form>
                                <form method="post" action="<?= e(route('admin/quiz')) ?>" class="js-confirm-delete" data-label="cette question" style="margin:0">
                                    <?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                                    <button class="adm-btn adm-btn--sm adm-btn--danger" type="submit">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php else: ?>

    <section class="adm-card" style="margin-bottom:20px">
        <dl class="adm-dl">
            <dt>Passages du quiz</dt><dd><?= (int) $stats['attempts'] ?></dd>
            <dt>Étudiants ayant passé le quiz</dt><dd><?= (int) $stats['students'] ?></dd>
            <dt>Moyenne des notes</dt><dd><?= e((string) $stats['average']) ?> %</dd>
            <dt>Niveaux actuels</dt>
            <dd><?php foreach ($stats['levels'] as $lvl => $n): ?><span class="adm-badge adm-badge--user"><?= e($lvl) ?> : <?= (int) $n ?></span> <?php endforeach; ?></dd>
        </dl>
    </section>

    <section class="adm-card">
        <form class="adm-toolbar" method="get" action="index.php">
            <input type="hidden" name="action" value="admin/quiz">
            <input type="hidden" name="tab" value="results">
            <input class="adm-input" type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher (nom, e-mail)…" aria-label="Rechercher un étudiant">
            <select class="adm-select" name="level" aria-label="Filtrer par niveau">
                <option value="">Tous les niveaux</option>
                <?php foreach (['Débutant', 'Intermédiaire', 'Avancé'] as $lvl): ?>
                    <option value="<?= e($lvl) ?>" <?= $levelFilter === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="adm-btn" type="submit">Filtrer</button>
        </form>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Étudiant</th><th>Note</th><th>%</th><th>Niveau obtenu</th><th>Date</th></tr></thead>
                <tbody>
                <?php if (empty($attempts)): ?>
                    <tr><td colspan="5" class="adm-empty">Aucun passage du quiz pour ces critères.</td></tr>
                <?php endif; ?>
                <?php foreach ($attempts as $a): ?>
                    <tr>
                        <td><a class="adm-strong" href="<?= e(route('admin/users/show', ['id' => (int) $a['user_id']])) ?>"><?= e($a['username']) ?></a><small><?= e($a['email']) ?></small></td>
                        <td class="adm-strong"><?= (int) $a['score'] ?> / <?= (int) $a['total'] ?></td>
                        <td><?= (int) $a['total'] > 0 ? round($a['score'] / $a['total'] * 100) : 0 ?> %</td>
                        <td><span class="adm-badge <?= $a['level'] === 'Débutant' ? 'adm-badge--off' : ($a['level'] === 'Avancé' ? 'adm-badge--admin' : 'adm-badge--ok') ?>"><?= e($a['level']) ?></span></td>
                        <td><?= e($a['taken_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php endif; ?>
<?php endif; ?>
