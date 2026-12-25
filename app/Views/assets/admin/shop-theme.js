document.querySelectorAll('.st-config-form').forEach(form => {
    const preview=form.querySelector('.st-preview-stage');
    const update=()=>{
        const chosen=form.querySelector('[name=theme_key]:checked');
        const swatch=chosen?.closest('.st-swatch');
        preview.style.setProperty('--a',swatch?.style.getPropertyValue('--a') || '#201b35');
        preview.style.setProperty('--b',swatch?.style.getPropertyValue('--b') || form.elements.primary_color.value);
        preview.style.setProperty('--c',swatch?.style.getPropertyValue('--c') || form.elements.accent_color.value);
    };
    form.addEventListener('input',e=>{
        if(e.target.type==='color') form.querySelector('[value=custom]').checked=true;
        update();
    });
    form.addEventListener('change',update);update();
});
