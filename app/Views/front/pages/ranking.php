<?php
$ranking = $studentRanking ?? ['top' => [], 'current' => null, 'total' => 0];
$myRank = $ranking['current'];
?>
<section class="cp-ranking" aria-labelledby="cp-ranking-title">
    <header class="cp-ranking-hero">
        <div>
            <p class="cp-ranking-kicker">CAREERPULSE · CLASSEMENT</p>
            <h3 id="cp-ranking-title">Le classement des étudiants</h3>
            <p>Découvre les meilleurs scores et retrouve ta position dans le parcours.</p>
        </div>
        <?php if ($myRank !== null): ?>
            <div class="cp-ranking-personal">
                <span>Ta position</span>
                <strong>#<?= (int) $myRank['rank'] ?></strong>
                <small><?= number_format((int) $myRank['points'], 0, ',', ' ') ?> points</small>
            </div>
        <?php endif; ?>
    </header>
    <div class="cp-ranking-heading">
        <h4>Top 20</h4>
        <span><?= (int) $ranking['total'] ?> étudiant(s) classé(s)</span>
    </div>
    <?php if (!$ranking['top']): ?>
        <p class="cp-ranking-empty">Aucun étudiant à afficher pour le moment.</p>
    <?php else: ?>
        <div class="cp-ranking-table-wrap">
            <table class="cp-ranking-table">
                <thead><tr><th scope="col">Rang</th><th scope="col">Étudiant</th><th scope="col">Points</th></tr></thead>
                <tbody>
                <?php foreach ($ranking['top'] as $entry): ?>
                    <?php $isMe = $entry['id'] === $user->getId(); ?>
                    <tr class="<?= $isMe ? 'is-me' : '' ?>">
                        <td><span class="cp-ranking-rank <?= $entry['rank'] <= 3 ? 'cp-ranking-rank--' . (int) $entry['rank'] : '' ?>">#<?= (int) $entry['rank'] ?></span></td>
                        <td><strong><?= e($entry['username']) ?></strong> <?php if ($isMe): ?><span class="cp-ranking-you">Toi</span><?php endif; ?></td>
                        <td><strong><?= number_format((int) $entry['points'], 0, ',', ' ') ?></strong> pts</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="cp-ranking-note">Les points de progression et les ajustements de l’administration déterminent le classement. Les achats en boutique ne réduisent pas le score. Les ex æquo partagent le même rang.</p>
</section>
