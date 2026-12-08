<?php
$today = date('Y-m-d');
$counts = array_fill_keys(['En cours', 'Planifiée', 'Expirée', 'Inactive'], 0);
foreach ($promotions as $item) {
    $counts[\CareerPulse\Models\PromotionModel::state($item, $today)]++;
}
$form = [
    'name' => old_input('name', $editingPromotion['name'] ?? ''),
    'description' => old_input('description', $editingPromotion['description'] ?? ''),
    'promo_code' => old_input('promo_code', $editingPromotion['promo_code'] ?? ''),
    'discount_percent' => old_input('discount_percent', $editingPromotion['discount_percent'] ?? '10'),
    'start_date' => old_input('start_date', $editingPromotion['start_date'] ?? date('Y-m-d')),
    'end_date' => old_input('end_date', $editingPromotion['end_date'] ?? date('Y-m-d', strtotime('+7 days'))),
    'status' => old_input('status', $editingPromotion['status'] ?? 'active'),
];
?>
<div class="mb-6">
    <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-brand-600 dark:text-brand-400">CAMPAGNES COMMERCIALES</p>
    <h1 class="text-title-md font-bold text-gray-800 dark:text-white/90">Gestion des promotions</h1>
    <p class="mt-2 text-theme-sm text-gray-500 dark:text-gray-400">Créez et gérez les réductions et codes promotionnels proposés aux étudiants.</p>
</div>
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ($counts as $label => $count): ?>
        <article class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-theme-sm text-gray-500 dark:text-gray-400"><?= e($label) ?></p>
            <p class="mt-2 text-title-md font-bold text-gray-800 dark:text-white/90"><?= $count ?></p>
        </article>
    <?php endforeach; ?>
</div>
<div class="grid grid-cols-1 gap-6">
    <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <h2 class="text-theme-xl font-bold text-gray-800 dark:text-white/90"><?= $editingPromotion ? 'Modifier la promotion' : 'Ajouter une promotion' ?></h2>
        <form method="post" action="<?= e(route('admin/promotions')) ?>" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2" data-cp-validate novalidate>
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="<?= $editingPromotion ? 'update' : 'create' ?>">
            <?php if ($editingPromotion): ?><input type="hidden" name="promotion_id" value="<?= (int) $editingPromotion['id'] ?>"><?php endif; ?>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="promotion-name">Nom de la promotion *</label><input id="promotion-name" name="name" value="<?= e($form['name']) ?>" maxlength="120" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" placeholder="Ex. Black Friday"></div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="promotion-code">Code promo *</label><input id="promotion-code" name="promo_code" value="<?= e($form['promo_code']) ?>" maxlength="30" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm uppercase dark:border-gray-700 dark:bg-gray-900 dark:text-white" placeholder="Ex. BLACKFRIDAY"></div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="promotion-discount">Réduction (%) *</label><input id="promotion-discount" type="number" name="discount_percent" value="<?= e((string) $form['discount_percent']) ?>" min="1" max="90" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="promotion-status">Statut</label><select id="promotion-status" name="status" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"><option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="promotion-start">Date de début *</label><input id="promotion-start" type="date" name="start_date" value="<?= e($form['start_date']) ?>" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="promotion-end">Date de fin *</label><input id="promotion-end" type="date" name="end_date" value="<?= e($form['end_date']) ?>" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
            <div class="md:col-span-2"><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="promotion-description">Description</label><textarea id="promotion-description" name="description" rows="3" maxlength="1000" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" placeholder="Décrivez les conditions de cette promotion..."><?= e($form['description']) ?></textarea></div>
            <div class="flex gap-2 md:col-span-2"><button type="submit" class="rounded-xl bg-brand-600 px-5 py-2.5 text-theme-sm font-semibold text-white hover:bg-brand-700"><?= $editingPromotion ? 'Enregistrer les modifications' : 'Ajouter la promotion' ?></button><?php if ($editingPromotion): ?><a href="<?= e(route('admin/promotions')) ?>" class="rounded-xl border border-gray-200 px-4 py-2.5 text-theme-sm font-semibold text-gray-600 dark:border-gray-700 dark:text-gray-200">Annuler</a><?php endif; ?></div>
        </form>
    </section>
    <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h2 class="text-theme-xl font-bold text-gray-800 dark:text-white/90">Promotions enregistrées (<?= count($promotions) ?>)</h2><input type="search" data-table-search="#promotions-table" placeholder="Rechercher une promotion..." class="rounded-xl border border-gray-200 px-3.5 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
        <div class="overflow-x-auto"><table id="promotions-table" class="w-full min-w-[850px] text-left text-theme-sm"><thead><tr class="border-y border-gray-100 text-xs uppercase tracking-wider text-gray-400 dark:border-gray-800"><th class="py-3 pr-4">Promotion</th><th class="py-3 pr-4">Code</th><th class="py-3 pr-4">Réduction</th><th class="py-3 pr-4">Période</th><th class="py-3 pr-4">Statut</th><th class="py-3">Actions</th></tr></thead><tbody>
        <?php foreach ($promotions as $promotion): ?><tr class="border-b border-gray-100 last:border-0 dark:border-gray-800"><td class="py-4 pr-4"><p class="font-semibold text-gray-800 dark:text-white/90"><?= e($promotion['name']) ?></p><p class="mt-1 max-w-xs text-xs text-gray-500"><?= e($promotion['description'] ?: 'Aucune description') ?></p></td><td class="py-4 pr-4"><span class="rounded-lg bg-brand-50 px-2.5 py-1 font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300"><?= e($promotion['promo_code']) ?></span></td><td class="py-4 pr-4 font-bold text-gray-800 dark:text-white/90">-<?= (int) $promotion['discount_percent'] ?>%</td><td class="py-4 pr-4 text-gray-600 dark:text-gray-300"><?= e(date('d/m/Y', strtotime($promotion['start_date']))) ?> au <?= e(date('d/m/Y', strtotime($promotion['end_date']))) ?></td><td class="py-4 pr-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= \CareerPulse\Models\PromotionModel::state($promotion, $today) === 'En cours' ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-500' ?>"><?= e(\CareerPulse\Models\PromotionModel::state($promotion, $today)) ?></span></td><td class="py-4"><div class="flex gap-2"><a href="<?= e(route('admin/promotions', ['edit' => (int) $promotion['id']])) ?>" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Modifier</a><form method="post" action="<?= e(route('admin/promotions')) ?>" class="js-confirm-delete" data-label="<?= e($promotion['name']) ?>"><?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="promotion_id" value="<?= (int) $promotion['id'] ?>"><button type="submit" class="rounded-lg bg-error-50 px-3 py-1.5 text-xs font-semibold text-error-700">Supprimer</button></form></div></td></tr><?php endforeach; ?>
        <?php if (!$promotions): ?><tr><td colspan="6" class="py-8 text-center text-gray-500">Aucune promotion pour le moment. Ajoutez votre première campagne ci-dessus.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div>
