<form method="post" action="<?= e(route('admin/gamification')) ?>#configuration-boutique" class="gm-builder-form cp-shop-form">
    <?= csrf_input() ?><input type="hidden" name="action" value="save_shop_item">
    <input type="hidden" name="item_key" value="<?= e($editItem['key'] ?? '') ?>">
    <label>Type<select class="adm-select" name="item_type" <?= $editItem ? 'disabled' : '' ?>><option value="avatar" <?= ($editItem['type'] ?? '') === 'avatar' ? 'selected' : '' ?>>Avatar</option><option value="frame" <?= ($editItem['type'] ?? '') === 'frame' ? 'selected' : '' ?>>Cadre</option></select><?php if ($editItem): ?><input type="hidden" name="item_type" value="<?= e($editItem['type']) ?>"><?php endif; ?></label>
    <label>Nom<input class="adm-input" name="name" minlength="3" maxlength="80" value="<?= e($editItem['name'] ?? '') ?>" required></label>
    <label>Prix en points<input class="adm-input" name="points" type="number" min="0" max="100000" value="<?= (int)($editItem['points'] ?? 120) ?>" required></label>
    <label>Description<input class="adm-input" name="description" minlength="5" maxlength="180" value="<?= e($editItem['description'] ?? '') ?>" required></label>
    <label>Rareté<select class="adm-select" name="rarity"><?php foreach ($rarities as $key => $rarity): ?><option value="<?= e($key) ?>" <?= ($editItem['rarity'] ?? 'bronze') === $key ? 'selected' : '' ?>><?= e($rarity['label']) ?></option><?php endforeach; ?></select></label>
    <fieldset class="cp-shop-avatar-field gs-shop-picker"><legend>Illustration · choisir un avatar</legend><div class="gs-shop-options">
    <?php foreach (\CareerPulse\Controllers\RewardShopCatalog::AVATARS as $asset): ?>
        <label class="gs-shop-option"><input type="radio" name="asset" value="<?= e($asset) ?>" <?= basename((string)($editItem['asset'] ?? 'avatar-fox.svg')) === $asset ? 'checked' : '' ?>><span><img src="app/Views/assets/front/img/shop/<?= e($asset) ?>" alt=""><small><?= e(str_replace(['avatar-','.svg'], '', $asset)) ?></small></span></label>
    <?php endforeach; ?></div></fieldset>
    <fieldset class="cp-shop-frame-field gs-shop-picker"><legend>Couleur du cadre</legend><div class="gs-shop-options">
    <?php foreach (\CareerPulse\Controllers\RewardShopCatalog::FRAMES as $style): ?>
        <label class="gs-shop-option"><input type="radio" name="frame_style" value="<?= e($style) ?>" <?= ($editItem['frame_style'] ?? 'frame-leaf') === $style ? 'checked' : '' ?>><span><i class="gs-frame-ring gs-frame-ring--<?= e($style) ?>"></i><small><?= e(str_replace('frame-', '', $style)) ?></small></span></label>
    <?php endforeach; ?></div></fieldset>
    <label><span><input type="checkbox" name="enabled" <?= !$editItem || $editItem['enabled'] ? 'checked' : '' ?>> Visible dans la boutique</span></label>
    <label><span><input type="checkbox" name="featured" <?= !empty($editItem['featured']) ? 'checked' : '' ?>> Mettre en avant</span></label>
    <div class="cp-shop-live-preview"><img src="app/Views/assets/front/img/shop/avatar-default.svg" alt=""><strong>Aperçu</strong></div>
    <div class="gm-builder-footer"><span>Les modifications s’appliquent à la boutique.</span><button class="adm-btn adm-btn--primary" type="submit">Enregistrer l’article</button></div>
</form>