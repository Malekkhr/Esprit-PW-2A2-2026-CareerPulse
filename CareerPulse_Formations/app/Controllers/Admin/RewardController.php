<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

final class RewardController extends AdminController
{
    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $code = strtoupper(trim((string) ($_POST['coupon_code'] ?? '')));
            if (!preg_match('/^CP(?:5|10)-[A-F0-9]{8,10}$/', $code)) {
                flash('error', 'Saisissez un code CareerPulse valide.');
                redirect_to('admin/rewards');
            }

            $this->db->beginTransaction();
            try {
                $stmt = $this->db->prepare(
                    'SELECT rc.id, rc.reward_percent, rr.redeemed_at
                     FROM reward_coupons rc
                     LEFT JOIN reward_redemptions rr ON rr.coupon_id = rc.id
                     WHERE rc.coupon_code = :code
                     FOR UPDATE'
                );
                $stmt->execute(['code' => $code]);
                $coupon = $stmt->fetch();

                if (!$coupon) {
                    $this->db->commit();
                    flash('error', 'Ce code est inconnu. Vérifiez-le avec l’étudiant.');
                } elseif ($coupon['redeemed_at'] !== null) {
                    $this->db->commit();
                    flash('error', 'Ce code a déjà été utilisé.');
                } else {
                    $redeem = $this->db->prepare(
                        'INSERT INTO reward_redemptions (coupon_id, redeemed_by) VALUES (:coupon_id, :admin_id)'
                    );
                    $redeem->execute([
                        'coupon_id' => (int) $coupon['id'],
                        'admin_id' => (int) $_SESSION['user_id'],
                    ]);
                    $this->db->commit();
                    flash('success', 'Code validé : remise de ' . (int) $coupon['reward_percent'] . ' % enregistrée comme utilisée.');
                }
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }

            redirect_to('admin/rewards');
        }

        $stmt = $this->db->query(
            'SELECT rc.id, rc.reward_percent, rc.coupon_code, rc.granted_at,
                    u.username, u.email, rr.redeemed_at, redeemer.username AS redeemed_by_name
             FROM reward_coupons rc
             INNER JOIN users u ON u.id = rc.user_id
             LEFT JOIN reward_redemptions rr ON rr.coupon_id = rc.id
             LEFT JOIN users redeemer ON redeemer.id = rr.redeemed_by
             ORDER BY rc.granted_at DESC
             LIMIT 200'
        );

        $this->render('admin', 'rewards', 'Récompenses', 'admin/rewards', [
            'coupons' => $stmt->fetchAll(),
        ]);
    }
}
