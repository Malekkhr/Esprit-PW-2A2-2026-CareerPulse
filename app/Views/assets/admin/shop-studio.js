document.querySelectorAll('.cp-shop-form').forEach(form => {
    const type = form.elements.item_type;
    const asset = form.elements.asset;
    const style = form.elements.frame_style;
    const preview = form.querySelector('.cp-shop-live-preview');
    if (!type || !asset || !style || !preview) return;
    const update = () => {
        const isAvatar = type.value === 'avatar';
        preview.className = 'cp-shop-live-preview ' + (isAvatar ? '' : 'cp-shop-live-preview--' + style.value);
        preview.querySelector('img').src = 'app/Views/assets/front/img/shop/' + (isAvatar ? asset.value : 'avatar-default.svg');
        preview.querySelector('strong').textContent = form.elements.name.value || 'Nouvel article';
        form.querySelector('.cp-shop-avatar-field').hidden = !isAvatar;
        form.querySelector('.cp-shop-frame-field').hidden = isAvatar;
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
});
