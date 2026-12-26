<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

/**
 * Contrôleur de base : affichage des vues dans leur layout (front ou admin)
 * et vérification CSRF des formulaires.
 */
abstract class Controller
{
    /**
     * Rend une vue de contenu (Views/{area}/pages/{view}.php) dans le layout commun.
     * Les vues n'affichent que du HTML à partir des variables transmises ici.
     *
     * @param string      $area         'front' (frontoffice) ou 'admin' (backoffice)
     * @param string      $view         nom de la vue (sans .php)
     * @param string      $title        titre de l'onglet
     * @param string      $currentPage  clé de la page courante (lien actif)
     * @param array       $data         variables extraites dans la vue
     * @param string|null $scriptsView  vue de scripts spécifiques (sans .php), optionnelle
     */
    protected function render(string $area, string $view, string $title, string $currentPage, array $data = [], ?string $scriptsView = null): void
    {
        $data['notificationUnread'] = 0;
        if ($area === 'front' && !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user') {
            $data['notificationUnread'] = RewardNotifications::unreadCount(
                \CareerPulse\Database::getConnexion(),
                (int) $_SESSION['user_id']
            );
        }
        if ($area === 'front' && !empty($_SESSION['user_id'])) {
            try {
                $stmt = \CareerPulse\Database::getConnexion()->prepare('SELECT badge_key FROM user_badges WHERE user_id = :user_id');
                $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
                $earnedKeys = array_fill_keys(array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN)), true);
                $custom = \CareerPulse\Database::getConnexion()->query('SELECT badge_key AS `key`, name, description, icon, rarity FROM reward_custom_badges')->fetchAll();
                $data['navEarnedBadges'] = array_values(array_filter(
                    \CareerPulse\RewardsCatalog::mergeBadges($custom),
                    static fn(array $badge): bool => isset($earnedKeys[$badge['key']])
                ));
            } catch (\PDOException $e) {
                $data['navEarnedBadges'] = [];
            }
        } else {
            $data['navEarnedBadges'] = [];
        }

        if ($area === 'front' && isset($data['rewardLoadout'])) {
            $data['rewardLoadout']['frame_style'] = 'frame-none';
            foreach (\CareerPulse\Controllers\RewardShopCatalog::all(\CareerPulse\Database::getConnexion(), true) as $item) {
                if ($item['type'] === 'frame' && $item['key'] === $data['rewardLoadout']['frame_key']) {
                    $data['rewardLoadout']['frame_style'] = $item['frame_style'];
                    break;
                }
            }
        }
        extract($data, EXTR_SKIP);

        ob_start();
        require __DIR__ . '/../Views/' . $area . '/pages/' . $view . '.php';
        $content = (string) ob_get_clean();

        $extraScripts = '';
        if ($scriptsView !== null) {
            ob_start();
            require __DIR__ . '/../Views/' . $area . '/pages/' . $scriptsView . '.php';
            $extraScripts = (string) ob_get_clean();
        }

        require __DIR__ . '/../Views/' . $area . '/layout.php';
    }

    /** Vrai si la requête est un POST portant un jeton CSRF valide. */
    protected function postIsValid(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return false;
        }

        if (!verify_csrf()) {
            flash('error', 'Jeton de sécurité invalide ou expiré. Veuillez réessayer.');
            return false;
        }

        return true;
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->render('front', 'not-found', 'Page introuvable', '');
    }
}
