<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\Models\OfferMatchModel;

/** Consultation des offres, favoris étudiants et filtres du catalogue. */
final class OfferController extends DatabaseController
{
    use OfferQueries;
    use UserQueries;
    use ApplicationQueries;

    private const WORK_MODES = ['Sur site', 'Hybride', 'Télétravail'];

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->saveFavorite();
        }
        $this->renderOffersPage(false);
    }

    /** Liste personnelle des offres favorites. */
    public function favorites(): void
    {
        AuthController::requireAuth();
        if (AuthController::hasRole('admin')) {
            flash('error', 'Les favoris d’offres sont réservés aux comptes étudiants.');
            redirect_to('offers');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->saveFavorite();
        }
        $this->renderOffersPage(true);
    }

    /** Enregistre ou retire une offre favorite après contrôle de session et CSRF. */
    private function saveFavorite(): void
    {
        $returnAction = (string) ($_POST['return_action'] ?? 'offers');
        if (!in_array($returnAction, ['offers', 'offers/favorites'], true)) {
            $returnAction = 'offers';
        }
        $returnId = $returnAction === 'offers' ? max(0, (int) ($_POST['return_id'] ?? 0)) : 0;
        if (!$this->postIsValid()) {
            redirect_to($returnAction, $returnId > 0 ? ['id' => $returnId] : []);
        }
        if (!AuthController::isAuthenticated()) {
            flash('error', 'Connectez-vous pour enregistrer vos offres favorites.');
            redirect_to('login');
        }
        AuthController::requireAuth();
        if (AuthController::hasRole('admin')) {
            flash('error', 'Les favoris d’offres sont réservés aux comptes étudiants.');
            redirect_to('offers');
        }

        $offerId = (int) ($_POST['offer_id'] ?? 0);
        $favoriteAction = (string) ($_POST['favorite_action'] ?? '');
        if ($offerId <= 0 || !in_array($favoriteAction, ['add', 'remove'], true) || $this->findOffer($offerId, true) === null) {
            flash('error', 'Cette offre n’est plus disponible pour les favoris.');
            redirect_to($returnAction);
        }

        $userId = (int) $_SESSION['user_id'];
        if ($favoriteAction === 'add') {
            $stmt = $this->db->prepare('INSERT IGNORE INTO offer_favorites (user_id, offer_id) VALUES (:user_id, :offer_id)');
            $stmt->execute(['user_id' => $userId, 'offer_id' => $offerId]);
            flash('success', $stmt->rowCount() > 0 ? 'L’offre a été ajoutée à vos favoris.' : 'Cette offre est déjà dans vos favoris.');
        } else {
            $stmt = $this->db->prepare('DELETE FROM offer_favorites WHERE user_id = :user_id AND offer_id = :offer_id');
            $stmt->execute(['user_id' => $userId, 'offer_id' => $offerId]);
            flash('success', 'L’offre a été retirée de vos favoris.');
        }
        redirect_to($returnAction, $returnId > 0 ? ['id' => $returnId] : []);
    }

    private function renderOffersPage(bool $favoritesOnly): void
    {
        $this->closeExpiredOffers();
        $offerId = (int) ($_GET['id'] ?? 0);
        $types = $this->fetchOfferTypes(true);
        $isAuthenticated = AuthController::isAuthenticated();
        $isStudent = $isAuthenticated && !AuthController::hasRole('admin');
        $userId = $isStudent ? (int) $_SESSION['user_id'] : 0;
        $student = $isStudent ? $this->findUserById($userId) : null;
        $matchProfileReady = $student !== null && OfferMatchModel::hasProfileData($student);
        $favoriteIds = $this->fetchFavoriteOfferIds($userId);
        $applicationsByOffer = $this->fetchApplicationsByOffer($userId);

        if ($offerId > 0) {
            $offer = $this->findOffer($offerId, true);
            if ($offer === null || ($favoritesOnly && !in_array($offerId, $favoriteIds, true))) {
                $this->notFound();
                return;
            }
            $this->render('front', 'offers', $offer->getTitle() . ' — Offre CareerPulse', 'offers', [
                'selectedOffer' => $offer,
                'offers' => [],
                'offerTypes' => $types,
                'search' => '',
                'selectedType' => 0,
                'selectedWorkMode' => '',
                'selectedRegion' => '',
                'selectedDeadlineFrom' => '',
                'selectedDeadlineTo' => '',
                'offerRegions' => $this->fetchOfferRegions(true),
                'isStudent' => $isStudent,
                'isAuthenticated' => $isAuthenticated,
                'favoriteIds' => $favoriteIds,
                'applicationsByOffer' => $applicationsByOffer,
                'favoritesOnly' => $favoritesOnly,
                'offerMatches' => $student !== null ? [$offerId => OfferMatchModel::calculate($offer, $student)] : [],
                'matchProfileReady' => $matchProfileReady,
            ]);
            return;
        }

        $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $typeId = max(0, (int) ($_GET['type_id'] ?? 0));
        $workMode = (string) ($_GET['work_mode'] ?? '');
        if (!in_array($workMode, self::WORK_MODES, true)) {
            $workMode = '';
        }
        $offerRegions = $this->fetchOfferRegions(true);
        $region = trim((string) ($_GET['region'] ?? ''));
        if ($region !== '__empty' && !in_array($region, $offerRegions, true)) { $region = ''; }
        $deadlineFrom = $this->validQueryDate((string) ($_GET['deadline_from'] ?? ''));
        $deadlineTo = $this->validQueryDate((string) ($_GET['deadline_to'] ?? ''));
        $filters = ['q' => $search, 'type_id' => $typeId, 'work_mode' => $workMode, 'region' => $region];
        if ($deadlineFrom !== '') { $filters['deadline_from'] = $deadlineFrom; }
        if ($deadlineTo !== '') { $filters['deadline_to'] = $deadlineTo; }
        if ($favoritesOnly) {
            $filters['favorite_user_id'] = $userId;
        }

        $offers = $this->fetchOffers($filters, true);
        $offerMatches = [];
        if ($matchProfileReady && $student !== null) {
            foreach ($offers as $offer) {
                $offerMatches[$offer->getId()] = OfferMatchModel::calculate($offer, $student);
            }
        }

        $this->render('front', 'offers', $favoritesOnly ? 'Mes offres favorites' : 'Offres d’emploi et de stage', 'offers', [
            'selectedOffer' => null,
            'offers' => $offers,
            'offerTypes' => $types,
            'search' => $search,
            'selectedType' => $typeId,
            'selectedWorkMode' => $workMode,
            'selectedRegion' => $region,
            'selectedDeadlineFrom' => $deadlineFrom,
            'selectedDeadlineTo' => $deadlineTo,
            'offerRegions' => $offerRegions,
            'isStudent' => $isStudent,
            'isAuthenticated' => $isAuthenticated,
            'favoriteIds' => $favoriteIds,
            'applicationsByOffer' => $applicationsByOffer,
            'favoritesOnly' => $favoritesOnly,
            'offerMatches' => $offerMatches,
            'matchProfileReady' => $matchProfileReady,
        ]);
    }

    private function validQueryDate(string $date): string
    {
        return $this->isValidDate($date) ? $date : '';
    }
}
