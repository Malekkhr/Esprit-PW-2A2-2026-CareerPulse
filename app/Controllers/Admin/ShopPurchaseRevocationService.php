<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use LogicException;
use PDO;
use CareerPulse\RewardsCatalog;

/** Retire les cosmétiques payés les plus récents quand l’admin retire des points. */
final class ShopPurchaseRevocationService
{
    /** @return array{count:int, names:string[]} */
    public static function revokePassPurchases(PDO $db, int $userId): array
    {
        if (!$db->inTransaction()) {
            throw new LogicException('La révocation des achats doit rester dans la transaction admin.');
        }
        if ($userId < 1) {
            return ['count' => 0, 'names' => []];
        }

        $itemsByKey = [];
        foreach (\CareerPulse\Controllers\RewardShopCatalog::all($db, true) as $item) {
            $itemsByKey[$item['key']] = $item;
        }
        $query = $db->prepare(
            'SELECT id, item_key FROM reward_shop_purchases
             WHERE user_id = :user_id AND acquired_via_pass = 1
             ORDER BY purchased_at DESC, id DESC FOR UPDATE'
        );
        $query->execute(['user_id' => $userId]);
        $delete = $db->prepare('DELETE FROM reward_shop_purchases WHERE id = :id AND user_id = :user_id AND acquired_via_pass = 1');
        $names = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $purchase) {
            $itemKey = (string) $purchase['item_key'];
            $item = $itemsByKey[$itemKey] ?? null;
            if ($item === null) {
                continue;
            }
            if ($item['type'] === 'avatar') {
                $reset = $db->prepare("UPDATE user_reward_loadouts SET avatar_key = 'avatar-default' WHERE user_id = :user_id AND avatar_key = :item_key");
                $reset->execute(['user_id' => $userId, 'item_key' => $itemKey]);
            } elseif ($item['type'] === 'frame') {
                $reset = $db->prepare("UPDATE user_reward_loadouts SET frame_key = 'frame-none' WHERE user_id = :user_id AND frame_key = :item_key");
                $reset->execute(['user_id' => $userId, 'item_key' => $itemKey]);
            }
            $delete->execute(['id' => (int) $purchase['id'], 'user_id' => $userId]);
            if ($delete->rowCount() === 1) {
                $names[] = (string) $item['name'];
            }
        }

        return ['count' => count($names), 'names' => $names];
    }

    /** @return array{count:int, names:string[], points_spent:int} */
    public static function revokeForPointRemoval(PDO $db, int $userId, int $pointsToRemove): array
    {
        if (!$db->inTransaction()) {
            throw new LogicException('La révocation des achats doit rester dans la transaction admin.');
        }
        if ($userId < 1 || $pointsToRemove < 1) {
            return ['count' => 0, 'names' => [], 'points_spent' => 0];
        }

        $itemsByKey = [];
        foreach (\CareerPulse\Controllers\RewardShopCatalog::all($db, true) as $item) {
            $itemsByKey[$item['key']] = $item;
        }

        $purchases = $db->prepare(
            "SELECT id, item_key, points_spent
             FROM reward_shop_purchases
             WHERE user_id = :user_id AND points_spent > 0 AND item_key NOT LIKE 'revoked-%'
             ORDER BY purchased_at DESC, id DESC
             FOR UPDATE"
        );
        $purchases->execute(['user_id' => $userId]);

        $rename = $db->prepare(
            'UPDATE reward_shop_purchases SET item_key = :revoked_key
             WHERE id = :id AND user_id = :user_id'
        );
        $names = [];
        $pointsSpent = 0;
        foreach ($purchases->fetchAll(PDO::FETCH_ASSOC) as $purchase) {
            if ($pointsSpent >= $pointsToRemove) {
                break;
            }

            $purchaseId = (int) $purchase['id'];
            $itemKey = (string) $purchase['item_key'];
            $revokedKey = 'revoked-' . $purchaseId . '-' . $itemKey;
            if (strlen($revokedKey) > 48) {
                $revokedKey = 'revoked-' . $purchaseId;
            }
            $rename->execute([
                'revoked_key' => $revokedKey,
                'id' => $purchaseId,
                'user_id' => $userId,
            ]);
            if ($rename->rowCount() !== 1) {
                continue;
            }

            $item = $itemsByKey[$itemKey] ?? null;
            $type = $item['type'] ?? (str_starts_with($itemKey, 'avatar-') ? 'avatar' : 'frame');
            if ($type === 'avatar') {
                $reset = $db->prepare(
                    "UPDATE user_reward_loadouts SET avatar_key = 'avatar-default'
                     WHERE user_id = :user_id AND avatar_key = :item_key"
                );
                $reset->execute(['user_id' => $userId, 'item_key' => $itemKey]);
            } elseif ($type === 'frame') {
                $reset = $db->prepare(
                    "UPDATE user_reward_loadouts SET frame_key = 'frame-none'
                     WHERE user_id = :user_id AND frame_key = :item_key"
                );
                $reset->execute(['user_id' => $userId, 'item_key' => $itemKey]);
            }

            $names[] = (string) ($item['name'] ?? $itemKey);
            $pointsSpent += (int) $purchase['points_spent'];
        }

        return ['count' => count($names), 'names' => $names, 'points_spent' => $pointsSpent];
    }
}
