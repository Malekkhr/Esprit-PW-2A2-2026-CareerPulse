<?php
$firstActiveType = null;
foreach ($offerTypes as $type) {
    if ($type->getStatus() === 'active') { $firstActiveType = $type->getId(); break; }
}
$form = [
    'type_id' => (int) old_input('type_id', (string) ($editingOffer?->getTypeId() ?? $firstActiveType ?? 0)),
    'title' => old_input('title', $editingOffer?->getTitle() ?? ''),
    'company' => old_input('company', $editingOffer?->getCompany() ?? ''),
    'location' => old_input('location', $editingOffer?->getLocation() ?? ''),
    'region' => old_input('region', $editingOffer?->getRegion() ?? ''),
    'work_mode' => old_input('work_mode', $editingOffer?->getWorkMode() ?? 'Sur site'),
    'description' => old_input('description', $editingOffer?->getDescription() ?? ''),
    'requirements' => old_input('requirements', $editingOffer?->getRequirements() ?? ''),
    'deadline' => old_input('deadline', $editingOffer?->getDeadline() ?? ''),
    'status' => old_input('status', $editingOffer?->getStatus() ?? 'Brouillon'),
];
$tunisiaCities = [
    'Agareb', 'Aïn Djeloula', 'Aïn Draham', 'Ariana', 'Azmour', 'Béja', 'Bekalta', 'Ben Arous', 'Ben Gardane',
    'Beni Hassen', 'Beni Khiar', 'Beni Khalled', 'Bizerte', 'Bou Arada', 'Bou Hajla', 'Bou Mhel', 'Bou Salem',
    'Bouficha', 'Bouhjar', 'Bou Merdes', 'Bou Argoub', 'Caroube', 'Carthage', 'Chebba', 'Chebika', 'Chenini Nahal',
    'Dahmani', 'Dar Chaabane', 'Dar Allouch', 'Degache', 'Den Den', 'Djedeida', 'Djerba Ajim', 'Douar Hicher',
    'Douz', 'El Alia', 'El Fahs', 'El Hamma', 'El Haouaria', 'El Jem', 'El Kef', 'El Mourouj', 'El Mida',
    'Enfidha', 'Ettadhamen', 'Ezzahra', 'Fériana', 'Fouchana', 'Gabès', 'Gafsa', 'Ghardimaou', 'Ghar al Milh',
    'Ghannouch', 'Ghomrassen', 'Gremda', 'Grombalia', 'Haffouz', 'Hammam Lif', 'Hammam Sousse', 'Hammamet',
    'Jendouba', 'Jemmal', 'Jérissa', 'Kairouan', 'Kasserine', 'Kébili', 'Kelibia', 'Kerkennah', 'Kesra',
    'Korbous', 'Korba', 'Ksibet el-Médiouni', 'Ksar Hellal', 'La Goulette', 'La Marsa', 'La Soukra', 'Le Bardo',
    'Le Kram', 'Mahdia', 'Maktar', 'Mareth', 'Mateur', 'Medenine', 'Mégrine', 'Menzel Bourguiba', 'Menzel Bouzelfa',
    'Menzel Chaker', 'Menzel Jemil', 'Menzel Temime', 'Menzel Farsi', 'Menzel Hayet', 'Menzel Ennour', 'Menzel Salem',
    'Mdhila', 'Midoun', 'Moknine', 'Monastir', 'Mornag', 'Mornaguia', 'Moularès', 'Nabeul', 'Naassen', 'Nefta',
    'Oued Ellil', 'Oued Melliz', 'Oueslatia', 'Radès', 'Raoued', 'Ras Jebel', 'Redeyef', 'Regueb', 'Remada',
    'Sakiet Eddaier', 'Sakiet Ezzit', 'Sakiet Sidi Youssef', 'Sahline', 'Sayada', 'Sbiba', 'Sbikha', 'Sejnane',
    'Sfax', 'Sidi Ali Ben Aoun', 'Sidi Bou Rouis', 'Sidi Bou Said', 'Sidi Bouzid', 'Sidi El Hani', 'Sidi Thabet',
    'Siliana', 'Sousse', 'Sbeitla', 'Soliman', 'Sakiet Ezzit', 'Tajerouine', 'Tataouine', 'Tazarka', 'Téboulba',
    'Tebourba', 'Téboursouk', 'Thala', 'Thyna', 'Tinja', 'Tozeur', 'Tunis', 'Zaghouan', 'Zarzis', 'Zéramdine',
];
$tunisiaCities = array_values(array_unique($tunisiaCities));
$tunisiaCities = array_values(array_unique(array_merge($tunisiaCities, [
    'Aousja', 'Bahra', 'Balta Bou Aouane', 'Bargou', 'Baten Ghzal', 'Bembla-Mnara', 'Bennane Bodheur',
    'Bir Ali Ben Khalifa', 'Bir El Hafey', 'Bir Mcherga', 'Bir Lahmar', 'Borj El Amri', 'Bouchemma', 'Bou Hajla',
    'Bouhjar', 'Bou Salem', 'Bou Argoub', 'Bou Merdes', 'Cebbala Ouled Asker', 'Chott Meriem', 'Chorbane',
    'Dkhilet Toujane', 'El Achech', 'El Alia', 'El Aroussa', 'El Battan', 'El Bradâa', 'El Guettar', 'El Hamma du Jérid',
    'El Hekaima', 'El Hencha', 'El Hichria', 'El Ksour', 'El Maâmoura', 'El Maâgoula', 'El Marja', 'El Nasr',
    'El Oueslatia', 'Essouassi', 'Ghar al Milh', 'Ghezala', 'Ghraïba', 'Goubellat', 'Grimet-Hicher', 'Hadjeb',
    'Habib Thameur Bouatouch', 'Haïdra', 'Hazeg-Ellouza', 'Hebira', 'Jebiniana', 'Jouaouda', 'Joumine',
    'Kalaat Senan', 'Kalaat Khasba', 'Kalâa Kebira', 'Kalâa Seghira', 'Kalâat el-Andalous', 'Kettana', 'Kondar',
    'Khniss', 'Ksibet Thrayet', 'Ksour Essef', 'Mahares', 'Mdhila', 'Melloulèche', 'Menzel Abderrahmane',
    'Menzel Bouzaiane', 'Menzel Bouzelfa', 'Menzel Ennour', 'Menzel Fersi', 'Menzel Horr', 'Menzel Mehiri',
    'Menzel Salem', 'Menzel Temime', 'Metline', 'Moularès', "M'saken", 'Nadhour', 'Nefza', 'Nebeur',
    'Nouvelle Matmata', 'Oudhref', 'Ouchtata-Jmila', 'Ouabed-Khazanet', 'Ouled Chamekh', 'Ouled Haffouz',
    'Raf Raf', 'Raqqada', 'Rejiche', 'Sahline Moôtmar', 'Sakiet Sidi Youssef', 'Sened', 'Sidi Alouane',
    'Sidi Ameur', 'Sidi Bennour', 'Sidi Bou Ali', 'Sidi Bou Rouis', 'Sidi Djedidi', 'Sidi El Hani', 'Sidi Ismaïl',
    'Sidi Makhlouf', 'Sidi Morched', 'Sidi Zid-Awled Moulahem', 'Slouguia', 'Smâr', 'Somâa', 'Souk Jedid',
    'Souk Sebt', 'Tamerza', 'Takelsa', 'Tabarka', 'Tajerouine', 'Tazougrane-Boukrim-Zaouiet El Mgaies', 'Testour',
    'Thibar', 'Touza', 'Touiref', 'Tlelsa', 'Utique', 'Zarat', 'Zelba', 'Zriba', 'Zaouiet Djedidi',
    'Zaouiet Kontoch', 'Zaouiet Sousse', 'Zahret Medien', 'El Hachachna', 'El Amaiem', 'Saouaf', 'Menzel Kamel',
    'Amiret El Fhoul', 'Amiret Touazra', 'Amiret Hajjaj', 'Cherahil', 'Menzel Hayet', 'Chraitia-Ksour',
    'Sisseb-Driaat', 'Jehina', 'Aïn El Beïdha', 'Chaouachi', 'Abida', 'Moularès', 'El Ksar', 'Belkhir',
    'Lalla', 'Sidi Aïch', 'Sidi Boubaker', 'Zannouch', 'Hazoua', 'Djemna', 'El Golâa', 'Souk Lahad',
    'Bechli-Blidet-Jerssin', 'Bechri-Fatnassa', 'Faouar', 'Rjim Maatoug', 'Sidi Bou Said', 'Le Bardo',
    'La Goulette', 'Le Kram', 'La Marsa', 'Carthage', 'Sidi Hassine', 'Mnihla', 'Kalâat el-Andalous',
    'Mornag', 'Mohamedia', 'Khalidia', 'Hammam Chott', 'Hammam Lif', 'El Mourouj', 'Mégrine', 'Radès',
    'Fondouk Jedid-Seltène', 'Chrifet-Boucharray', 'Bizerte', 'Aïn Draham', 'Oued Melliz', 'Sakiet Eddaïer',
    'El Aïn', 'Thyna', 'El Alâa', 'Hajeb El Ayoun', 'Sers', 'Gaâfour', 'Maktar', 'Rouhia', 'Kesra',
    'Bouficha', 'Ezzouhour', 'Ouerdanine', 'Zéramdine', 'Ghenada', 'Moknine', 'Téboulba', 'Ksar Hellal',
    'Ksibet El Mediouni', 'Lemta', 'El Jem', 'Melloulèche', 'Sakiet Ezzit', 'Sakiet Eddaïer', 'Menzel Chaker',
    'Mahares', 'Skhira', 'Medenine', 'Houmt El Souk', 'Midoun', 'Ajim', 'Ben Gardane', 'Zarzis',
    'Ghomrassen', 'Dehiba', 'Remada', 'El Ksar', 'Redeyef', 'Metlaoui', 'El Guettar', 'Sened', 'Degache',
    'El Hamma du Jérid', 'Nafta', 'Tamerza', 'Kébili', 'Douz', 'Foussana', 'Jedelienne', 'Thélepte',
    'Magel Bel Abbès', 'Jilma', 'Cebbala Ouled Asker', 'Menzel Bouzaiane', 'Meknassy', 'Mezzouna', 'Regueb',
    'Ouled Haffouz', 'Souk Jedid', 'Sidi Bouzid Ouest', 'Sidi Bouzid Est', 'El Hichria', 'Beni Khedache',
    'Sidi Makhlouf', 'Houmt El Souk', 'Ben Gardane', 'Teboulbou', 'Kettana', 'Oudhref', 'Matmata',
    'Nouvelle Matmata', 'Chenini Nahal', 'Ghannouch', 'Mareth', 'Zarat', 'Menzel El Habib', 'Smâr',
    'Moularès', 'El Ksar', 'Belkhir', 'Lalla', 'Sidi Aïch', 'Sidi Boubaker', 'Zannouch', 'El Hamma',
    'El Hamma du Jérid', 'Tamerza', 'Hazoua', 'Djemna', 'El Golâa', 'Souk Lahad', 'Faouar', 'Rjim Maatoug',
    'Menzel Horr', 'El Maâmoura', 'Somâa', 'Zaouiet Djedidi', 'Chrifet-Boucharray', 'Sidi Djedidi',
    'Fondouk Jedid-Seltène', 'Zriba', 'Nadhour', 'El Amaiem', 'Saouaf', 'Ouchtata-Jmila', 'Sidi Ismaïl',
    'Slouguia', 'Thibar', 'Jouaouda', 'Souk Sebt', 'Khmairia', 'Aïn Sobh-Nadhour', 'Balta-Bou Aouane',
    'Nebeur', 'Touiref', 'Sakiet Sidi Youssef', 'Tajerouine', 'Kalaat Senan', 'Kalâat Khasba', 'Jérissa',
    'El Ksour', 'Dahmani', 'Sers', 'Bahra', 'El Marja', 'Zaafrane-Dir Kef', 'Gaâfour', 'El Krib',
    'El Hababsa', 'Sidi Morched', 'Ksibet Thrayet', 'Zaouiet Sousse', 'Sidi Bou Ali', 'Hergla', 'Messaadine',
    'Kondar', 'Chott Meriem', 'Grimet-Hicher', 'Khniss', 'Ouerdanine', 'Sahline Moôtmar', 'Sidi Ameur',
    'Ghenada', 'Menzel Kamel', 'Zaouiet Kontoch', 'Bembla-Mnara', 'El Masdour', 'Sidi Bennour', 'Menzel Fersi',
    'Amiret El Fhoul', 'Amiret Touazra', 'Amiret Hajjaj', 'Cherahil', 'Bennane Bodheur', 'Touza', 'Lemta',
    'Bouhjar', 'Rejiche', 'Bou Merdes', 'Ouled Chamekh', 'Chorbane', 'Hebira', 'Essouassi', 'Kerker',
    'Melloulèche', 'Sidi Alouane', 'Ksour Essef', 'El Bradâa', 'El Hekaima', 'Sidi Zid-Awled Moulahem',
    'Tlelsa', 'Zelba', 'Chihia', 'Sakiet Eddaïer', 'El Aïn', 'Thyna', 'Ghraïba', 'Bir Ali Ben Khalifa',
    'Skhira', 'Mahares', 'El Amra', 'El Nasr', 'Hadjeb', 'Hazeg-Ellouza', 'Nadhour-Sidi Ali Ben Abed',
    'Ouabed-Khazanet', 'Sbikha', 'Oueslatia', 'Aïn Djeloula', 'El Alâa', 'Hajeb El Ayoun', 'Echrarda',
    'Bou Hajla', 'Raqqada', 'Chraitia-Ksour', 'Sisseb-Driaat', 'Jehina', 'Aïn El Beïdha', 'Chaouachi', 'Abida',
])));
sort($tunisiaCities, SORT_NATURAL | SORT_FLAG_CASE);
$tunisiaCityRegions = [
    'Tunis' => ['Tunis', 'Le Bardo', 'Le Kram', 'La Goulette', 'La Marsa', 'Carthage', 'Sidi Bou Said', 'Sidi Hassine'],
    'Ariana' => ['Ariana', 'La Soukra', 'Raoued', 'Ettadhamen', 'Mnihla', 'Sidi Thabet', 'Kalâat el-Andalous'],
    'Ben Arous' => ['Ben Arous', 'El Mourouj', 'Ezzahra', 'Mégrine', 'Radès', 'Mornag', 'Fouchana', 'Hammam Lif', 'Hammam Chott', 'Bou Mhel', 'Naassen'],
    'Manouba' => ['Manouba', 'Den Den', 'Djedeida', 'Douar Hicher', 'Oued Ellil', 'Tebourba', 'Mornaguia', 'Borj El Amri'],
    'Nabeul' => ['Nabeul', 'Hammamet', 'Kelibia', 'Kélibia', 'Korba', 'Menzel Temime', 'Grombalia', 'Soliman', 'Bouficha', 'El Haouaria', 'Dar Chaabane', 'Beni Khiar', 'Menzel Bouzelfa'],
    'Zaghouan' => ['Zaghouan', 'Zriba', 'Nadhour', 'El Fahs', 'Bir Mcherga', 'Saouaf'],
    'Bizerte' => ['Bizerte', 'Menzel Bourguiba', 'Mateur', 'Ras Jebel', 'Ghar al Milh', 'Sejnane', 'El Alia', 'Menzel Jemil', 'Tinja', 'Ghezala', 'Utique'],
    'Béja' => ['Béja', 'Testour', 'Téboursouk', 'Nefza', 'Goubellat', 'Amdoun'],
    'Jendouba' => ['Jendouba', 'Aïn Draham', 'Tabarka', 'Ghardimaou', 'Oued Melliz', 'Bou Salem', 'Balta Bou Aouane'],
    'Le Kef' => ['El Kef', 'Dahmani', 'Tajerouine', 'Jérissa', 'Sakiet Sidi Youssef', 'Nebeur', 'Kalaat Senan', 'Kalaat Khasba'],
    'Siliana' => ['Siliana', 'Maktar', 'Kesra', 'Bargou', 'Gaâfour', 'El Aroussa', 'Sers', 'Rouhia'],
    'Sousse' => ['Sousse', 'Hammam Sousse', 'Kalâa Kebira', 'Kalâa Seghira', 'M’saken', "M'saken", 'Enfidha', 'Hergla', 'Kondar', 'Chott Meriem', 'Akouda'],
    'Monastir' => ['Monastir', 'Jemmal', 'Moknine', 'Ksar Hellal', 'Téboulba', 'Sahline', 'Sayada', 'Bembla-Mnara', 'Bekalta', 'Zéramdine', 'Ouerdanine'],
    'Mahdia' => ['Mahdia', 'El Jem', 'Ksour Essef', 'Melloulèche', 'Sidi Alouane', 'Chebba', 'Bou Merdes', 'Chorbane', 'Essouassi', 'Hebira'],
    'Sfax' => ['Sfax', 'Sakiet Eddaier', 'Sakiet Ezzit', 'Thyna', 'Menzel Chaker', 'Mahares', 'Bir Ali Ben Khalifa', 'Jebiniana', 'El Hencha', 'Ghraïba', 'Skhira', 'Agareb'],
    'Kairouan' => ['Kairouan', 'Bou Hajla', 'Sbikha', 'Oueslatia', 'Haffouz', 'Hajeb El Ayoun', 'Echrarda', 'Aïn Djeloula'],
    'Kasserine' => ['Kasserine', 'Sbeitla', 'Thala', 'Fériana', 'Foussana', 'Jedelienne', 'Haïdra', 'Sbiba', 'Magel Bel Abbès'],
    'Sidi Bouzid' => ['Sidi Bouzid', 'Regueb', 'Jilma', 'Meknassy', 'Mezzouna', 'Ouled Haffouz', 'Souk Jedid', 'Bir El Hafey'],
    'Gafsa' => ['Gafsa', 'Moularès', 'Redeyef', 'Metlaoui', 'El Guettar', 'Mdhila', 'Sened', 'Belkhir', 'Lalla'],
    'Tozeur' => ['Tozeur', 'Nefta', 'Degache', 'Tamerza', 'Hazoua'],
    'Kébili' => ['Kébili', 'Douz', 'Souk Lahad', 'Faouar', 'Djemna'],
    'Gabès' => ['Gabès', 'Mareth', 'El Hamma', 'Ghannouch', 'Matmata', 'Nouvelle Matmata', 'Oudhref', 'Menzel El Habib', 'Zarat'],
    'Médenine' => ['Medenine', 'Médénine', 'Houmt El Souk', 'Midoun', 'Djerba Ajim', 'Ajim', 'Ben Gardane', 'Zarzis', 'Beni Khedache', 'Sidi Makhlouf'],
    'Tataouine' => ['Tataouine', 'Ghomrassen', 'Remada', 'Dehiba', 'Bir Lahmar'],
];
$tunisiaGovernorates = array_keys($tunisiaCityRegions);
$allOfferRegions = array_values(array_unique(array_merge($tunisiaGovernorates, $offerRegions)));
sort($allOfferRegions, SORT_NATURAL | SORT_FLAG_CASE);
?>
<div class="mb-6">
    <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-brand-600 dark:text-brand-400">OPPORTUNITÉS PROFESSIONNELLES</p>
    <h1 class="text-title-md font-bold text-gray-800 dark:text-white/90">Gestion des offres</h1>
    <p class="mt-2 text-theme-sm text-gray-500 dark:text-gray-400">Les offres sont reliées à un type, puis affichées dans le catalogue public lorsqu’elles sont publiées.</p>
