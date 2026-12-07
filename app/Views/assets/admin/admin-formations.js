document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('admin-course-search');
    const table = document.getElementById('admin-courses-table');

    if (searchInput && table) {
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        searchInput.addEventListener('input', (event) => {
            const term = event.target.value.trim().toLowerCase();
            rows.forEach((row) => {
                const match = row.textContent.toLowerCase().includes(term);
                row.style.display = match ? '' : 'none';
            });
        });
    }

    const logoInput = document.getElementById('course-logo');
    const logoPreview = document.getElementById('course-logo-preview');
    const logoWrap = document.getElementById('course-logo-preview-wrap');
    const logoLabel = document.getElementById('course-logo-preview-label');
    const logoName = document.getElementById('course-logo-file-name');
    const removeLogo = document.getElementById('course-remove-logo');

    if (logoInput && logoPreview && logoWrap) {
        logoInput.addEventListener('change', () => {
            const file = logoInput.files && logoInput.files[0];
            if (!file) return;
            if (removeLogo) removeLogo.checked = false;
            logoPreview.src = URL.createObjectURL(file);
            logoWrap.hidden = false;
            if (logoLabel) logoLabel.textContent = 'Aperçu du logo sélectionné.';
            if (logoName) logoName.textContent = file.name;
        });
    }
    if (removeLogo && logoInput && logoLabel) {
        removeLogo.addEventListener('change', () => {
            if (removeLogo.checked) logoInput.value = '';
            logoLabel.textContent = removeLogo.checked
                ? 'Le logo sera retiré lorsque vous enregistrerez la formation.'
                : 'Logo actuel — choisissez une image pour le remplacer.';
        });
    }

    document.querySelectorAll('.js-confirm-delete').forEach((form) => {
        form.addEventListener('submit', function (event) {
            const label = this.dataset.label || 'cet élément';
            if (!window.confirm(`Confirmer la suppression de « ${label} » ?`)) {
                event.preventDefault();
            }
        });
    });
});
