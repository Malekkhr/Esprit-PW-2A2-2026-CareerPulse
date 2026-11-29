<main class="cp-section cp-reset-section">
    <div class="cp-container cp-auth cp-auth--reset">
        <section class="cp-panel cp-reset-card" aria-labelledby="reset-title">
            <div class="cp-reset-heading">
                <img src="app/Views/assets/front/img/cp-lock-mark.svg" alt="" aria-hidden="true">
                <div>
                    <p class="cp-eyebrow">ESPACE ÉTUDIANT · SÉCURITÉ</p>
                    <h1 id="reset-title">Mot de passe oublié ?</h1>
                    <p class="cp-reset-lead">Récupérez l’accès à votre compte en quelques étapes.</p>
                </div>
            </div>

            <?php $resetSteps = [
                ['key' => 'email', 'number' => '01', 'label' => 'Votre e-mail'],
                ['key' => 'code', 'number' => '02', 'label' => 'Code secret'],
                ['key' => 'reset', 'number' => '03', 'label' => 'Nouveau mot de passe'],
            ]; $currentStepIndex = 0; foreach ($resetSteps as $index => $resetStep) { if ($resetStep['key'] === $step) { $currentStepIndex = $index; break; } } ?>
            <ol class="cp-reset-steps" aria-label="Étapes de réinitialisation">
                <?php foreach ($resetSteps as $index => $resetStep): ?>
                    <?php $stepState = $step === $resetStep['key'] ? 'is-active' : ($index < $currentStepIndex ? 'is-done' : ''); ?>
                    <li class="cp-reset-step <?= e($stepState) ?>" <?= $step === $resetStep['key'] ? 'aria-current="step"' : '' ?>>
                        <span class="cp-reset-step-number"><?= $stepState === 'is-done' ? '✓' : e($resetStep['number']) ?></span>
                        <span class="cp-reset-step-copy"><small>ÉTAPE <?= (int) ($index + 1) ?></small><strong><?= e($resetStep['label']) ?></strong></span>
                    </li>
                <?php endforeach; ?>
            </ol>

            <?php if (!empty($info)): ?>
                <div class="cp-reset-notice cp-reset-notice--success" role="status">
                    <span class="cp-reset-notice-icon" aria-hidden="true">✓</span>
                    <span><?= $step === 'code' ? 'Code envoyé. Pense aussi à vérifier les courriers indésirables.' : e($info) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="cp-reset-notice cp-reset-notice--error" role="alert">
                    <span class="cp-reset-notice-icon" aria-hidden="true">!</span>
                    <span><?php foreach ($errors as $errorIndex => $error): ?><?php if ($errorIndex > 0): ?><br><?php endif; ?><?= e($error) ?><?php endforeach; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($step === 'email'): ?>
                <div class="cp-reset-step-content">
                    <h2>Où recevoir votre code ?</h2>
                    <p class="cp-muted">Saisissez l’adresse e-mail associée à votre compte CareerPulse.</p>
                    <form method="post" action="<?= e(route('forgot-password')) ?>" id="forgot-email-form" data-cp-validate novalidate>
                        <?= csrf_input() ?>
                        <input type="hidden" name="reset_action" value="send_code">
                        <div class="cp-field">
                            <label for="email">Adresse e-mail</label>
                            <input class="cp-input" id="email" name="email" type="email" value="<?= e($email ?? '') ?>" autocomplete="email" maxlength="150" placeholder="nom@exemple.com" data-v="required email" required>
                        </div>
                        <button class="cp-btn cp-btn--primary cp-btn--block cp-reset-submit" type="submit">Envoyer le code <span aria-hidden="true">→</span></button>
                    </form>
                </div>

            <?php elseif ($step === 'code'): ?>
                <div class="cp-reset-step-content">
                    <div class="cp-reset-email-chip"><span class="cp-reset-mail-dot" aria-hidden="true"></span><span>Code envoyé à <strong><?= e($email) ?></strong></span></div>
                    <h2>Saisissez votre code de sécurité</h2>
                    <p class="cp-muted">Entrez les 4 chiffres reçus par e-mail. Le code expire dans 10 minutes.</p>
                    <form method="post" action="<?= e(route('forgot-password')) ?>" id="forgot-code-form" class="cp-reset-code-form" novalidate>
                        <?= csrf_input() ?>
                        <input type="hidden" name="reset_action" value="verify_code">
                        <fieldset class="cp-reset-code-fieldset">
                            <legend>Code à 4 chiffres</legend>
                            <div class="cp-otp-group" id="otp-group">
                                <input class="cp-input cp-otp-input" id="otp-digit-1" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" autocomplete="one-time-code" aria-label="Chiffre 1" required>
                                <input class="cp-input cp-otp-input" id="otp-digit-2" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="Chiffre 2" required>
                                <input class="cp-input cp-otp-input" id="otp-digit-3" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="Chiffre 3" required>
                                <input class="cp-input cp-otp-input" id="otp-digit-4" name="code_digits[]" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="Chiffre 4" required>
                            </div>
                        </fieldset>
                        <button class="cp-btn cp-btn--primary cp-btn--block cp-reset-submit" type="submit">Vérifier mon code <span aria-hidden="true">→</span></button>
                    </form>
                    <div class="cp-reset-secondary-actions">
                        <span>Vous ne l’avez pas reçu ?</span>
                        <form method="post" action="<?= e(route('forgot-password')) ?>">
                            <?= csrf_input() ?>
                            <input type="hidden" name="reset_action" value="send_code">
                            <input type="hidden" name="email" value="<?= e($email) ?>">
                            <button type="submit" class="cp-reset-text-button">Renvoyer le code</button>
                        </form>
                    </div>
                    <a class="cp-reset-change-email" href="<?= e(route('forgot-password', ['restart' => '1'])) ?>">Utiliser une autre adresse e-mail</a>
                </div>

            <?php elseif ($step === 'reset' && !empty($resetVerified)): ?>
                <div class="cp-reset-step-content">
                    <div class="cp-reset-email-chip cp-reset-email-chip--verified"><span class="cp-reset-mail-dot" aria-hidden="true">✓</span><span>Adresse vérifiée : <strong><?= e($email) ?></strong></span></div>
                    <h2>Choisissez un nouveau mot de passe</h2>
                    <p class="cp-muted">Votre code a été validé. Il ne reste qu’à sécuriser votre compte.</p>
                    <form method="post" action="<?= e(route('forgot-password')) ?>" id="forgot-reset-form" data-cp-validate novalidate>
                        <?= csrf_input() ?>
                        <input type="hidden" name="reset_action" value="reset_password">
                        <div class="cp-field">
                            <label for="password">Nouveau mot de passe</label>
                            <input class="cp-input" id="password" name="password" type="password" autocomplete="new-password" maxlength="72" placeholder="8 caractères minimum" data-label="Le nouveau mot de passe" data-v="required password" required>
                            <span class="cp-help">Au moins 8 caractères, dont une lettre et un chiffre.</span>
                        </div>
                        <div class="cp-field">
                            <label for="password_confirm">Confirmez le nouveau mot de passe</label>
                            <input class="cp-input" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" maxlength="72" placeholder="Répétez votre mot de passe" data-label="La confirmation" data-v="required match" data-match="#password" required>
                        </div>
                        <button class="cp-btn cp-btn--primary cp-btn--block cp-reset-submit" type="submit">Enregistrer le mot de passe <span aria-hidden="true">✓</span></button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="cp-reset-footer"><a href="<?= e(route('login')) ?>">← Retour à la connexion</a><span>Réinitialisation sécurisée CareerPulse</span></div>
        </section>
    </div>
</main>
