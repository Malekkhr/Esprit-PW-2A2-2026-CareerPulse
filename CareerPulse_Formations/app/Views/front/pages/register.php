<main class="cp-section">
    <div class="cp-container cp-auth cp-auth--wide">
        <div class="cp-panel">
            <p class="cp-eyebrow">INSCRIPTION</p><h1>Créer un compte CareerPulse</h1>
            <aside class="cp-register-quiz-note" aria-labelledby="register-quiz-title">
                <strong id="register-quiz-title">Après l’inscription : votre quiz de niveau</strong>
                <p>Vous serez automatiquement dirigé vers un court quiz de 10 questions. Il permet d’estimer votre niveau (débutant, intermédiaire ou avancé) et de vous proposer les formations adaptées.</p>
            </aside>
            <?php if (!empty($errors)): ?>
                <div class="cp-alert cp-alert--error cp-form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <div><?= e($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <!-- novalidate : confort de saisie en JavaScript (app.js) ; la validation de référence est faite côté serveur (AuthController::register) -->
            <form method="post" action="<?= e(route('register')) ?>" id="register-form" data-availability-url="<?= e(route('register/check-availability')) ?>" novalidate>
                <?= csrf_input() ?>
                <div class="cp-field"><label for="username">Nom d’utilisateur</label><input class="cp-input" id="username" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="username"><span class="cp-help">3 à 50 caractères : lettres, chiffres, _ ou -. La disponibilité est vérifiée à la sortie du champ.</span><span class="cp-error" data-error-for="username" aria-live="polite"></span><span class="cp-availability" id="username-availability" aria-live="polite"></span></div>
                <div class="cp-field"><label for="email">Adresse e-mail</label><input class="cp-input" id="email" name="email" type="email" inputmode="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email"><span class="cp-error" data-error-for="email" aria-live="polite"></span><span class="cp-availability" id="email-availability" aria-live="polite"></span></div>
                <div class="cp-field"><label for="study">Formation actuelle (facultatif)</label><input class="cp-input" id="study" name="study" value="<?= e($old['study'] ?? '') ?>"><span class="cp-error" data-error-for="study" aria-live="polite"></span></div>
                <div class="cp-field">
                    <label for="password">Mot de passe</label>
                    <div class="cp-password-wrap"><input class="cp-input" id="password" name="password" type="password" autocomplete="new-password"><button class="cp-password-toggle" type="button" data-password-toggle="password" aria-label="Afficher le mot de passe">Afficher</button></div>
                    <ul class="cp-rules" id="password-rules">
                        <li data-rule="length">Au moins 8 caractères</li>
                        <li data-rule="letter">Au moins une lettre</li>
                        <li data-rule="digit">Au moins un chiffre</li>
                    </ul>
                    <span class="cp-error" data-error-for="password" aria-live="polite"></span>
                </div>
                <div class="cp-field"><label for="password_confirm">Confirmer le mot de passe</label><div class="cp-password-wrap"><input class="cp-input" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password"><button class="cp-password-toggle" type="button" data-password-toggle="password_confirm" aria-label="Afficher la confirmation du mot de passe">Afficher</button></div><span class="cp-error" data-error-for="password_confirm" aria-live="polite"></span></div>
                <div class="cp-register-consent">
                    <label for="consent">
                        <input id="consent" name="consent" type="checkbox" value="1" <?= ($old['consent'] ?? '') === '1' ? 'checked' : '' ?> aria-describedby="consent-error">
                        <span>J’accepte explicitement le traitement des données nécessaires à la création et à la gestion de mon compte CareerPulse.</span>
                    </label>
                    <span class="cp-error" id="consent-error" data-error-for="consent" aria-live="polite"></span>
                    <details class="cp-consent-details"><summary>Pourquoi CareerPulse utilise ces données ?</summary><p>Votre nom d’utilisateur, votre e-mail et, si vous le renseignez, votre formation actuelle servent à créer et gérer votre compte. Le niveau obtenu au quiz et vos interactions (formations ou offres favorites, candidatures si cette fonction est utilisée) servent à fournir les fonctions correspondantes et à personnaliser votre parcours. Les administrateurs habilités peuvent accéder aux informations nécessaires à la gestion du service. Si vous candidatez à une offre, les informations requises sont transmises à l’employeur concerné.</p><p>Ces données sont conservées pendant l’utilisation du compte, puis supprimées ou anonymisées selon la politique de conservation du projet. Vous pouvez demander l’accès, la rectification ou la suppression de vos données, ou retirer votre consentement, auprès de l’équipe CareerPulse par le canal de contact communiqué par votre établissement.</p></details>
                </div>
                <button class="cp-btn cp-btn--primary cp-btn--block" type="submit">S’inscrire</button>
            </form>
            <p class="cp-muted cp-small cp-auth-foot">Déjà inscrit ? <a href="<?= e(route('login')) ?>">Se connecter</a></p>
        </div>
    </div>
</main>
