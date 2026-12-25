// Branche les filtres de badges et les outils de la boutique.
document.querySelectorAll('[data-gx-badges]').forEach(setupGamificationBadgeFilter);
document.querySelectorAll('[data-gx-shop]').forEach(setupGamificationShop);

function setupGamificationBadgeFilter(bar) {
    bar.addEventListener('click', event => {
        const button = event.target.closest('button[data-filter]');
        if (!button) {
            return;
        }

        const badgeList = bar.parentElement;
        bar.querySelectorAll('button').forEach(item => {
            item.setAttribute('aria-pressed', String(item === button));
        });

        badgeList.querySelectorAll('[data-gx-badge]').forEach(card => {
            const matchesFilter = button.dataset.filter === 'all'
                || card.dataset.gxBadge === button.dataset.filter;
            card.hidden = !matchesFilter;
        });
    });
}

function setupGamificationShop(tools) {
    const search = tools.querySelector('input');
    const filter = tools.querySelector('select');
    const panel = tools.closest('.cp-dashboard-gamification');

    if (!search || !filter || !panel) {
        return;
    }

    const cards = [...panel.querySelectorAll('[data-gx-item]')];
    const dialog = document.createElement('dialog');
    dialog.className = 'gx-dialog';
    panel.append(dialog);

    function cardMatchesFilter(card) {
        const searchText = search.value.trim().toLocaleLowerCase();
        const itemName = card.dataset.name.toLocaleLowerCase();
        const selectedFilter = filter.value;

        if (!itemName.includes(searchText)) {
            return false;
        }
        if (selectedFilter === 'all') {
            return true;
        }
        if (selectedFilter === 'owned') {
            return card.dataset.owned === '1';
        }
        if (selectedFilter === 'affordable') {
            return card.dataset.affordable === '1';
        }

        return card.dataset.rarity === selectedFilter;
    }

    function updateShopResults() {
        let visibleCount = 0;

        cards.forEach(card => {
            card.hidden = !cardMatchesFilter(card);
            if (!card.hidden) {
                visibleCount++;
            }
        });

        panel.querySelectorAll('.cp-shop-section').forEach(section => {
            const hasVisibleItem = section.querySelector('[data-gx-item]:not([hidden])');
            section.hidden = !hasVisibleItem;
        });

        tools.querySelector('.gx-result').textContent = `${visibleCount} article(s)`;
    }

    function showItemPreview(card) {
        dialog.replaceChildren();

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'gx-close';
        closeButton.textContent = '×';
        closeButton.setAttribute('aria-label', 'Fermer');
        closeButton.addEventListener('click', () => dialog.close());

        const picture = card.querySelector('.cp-shop-preview').cloneNode(true);
        picture.querySelectorAll('button').forEach(button => button.remove());

        const title = card.querySelector('h5').cloneNode(true);
        title.id = 'gx-dialog-title';
        const description = card.querySelector('p').cloneNode(true);
        const purchaseForm = card.querySelector('form').cloneNode(true);

        dialog.setAttribute('aria-labelledby', 'gx-dialog-title');
        dialog.append(closeButton, picture, title, description, purchaseForm);
        dialog.showModal();
    }

    function addPreviewButton(card) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'gx-preview-button';
        button.textContent = '⤢ Aperçu';
        button.addEventListener('click', () => showItemPreview(card));
        card.querySelector('.cp-shop-preview').append(button);
    }

    cards.forEach(addPreviewButton);
    dialog.addEventListener('click', event => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    search.addEventListener('input', updateShopResults);
    filter.addEventListener('change', updateShopResults);
    updateShopResults();
}
