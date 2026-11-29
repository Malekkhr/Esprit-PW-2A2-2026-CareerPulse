<main class="cp-section">
    <div class="cp-container cp-auth">
        <div class="cp-panel">
            <p class="cp-eyebrow">ESPACE ÉTUDIANT</p>
            <h1>Réinitialiser le mot de passe</h1>
            <p class="cp-muted">Entrez le code reçu sur <strong><?= e($email) ?></strong>, puis choisissez un nouveau mot de passe.</p>
            <?php if (!empty($errors)): ?>
                <div class="cp-alert cp-alert--error cp-form-errors" role="alert">
                    <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="post" action="<?= e(route('reset-password')) ?>" data-cp-validate novalidate>
                <?= csrf_input() ?>
                <div class="cp-field">
                    <label for="code">Code à 4 chiffres</label>
                    <input class="cp-input" id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="one-time-code" required>
                </div>
                <div class="cp-field">
                    <label for="password">Nouveau mot de passe</label>
                    <input class="cp-input" id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>
                <div class="cp-field">
                    <label for="password_confirm">Confirmer le mot de passe</label>
                    <input class="cp-input" id="password_confirm" name="password_confirm" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>
                <button class="cp-btn cp-btn--primary cp-btn--block" type="submit">Enregistrer le nouveau mot de passe</button>
            </form>
            <p class="cp-muted cp-small cp-auth-foot"><a href="<?= e(route('forgot-password', ['new' => 1])) ?>">Demander un nouveau code</a> · <a href="<?= e(route('login')) ?>">Connexion</a></p>
        </div>
    </div>
</main>
