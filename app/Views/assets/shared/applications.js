/**
 * CareerPulse : aides de saisie du module Candidatures (frontoffice + backoffice).
 *  - form[data-confirm="..."]   demande une confirmation avant l'envoi (retrait, suppression)
 *  - input[data-cv-input]       contrôle immédiat du CV : PDF et 2 Mo maximum
 * Le PHP revérifie tout : ce script ne remplace jamais la validation serveur.
 */
document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    const MAX_BYTES = 2 * 1024 * 1024;
    document.querySelectorAll('input[data-cv-input]').forEach((input) => {
        const box = document.createElement('span');
        box.className = 'cp-error';
        box.setAttribute('aria-live', 'polite');
        input.insertAdjacentElement('afterend', box);

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            let message = '';
            if (file) {
                const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
                if (!isPdf) message = 'Le CV doit être un fichier PDF.';
                else if (file.size > MAX_BYTES) message = 'Le CV doit faire 2 Mo maximum.';
            }
            if (message !== '') input.value = '';
            box.textContent = message;
            input.classList.toggle('is-invalid', message !== '');
        });
    });
});
