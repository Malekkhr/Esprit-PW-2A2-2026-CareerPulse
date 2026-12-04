<main class="cp-section cp-reset-page">
    <div class="cp-container cp-auth">
        <section class="cp-panel cp-reset-panel" aria-labelledby="reset-title">
            <div class="cp-reset-header">
                <span class="cp-reset-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7.5 10V7.5a4.5 4.5 0 0 1 9 0V10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <rect x="5" y="10" width="14" height="11" rx="2.5" stroke="currentColor" stroke-width="1.8"/>
                        <circle cx="12" cy="15.5" r="1.2" fill="currentColor"/>
                    </svg>
                </span>
                <div>
                    <p class="cp-eyebrow">ESPACE ÉTUDIANT</p>
                    <h1 id="reset-title">Mot de passe oublié ?</h1>
                </div>
            </div>
            <p class="cp-reset-intro">Récupérez l’accès à votre compte en quelques étapes simples.</p>

            <ol class="cp-reset-steps cp-reset-steps--<?= e($step) ?>" aria-label="Étapes de réinitialisation">
                <li class="cp-reset-step <?= $step === 'email' ? 'is-active' : 'is-done' ?>" <?= $step === 'email' ? 'aria-current="step"' : '' ?>>
                    <span class="cp-reset-step-index"><?= $step === 'email' ? '1' : '✓' ?></span><span class="cp-reset-step-label">E-mail</span>
                </li>
                <li class="cp-reset-step <?= $step === 'code' ? 'is-active' : ($step === 'reset' ? 'is-done' : '') ?>" <?= $step === 'code' ? 'aria-current="step"' : '' ?>>
                    <span class="cp-reset-step-index"><?= $step === 'reset' ? '✓' : '2' ?></span><span class="cp-reset-step-label">Code</span>
                </li>
                <li class="cp-reset-step <?= $step === 'reset' ? 'is-active' : '' ?>" <?= $step === 'reset' ? 'aria-current="step"' : '' ?>>
                    <span class="cp-reset-step-index">3</span><span class="cp-reset-step-label">Nouveau mot de passe</span>
                </li>
            </ol>

            <?php if (!empty($info)): ?>
                <div class="cp-alert cp-alert--success cp-mt" role="status">
                    <?= e($info) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="cp-alert cp-alert--error cp-form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <div><?= e($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($step === 'email'): ?>
                <p class="cp-reset-copy">Saisissez l’adresse e-mail associée à votre compte. Nous vous enverrons un code de vérification à 4 chiffres.</p>
                <form method="post" action="<?= e(route('forgot-password')) ?>" id="forgot-email-form" data-cp-validate novalidate>
                    <?= csrf_input() ?>
                    <input type="hidden" name="reset_action" value="send_code">
                    <div class="cp-field">
                        <label for="email">Adresse e-mail</label>
                        <input class="cp-input" id="email" name="email" type="email" value="<?= e($email ?? '') ?>" autocomplete="email" maxlength="150" data-v="required email" required>
                    </div>
                    <button class="cp-btn cp-btn--primary cp-btn--block" type="submit">Envoyer le code à 4 chiffres</button>
                </form>

            <?php elseif ($step === 'code'): ?>
                <p class="cp-reset-copy">Saisissez le code à 4 chiffres envoyé à <strong><?= e($email) ?></strong>.</p>
                <form method="post" action="<?= e(route('forgot-password')) ?>" id="forgot-code-form" novalidate>
                    <?= csrf_input() ?>
                    <input type="hidden" name="reset_action" value="verify_code">
                    <div class="cp-field">
                        <label for="otp-digit-1">Code de vérification (4 chiffres)</label>
                        <div class="cp-otp-group" id="otp-group">
                            <input class="cp-input cp-otp-input" id="otp-digit-1" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" autocomplete="one-time-code" aria-label="Chiffre 1" required>
                            <input class="cp-input cp-otp-input" id="otp-digit-2" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="Chiffre 2" required>
                            <input class="cp-input cp-otp-input" id="otp-digit-3" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="Chiffre 3" required>
                            <input class="cp-input cp-otp-input" id="otp-digit-4" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="Chiffre 4" required>
                        </div>
                    </div>
                    <button class="cp-btn cp-btn--primary cp-btn--block" type="submit">Valider le code</button>
                </form>

                <form method="post" action="<?= e(route('forgot-password')) ?>" class="cp-mt">
                    <?= csrf_input() ?>
                    <input type="hidden" name="reset_action" value="send_code">
                    <input type="hidden" name="email" value="<?= e($email) ?>">
                    <button class="cp-btn cp-btn--outline cp-btn--block" type="submit">Renvoyer un nouveau code</button>
                </form>
                <p class="cp-muted cp-small cp-auth-foot"><a href="<?= e(route('forgot-password', ['restart' => '1'])) ?>">Changer d’adresse e-mail</a></p>

            <?php elseif ($step === 'reset'): ?>
                <p class="cp-reset-copy">Code validé ! Choisissez maintenant un nouveau mot de passe pour votre compte.</p>
                <form method="post" action="<?= e(route('forgot-password')) ?>" id="forgot-reset-form" data-cp-validate novalidate>
                    <?= csrf_input() ?>
                    <input type="hidden" name="reset_action" value="reset_password">
                    <div class="cp-field">
                        <label for="confirmed_email">Adresse e-mail</label>
                        <input class="cp-input" id="confirmed_email" name="email" type="email" value="<?= e($email) ?>" readonly>
                    </div>
                    <div class="cp-field">
                        <label for="password">Nouveau mot de passe</label>
                        <input class="cp-input" id="password" name="password" type="password" autocomplete="new-password" maxlength="72" data-label="Le nouveau mot de passe" data-v="required password" required>
                        <span class="cp-help">8 caractères minimum, avec au moins une lettre et un chiffre.</span>
                    </div>
                    <div class="cp-field">
                        <label for="password_confirm">Confirmer le nouveau mot de passe</label>
                        <input class="cp-input" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" maxlength="72" data-label="La confirmation" data-v="required match" data-match="#password" required>
                    </div>
                    <button class="cp-btn cp-btn--primary cp-btn--block" type="submit">Enregistrer le nouveau mot de passe</button>
                </form>
            <?php endif; ?>

            <p class="cp-muted cp-small cp-auth-foot"><a href="<?= e(route('login')) ?>">← Retour à la connexion</a></p>
        </section>
    </div>
</main>
