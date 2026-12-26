// Aperçu du formulaire de création de badge.
document.querySelectorAll('.gs-badge-form').forEach(setupGamificationBadgeForm);

function setupGamificationBadgeForm(form) {
    const nameInput = form.elements.badge_name;
    const nameError = form.querySelector('#gm-badge-name-error');
    const criteria = form.querySelector('[name="criteria_type"]');
    const threshold = form.querySelector('[name="criteria_value"]');
    const previewImage = form.querySelector('.gs-badge-preview');
    const previewName = form.querySelector('.gs-preview-name');
    const previewRarity = form.querySelector('.gs-preview-rarity');

    function getBadgeNameError() {
        const name = nameInput.value.trim();
        const length = Array.from(name).length;
        if (length < 3 || length > 80) {
            return 'Le nom doit contenir entre 3 et 80 caractères.';
        }
        if (!/^[\p{L}\p{N}](?:[\p{L}\p{N}\p{M} '’&-]*[\p{L}\p{N}\p{M}])?$/u.test(name)) {
            return 'Utilise des lettres, chiffres, espaces, tirets, apostrophes ou &. Commence et termine par une lettre ou un chiffre.';
        }
        if (!/\p{L}/u.test(name) || (name.match(/[\p{L}\p{N}]/gu) || []).length < 2) {
            return 'Ajoute un nom complet avec au moins 2 lettres ou chiffres et au moins une lettre.';
        }
        if (/(\p{L})\1{3}|(\p{L}{2,4})\2{2}/iu.test(name)) {
            return 'Évite les lettres ou groupes de lettres répétés comme ghghgh ou aaaa.';
        }
        return '';
    }

    function validateBadgeName(showMessage) {
        const error = getBadgeNameError();
        nameInput.setCustomValidity(error);
        if (showMessage) {
            nameError.textContent = error;
        }
    }

    nameInput.addEventListener('input', () => validateBadgeName(true));
    nameInput.addEventListener('blur', () => validateBadgeName(true));
    nameInput.addEventListener('invalid', () => validateBadgeName(true));
    validateBadgeName(false);

    function updateCriteriaField() {
        const isManualBadge = criteria.value === 'manual';
        threshold.disabled = isManualBadge;
        threshold.required = !isManualBadge;
    }

    function updateBadgePreview() {
        const symbol = form.querySelector('[name="badge_symbol"]:checked')?.value;
        const color = form.querySelector('[name="badge_color"]:checked')?.value;

        if (form.elements.keep_icon?.checked && previewImage.dataset.originalSrc) {
            previewImage.src = previewImage.dataset.originalSrc;
        } else if (symbol && color) {
            previewImage.src = `app/Views/assets/front/img/badges/badge-studio-${symbol}-${color}.svg`;
        }

        previewName.textContent = form.elements.badge_name.value.trim() || 'Nouveau badge';

        const rarity = form.elements.rarity;
        previewRarity.textContent = rarity.options[rarity.selectedIndex].text;
    }

    criteria.addEventListener('change', updateCriteriaField);
    function onBadgeChange(event) {
        if (['badge_symbol', 'badge_color', 'custom_colors', 'badge_main', 'badge_accent'].includes(event.target.name)
            && form.elements.keep_icon) {
            form.elements.keep_icon.checked = false;
        }
        updateBadgePreview();
    }
    form.addEventListener('input', onBadgeChange);
    form.addEventListener('change', onBadgeChange);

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
