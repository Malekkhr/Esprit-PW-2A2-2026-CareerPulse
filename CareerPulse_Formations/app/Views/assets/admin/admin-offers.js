document.addEventListener('DOMContentLoaded', () => {
    const logoInput = document.querySelector('#offer-logo');
    const logoPreview = document.querySelector('#offer-logo-preview');
    const logoPreviewWrap = document.querySelector('#offer-logo-preview-wrap');
    const logoPreviewLabel = document.querySelector('#offer-logo-preview-label');
    const logoFileName = document.querySelector('#offer-logo-file-name');
    let previewUrl = null;
    if (logoInput && logoPreview && logoPreviewWrap) {
        logoInput.addEventListener('change', () => {
            const file = logoInput.files?.[0];
            if (!file) return;
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            logoPreview.src = previewUrl;
            logoPreviewWrap.hidden = false;
            if (logoPreviewLabel) logoPreviewLabel.textContent = 'Aperçu du logo sélectionné.';
            if (logoFileName) logoFileName.textContent = file.name;
        });
    }

    document.querySelectorAll('[data-table-search]').forEach((input) => {
        const table = document.querySelector(input.dataset.tableSearch || '');
        if (!table) return;
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        input.addEventListener('input', () => {
            const term = input.value.trim().toLocaleLowerCase('fr');
            rows.forEach((row) => {
                row.hidden = !row.textContent.toLocaleLowerCase('fr').includes(term);
            });
        });
    });
});
