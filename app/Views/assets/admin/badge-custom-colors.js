document.querySelectorAll('.gs-badge-form').forEach(form => {
    const preview = form.querySelector('.gs-badge-preview');
    const mix = (hex, target, amount) => '#' + [1,3,5].map(i => {
        const n = parseInt(hex.slice(i,i+2),16);
        return Math.round(n + (target-n)*amount/100).toString(16).padStart(2,'0');
    }).join('');
    let revision = 0;
    const update = async () => {
        const current = ++revision;
        if (form.elements.keep_icon?.checked || !form.elements.custom_colors.checked) return;
        const symbol = form.querySelector('[name=badge_symbol]:checked').value;
        const main = form.elements.badge_main.value, accent = form.elements.badge_accent.value;
        try {
            const response = await fetch(`app/Views/assets/front/img/badges/badge-studio-${symbol}-violet.svg`);
            if (!response.ok) return;
            let svg = await response.text();
            const colors = [mix(main,255,55),main,mix(main,0,48),accent,accent];
            ['#e0aaff','#9455ed','#4c2685','#24304e','#e9b952'].forEach((color,i) => { svg=svg.split(color).join(colors[i]); });
            if (current === revision && form.elements.custom_colors.checked) preview.src='data:image/svg+xml;charset=utf-8,'+encodeURIComponent(svg);
        } catch (_) { /* L’aperçu prédéfini reste disponible. */ }
    };
    form.addEventListener('input',update);
    form.addEventListener('change',update);
    update();
});
