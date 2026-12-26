<main class="cp-section">
    <div class="cp-container cp-notifications-page">
        <header class="cp-notifications-header">
            <div>
                <p class="cp-eyebrow">CAREERPULSE · GAMIFICATION</p>
                <h1>Mes notifications</h1>
                <p>Retrouve tes nouveaux badges et les changements de ton classement.</p>
            </div>
            <?php if ($notificationUnread > 0): ?>
                <form method="post" action="<?= e(route('notifications/read-all')) ?>">
                    <?= csrf_input() ?>
                    <button class="cp-btn cp-btn--primary" type="submit">Tout marquer comme lu</button>
                </form>
            <?php endif; ?>
        </header>
        <?php if (!$notifications): ?>
            <div class="cp-panel cp-notifications-empty">
                <h2>Aucune notification</h2>
                <p>Les nouveaux badges et dépassements apparaîtront ici.</p>
                <a class="cp-btn cp-btn--outline" href="<?= e(route('dashboard', ['tab' => 'ranking'])) ?>">Voir le classement</a>
            </div>
        <?php else: ?>
            <ul class="cp-notifications-list">
                <?php foreach ($notifications as $notice): ?>
                    <li class="<?= $notice['read_at'] === null ? 'is-unread' : '' ?>">
                        <span class="cp-notification-icon" aria-hidden="true"><?= $notice['kind'] === 'badge' ? '🏅' : '🏆' ?></span>
                        <div>
                            <strong><?= e($notice['message']) ?></strong>
                            <small><?= e(date('d/m/Y à H:i', strtotime($notice['created_at']))) ?> · <?= $notice['read_at'] === null ? 'Non lue' : 'Lue' ?></small>
                        </div>
                        <a href="<?= e(route('dashboard', ['tab' => $notice['kind'] === 'badge' ? 'trophies' : 'ranking'])) ?>">
                            <?= $notice['kind'] === 'badge' ? 'Voir les trophées' : 'Voir le classement' ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</main>
