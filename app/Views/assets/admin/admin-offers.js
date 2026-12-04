document.addEventListener('DOMContentLoaded', () => {
    const normalize = (value) => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr');
    const cityInput = document.querySelector('#offer-location');
    const regionInput = document.querySelector('#offer-region');
    const cityMenu = document.querySelector('#offer-city-suggestions');
    const regionMenu = document.querySelector('#offer-region-suggestions');
    const cityToggle = document.querySelector('[data-city-dropdown-toggle]');
    const regionToggle = document.querySelector('[data-region-dropdown-toggle]');

    if (cityInput && cityMenu) {
        let cities = [];
        let cityRegions = {};
        try {
            cities = JSON.parse(cityInput.dataset.cityOptions || '[]');
            const grouped = JSON.parse(cityInput.dataset.cityRegions || '{}');
            Object.entries(grouped).forEach(([region, names]) => names.forEach((name) => { cityRegions[normalize(name)] = region; }));
        } catch (_) { /* Le formulaire reste utilisable en saisie libre. */ }

        const hideCities = () => {
            cityMenu.hidden = true;
            cityInput.setAttribute('aria-expanded', 'false');
            cityToggle?.setAttribute('aria-expanded', 'false');
        };
        const chooseCity = (city) => {
            cityInput.value = city;
            const region = cityRegions[normalize(city)];
            if (regionInput && region) {
                regionInput.value = region;
                regionInput.dataset.autofilled = 'true';
            } else if (regionInput?.dataset.autofilled === 'true') {
                regionInput.value = '';
                delete regionInput.dataset.autofilled;
            }
            cityInput.dispatchEvent(new Event('change', { bubbles: true }));
            hideCities();
        };
        const renderCities = (showAll = false) => {
            const query = normalize(cityInput.value.trim());
            const matches = query && !showAll
                ? cities.filter((city) => normalize(city).startsWith(query))
                : cities;
            cityMenu.replaceChildren();
            matches.forEach((city) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'cp-offer-suggestions__option';
                option.setAttribute('role', 'option');
                option.textContent = city;
                option.addEventListener('mousedown', (event) => event.preventDefault());
                option.addEventListener('click', () => chooseCity(city));
                cityMenu.append(option);
            });
            cityMenu.hidden = matches.length === 0;
            cityInput.setAttribute('aria-expanded', String(matches.length > 0));
            cityToggle?.setAttribute('aria-expanded', String(matches.length > 0));
        };
        cityInput.addEventListener('focus', () => renderCities(true));
        cityInput.addEventListener('click', () => renderCities(true));
        cityInput.addEventListener('input', () => renderCities());
        cityToggle?.addEventListener('mousedown', (event) => event.preventDefault());
        cityToggle?.addEventListener('click', () => {
            if (cityMenu.hidden) { cityInput.focus(); renderCities(true); }
            else hideCities();
        });
        cityInput.addEventListener('change', () => {
            const region = cityRegions[normalize(cityInput.value.trim())];
            if (regionInput && region) {
                regionInput.value = region;
                regionInput.dataset.autofilled = 'true';
            } else if (regionInput?.dataset.autofilled === 'true') {
                regionInput.value = '';
                delete regionInput.dataset.autofilled;
            }
        });
        document.addEventListener('click', (event) => {
            if (!cityMenu.contains(event.target) && event.target !== cityInput && !cityToggle?.contains(event.target)) hideCities();
        });
    }

    if (regionInput && regionMenu) {
        let regions = [];
        try { regions = JSON.parse(regionInput.dataset.regionOptions || '[]'); } catch (_) { /* saisie libre autorisée */ }
        const hideRegions = () => {
            regionMenu.hidden = true;
            regionInput.setAttribute('aria-expanded', 'false');
            regionToggle?.setAttribute('aria-expanded', 'false');
        };
        const renderRegions = (showAll = false) => {
            const query = normalize(regionInput.value.trim());
            const matches = query && !showAll
                ? regions.filter((region) => normalize(region).startsWith(query))
                : regions;
            regionMenu.replaceChildren();
            matches.forEach((region) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'cp-offer-suggestions__option';
                option.setAttribute('role', 'option');
                option.textContent = region;
                option.addEventListener('mousedown', (event) => event.preventDefault());
                option.addEventListener('click', () => {
                    regionInput.value = region;
                    regionInput.dispatchEvent(new Event('change', { bubbles: true }));
                    hideRegions();
                });
                regionMenu.append(option);
            });
            regionMenu.hidden = matches.length === 0;
            regionInput.setAttribute('aria-expanded', String(matches.length > 0));
            regionToggle?.setAttribute('aria-expanded', String(matches.length > 0));
        };
        regionInput.addEventListener('focus', () => renderRegions(true));
        regionInput.addEventListener('click', () => renderRegions(true));
        regionInput.addEventListener('input', () => renderRegions());
        regionToggle?.addEventListener('mousedown', (event) => event.preventDefault());
        regionToggle?.addEventListener('click', () => {
            if (regionMenu.hidden) { regionInput.focus(); renderRegions(true); }
            else hideRegions();
        });
        document.addEventListener('click', (event) => {
            if (!regionMenu.contains(event.target) && event.target !== regionInput && !regionToggle?.contains(event.target)) hideRegions();
        });
    }

    const logoInput = document.querySelector('#offer-logo');
    const logoPreview = document.querySelector('#offer-logo-preview');
    const logoPreviewWrap = document.querySelector('#offer-logo-preview-wrap');
    const logoPreviewLabel = document.querySelector('#offer-logo-preview-label');
    const logoFileName = document.querySelector('#offer-logo-file-name');
    const removeLogoInput = document.querySelector('#offer-remove-logo');
    let previewUrl = null;
    if (logoInput && logoPreview && logoPreviewWrap) {
        logoInput.addEventListener('change', () => {
            const file = logoInput.files?.[0];
            if (!file) return;
            if (removeLogoInput) removeLogoInput.checked = false;
            logoPreviewWrap.classList.remove('is-removing');
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            logoPreview.src = previewUrl;
            logoPreviewWrap.hidden = false;
            if (logoPreviewLabel) logoPreviewLabel.textContent = 'Aperçu du logo sélectionné.';
            if (logoFileName) logoFileName.textContent = file.name;
        });
    }
    removeLogoInput?.addEventListener('change', () => {
        if (!logoPreview || !logoPreviewWrap) return;
        if (removeLogoInput.checked && logoInput) {
            logoInput.value = '';
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            logoPreview.src = logoPreview.dataset.savedLogo === '1' ? logoPreview.getAttribute('src') : '';
            if (logoFileName) logoFileName.textContent = 'Remplacer le logo actuel';
        }
        logoPreviewWrap.classList.toggle('is-removing', removeLogoInput.checked);
        if (logoPreviewLabel) {
            logoPreviewLabel.textContent = removeLogoInput.checked
                ? 'Le logo sera retiré lorsque vous enregistrerez l’offre.'
                : 'Logo actuel — choisissez une image pour le remplacer.';
        }
    });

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
