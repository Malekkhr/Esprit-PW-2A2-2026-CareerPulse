// Aperçu du formulaire de création de badge.
document.querySelectorAll('.gs-badge-form').forEach(setupGamificationBadgeForm);

function setupGamificationBadgeForm(form) {
    const criteria = form.querySelector('[name="criteria_type"]');
    const threshold = form.querySelector('[name="criteria_value"]');
    const previewImage = form.querySelector('.gs-badge-preview');
    const previewName = form.querySelector('.gs-preview-name');
    const previewRarity = form.querySelector('.gs-preview-rarity');

    function updateCriteriaField() {
        const isManualBadge = criteria.value === 'manual';
        threshold.disabled = isManualBadge;
        threshold.required = !isManualBadge;
    }

    function updateBadgePreview() {
        const symbol = form.querySelector('[name="badge_symbol"]:checked')?.value;
        const color = form.querySelector('[name="badge_color"]:checked')?.value;

        if (symbol && color) {
            previewImage.src = `app/Views/assets/front/img/badges/badge-studio-${symbol}-${color}.svg`;
        }

        previewName.textContent = form.elements.badge_name.value.trim() || 'Nouveau badge';

        const rarity = form.elements.rarity;
        previewRarity.textContent = rarity.options[rarity.selectedIndex].text;
    }

    criteria.addEventListener('change', updateCriteriaField);
    form.addEventListener('input', updateBadgePreview);
    form.addEventListener('change', updateBadgePreview);

    updateCriteriaField();
    updateBadgePreview();
}

// Aperçu du formulaire de création d'un article de boutique.
document.querySelectorAll('.cp-shop-form').forEach(setupGamificationShopForm);

function setupGamificationShopForm(form) {
    const preview = form.querySelector('.cp-shop-live-preview');
    const avatarField = form.querySelector('.cp-shop-avatar-field');
    const frameField = form.querySelector('.cp-shop-frame-field');

    function updateShopPreview() {
        const type = form.querySelector('[name="item_type"]')?.value;
        const avatar = form.querySelector('[name="asset"]:checked')?.value;
        const frame = form.querySelector('[name="frame_style"]:checked')?.value;

        if (!preview) {
            return;
        }

        preview.className = 'cp-shop-live-preview';
        if (type === 'frame') {
            preview.classList.add(`cp-shop-live-preview--${frame}`);
        }

        const image = preview.querySelector('img');
        const name = preview.querySelector('strong');
        image.src = `app/Views/assets/front/img/shop/${type === 'avatar' ? avatar : 'avatar-default.svg'}`;
        name.textContent = form.elements.name.value || 'Nouvel article';

        avatarField.hidden = type !== 'avatar';
        frameField.hidden = type !== 'frame';
    }

    form.addEventListener('input', updateShopPreview);
    form.addEventListener('change', updateShopPreview);
    updateShopPreview();
}