</div>

<div class="grid grid-cols-1 gap-6 cp-admin-offers-grid">
    <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <h2 class="text-theme-xl font-bold text-gray-800 dark:text-white/90"><?= $editingOffer ? 'Modifier l’offre' : 'Ajouter une offre' ?></h2>
        <?php if ($firstActiveType === null): ?>
            <p class="mt-4 rounded-xl bg-warning-50 p-3 text-sm text-warning-700">Activez d’abord au moins un type d’offre pour pouvoir ajouter une offre.</p>
            <a class="mt-3 inline-flex rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white" href="<?= e(route('admin/offer-types')) ?>">Gérer les types</a>
        <?php else: ?>
        <form method="post" enctype="multipart/form-data" action="<?= e(route('admin/offers')) ?>" class="mt-4 space-y-4" data-cp-validate novalidate>
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="<?= $editingOffer ? 'update' : 'create' ?>">
            <?php if ($editingOffer): ?><input type="hidden" name="offer_id" value="<?= $editingOffer->getId() ?>"><?php endif; ?>
            <div>
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-type-id">Type d’offre *</label>
                <select class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-type-id" name="type_id" data-label="Le type d’offre" data-v="required" required>
                    <option value="">-- Choisir un type actif --</option>
                    <?php foreach ($offerTypes as $type): ?>
                        <?php if ($type->getStatus() !== 'active' && (!$editingOffer || $editingOffer->getTypeId() !== $type->getId())) { continue; } ?>
                        <option value="<?= $type->getId() ?>" <?= $form['type_id'] === $type->getId() ? 'selected' : '' ?>><?= e($type->getName()) ?><?= $type->getStatus() === 'inactive' ? ' (inactif)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-title">Intitulé *</label>
                <input class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-title" name="title" value="<?= e($form['title']) ?>" maxlength="160" data-label="L’intitulé" data-v="required max" data-max="160" required>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-company">Entreprise *</label><input class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-company" name="company" value="<?= e($form['company']) ?>" maxlength="120" data-label="L’entreprise" data-v="required max" data-max="120" required></div>
                <div class="relative"><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-location">Ville *</label><div class="relative"><input class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 pr-12 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-location" name="location" value="<?= e($form['location']) ?>" maxlength="120" placeholder="Choisissez une ville ou saisissez-la" autocomplete="off" data-label="La ville" data-v="required max" data-max="120" data-city-options="<?= e(json_encode($tunisiaCities, JSON_UNESCAPED_UNICODE)) ?>" data-city-regions="<?= e(json_encode($tunisiaCityRegions, JSON_UNESCAPED_UNICODE)) ?>" aria-autocomplete="list" aria-controls="offer-city-suggestions" aria-expanded="false" required><button type="button" class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-brand-500 dark:hover:bg-gray-800" data-city-dropdown-toggle aria-label="Afficher la liste des villes" aria-expanded="false"><svg class="h-5 w-5 transition-transform" data-chevron="city" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button></div><div id="offer-city-suggestions" class="absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-xl border border-gray-200 bg-white p-1 shadow-xl dark:border-gray-700 dark:bg-gray-900" role="listbox" aria-label="Villes tunisiennes"></div><p class="mt-1 text-xs text-gray-400">Cliquez sur la flèche pour parcourir les villes, ou tapez pour filtrer. Une saisie libre est aussi acceptée.</p></div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="relative"><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-region">Région / gouvernorat</label><div class="relative"><input class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 pr-12 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-region" name="region" value="<?= e($form['region']) ?>" maxlength="100" placeholder="Choisissez ou saisissez un gouvernorat" autocomplete="off" data-region-options="<?= e(json_encode($allOfferRegions, JSON_UNESCAPED_UNICODE)) ?>" aria-autocomplete="list" aria-controls="offer-region-suggestions" aria-expanded="false"><button type="button" class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-brand-500 dark:hover:bg-gray-800" data-region-dropdown-toggle aria-label="Afficher la liste des gouvernorats" aria-expanded="false"><svg class="h-5 w-5 transition-transform" data-chevron="region" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button></div><div id="offer-region-suggestions" class="absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-xl border border-gray-200 bg-white p-1 shadow-xl dark:border-gray-700 dark:bg-gray-900" role="listbox" aria-label="Gouvernorats et régions"></div><p class="mt-1 text-xs text-gray-400">Cliquez sur la flèche pour choisir parmi les 24 gouvernorats ; vous pouvez aussi saisir une région librement.</p></div>
                <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-logo">Logo de l’entreprise (facultatif)</label><input class="sr-only peer" id="offer-logo" name="company_logo" type="file" accept="image/png,image/jpeg,image/webp" aria-describedby="offer-logo-help"><label for="offer-logo" class="group flex min-h-[92px] cursor-pointer items-center gap-3 rounded-xl border border-dashed border-gray-300 bg-gray-50 px-3 py-3 transition hover:border-brand-500 hover:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:border-gray-700 dark:bg-gray-900/60 dark:hover:bg-gray-800"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-brand-700 shadow-sm dark:bg-gray-800 dark:text-brand-300"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="min-w-0 flex-1"><strong id="offer-logo-file-name" class="block truncate text-sm font-semibold text-gray-800 dark:text-white"><?= $editingOffer && $editingOffer->getCompanyLogo() !== '' ? 'Remplacer le logo actuel' : 'Ajouter un logo' ?></strong><span class="mt-1 block text-xs text-gray-500">PNG, JPG ou WebP · 2 Mo maximum</span></span><span class="shrink-0 rounded-lg bg-brand-700 px-3 py-2 text-xs font-semibold text-white group-hover:bg-brand-800">Parcourir</span></label><p id="offer-logo-help" class="sr-only">Choisissez une image PNG, JPG ou WebP de 2 Mo maximum.</p>
                    <div id="offer-logo-preview-wrap" class="mt-2 flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900" <?= !$editingOffer || $editingOffer->getCompanyLogo() === '' ? 'hidden' : '' ?>><img id="offer-logo-preview" src="<?= $editingOffer && $editingOffer->getCompanyLogo() !== '' ? e($editingOffer->getCompanyLogo()) : '' ?>" alt="Aperçu du logo" class="h-12 w-12 rounded-xl border border-gray-200 bg-white object-contain p-1"><span id="offer-logo-preview-label" class="text-xs text-gray-500"><?= $editingOffer && $editingOffer->getCompanyLogo() !== '' ? 'Logo actuel — choisissez une image pour le remplacer.' : 'Aperçu du logo sélectionné.' ?></span></div>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-work-mode">Mode de travail *</label><select class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-work-mode" name="work_mode"><?php foreach (['Sur site','Hybride','Télétravail'] as $mode): ?><option value="<?= e($mode) ?>" <?= $form['work_mode'] === $mode ? 'selected' : '' ?>><?= e($mode) ?></option><?php endforeach; ?></select></div>
                <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-deadline">Date limite</label><input class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-deadline" name="deadline" type="date" value="<?= e($form['deadline']) ?>" data-label="La date limite" data-v="pattern" data-pattern="^\d{4}-\d{2}-\d{2}$" data-pattern-message="Date invalide."></div>
            </div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-description">Description *</label><textarea class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-description" name="description" rows="5" maxlength="3000" data-label="La description" data-v="required max" data-max="3000" required><?= e($form['description']) ?></textarea></div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-requirements">Profil et compétences recherchés</label><textarea class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-requirements" name="requirements" rows="3" maxlength="2000" data-label="Les compétences" data-v="max" data-max="2000"><?= e($form['requirements']) ?></textarea></div>
            <div><label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500" for="offer-status">Statut</label><select class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" id="offer-status" name="status"><?php foreach (['Brouillon','Publiée','Clôturée'] as $status): ?><option value="<?= e($status) ?>" <?= $form['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select><p class="mt-1 text-xs text-gray-400">Seules les offres publiées et non expirées apparaissent au public.</p></div>
            <div class="flex gap-2"><button class="flex-1 rounded-xl bg-brand-600 px-4 py-2.5 text-theme-sm font-semibold text-white hover:bg-brand-700" type="submit"><?= $editingOffer ? 'Enregistrer' : 'Ajouter l’offre' ?></button><?php if ($editingOffer): ?><a href="<?= e(route('admin/offers')) ?>" class="rounded-xl border border-gray-200 px-4 py-2.5 text-theme-sm font-semibold text-gray-600">Annuler</a><?php endif; ?></div>
        </form>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <form method="get" action="index.php" class="mb-5 grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-4 sm:grid-cols-2 xl:grid-cols-4 dark:bg-white/[0.03]">
            <input type="hidden" name="action" value="admin/offers">
            <input type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Titre, entreprise, lieu…" class="rounded-xl border border-gray-200 px-3 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            <select name="type_id" class="rounded-xl border border-gray-200 px-3 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"><option value="0">Tous les types</option><?php foreach ($offerTypes as $type): ?><option value="<?= $type->getId() ?>" <?= (int) ($filters['type_id'] ?? 0) === $type->getId() ? 'selected' : '' ?>><?= e($type->getName()) ?></option><?php endforeach; ?></select>
            <select name="region" class="rounded-xl border border-gray-200 px-3 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"><option value="">Toutes les régions</option><option value="__empty" <?= ($filters['region'] ?? '') === '__empty' ? 'selected' : '' ?>>Région non renseignée</option><?php foreach ($allOfferRegions as $region): ?><option value="<?= e($region) ?>" <?= ($filters['region'] ?? '') === $region ? 'selected' : '' ?>><?= e($region) ?></option><?php endforeach; ?></select>
            <select name="work_mode" class="rounded-xl border border-gray-200 px-3 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"><option value="">Tous les modes</option><?php foreach (['Sur site','Hybride','Télétravail'] as $mode): ?><option value="<?= e($mode) ?>" <?= ($filters['work_mode'] ?? '') === $mode ? 'selected' : '' ?>><?= e($mode) ?></option><?php endforeach; ?></select>
            <select name="status" class="rounded-xl border border-gray-200 px-3 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"><option value="">Tous les statuts</option><?php foreach (['Brouillon','Publiée','Clôturée'] as $status): ?><option value="<?= e($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select>
            <label class="text-xs text-gray-500">Date limite à partir du<input type="date" name="deadline_from" value="<?= e($filters['deadline_from'] ?? '') ?>" class="mt-1 block w-full rounded-xl border border-gray-200 px-3 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></label>
            <label class="text-xs text-gray-500">Date limite jusqu’au<input type="date" name="deadline_to" value="<?= e($filters['deadline_to'] ?? '') ?>" class="mt-1 block w-full rounded-xl border border-gray-200 px-3 py-2 text-theme-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></label>
            <div class="flex items-end gap-2"><button class="rounded-xl bg-brand-600 px-4 py-2 text-theme-sm font-semibold text-white" type="submit">Filtrer</button><a href="<?= e(route('admin/offers')) ?>" class="rounded-xl border border-gray-200 px-4 py-2 text-theme-sm font-semibold text-gray-600">Effacer</a></div>
        </form>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-theme-xl font-bold text-gray-800 dark:text-white/90">Offres enregistrées (<?= count($offers) ?>)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-theme-sm" id="offers-table">
                <thead><tr class="border-y border-gray-100 text-xs uppercase tracking-wider text-gray-400 dark:border-gray-800"><th class="py-3 pr-4">Offre</th><th class="py-3 pr-4">Entreprise / lieu / région</th><th class="py-3 pr-4">Type</th><th class="py-3 pr-4">Mode</th><th class="py-3 pr-4">Clôture</th><th class="py-3 pr-4">Statut</th><th class="py-3">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($offers as $offer): ?>
                        <tr class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                            <td class="py-4 pr-4 font-semibold text-gray-800 dark:text-white/90"><?= e($offer->getTitle()) ?></td>
                            <td class="py-4 pr-4 text-gray-600 dark:text-gray-300"><div class="flex items-center gap-3"><?php if ($offer->getCompanyLogo() !== ''): ?><img src="<?= e($offer->getCompanyLogo()) ?>" alt="Logo <?= e($offer->getCompany()) ?>" class="h-10 w-10 rounded-lg border border-gray-200 bg-white object-contain p-1"><?php else: ?><span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 font-bold text-brand-700"><?= e(mb_strtoupper(mb_substr($offer->getCompany(), 0, 1))) ?></span><?php endif; ?><span><?= e($offer->getCompany()) ?><small class="mt-1 block text-gray-400"><?= e($offer->getLocation()) ?><?= $offer->getRegion() !== '' ? ' · ' . e($offer->getRegion()) : '' ?></small></span></div></td>
                            <td class="py-4 pr-4"><span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400"><?= e($offer->getTypeName()) ?></span></td>
                            <td class="py-4 pr-4"><?= e($offer->getWorkMode()) ?></td>
                            <td class="py-4 pr-4"><?= e($offer->getDeadline() ?: '—') ?></td>
                            <td class="py-4 pr-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $offer->getStatus() === 'Publiée' ? 'bg-success-50 text-success-700' : ($offer->getStatus() === 'Clôturée' ? 'bg-gray-100 text-gray-600' : 'bg-warning-50 text-warning-700') ?>"><?= e($offer->getStatus()) ?></span></td>
                            <td class="py-4"><div class="flex gap-2">
                                <a href="<?= e(route('admin/offers', ['edit' => $offer->getId()])) ?>" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Modifier</a>
                                <form method="post" action="<?= e(route('admin/offers')) ?>" class="js-confirm-delete" data-label="<?= e($offer->getTitle()) ?>">
                                    <?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="offer_id" value="<?= $offer->getId() ?>">
                                    <button type="submit" class="rounded-lg bg-error-50 px-3 py-1.5 text-xs font-semibold text-error-700">Supprimer</button>
                                </form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
