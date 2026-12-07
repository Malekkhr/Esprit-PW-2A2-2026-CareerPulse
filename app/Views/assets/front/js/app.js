document.addEventListener('DOMContentLoaded', () => {
    const normalizeText = (value) => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr');

    // Suggestions de villes tunisiennes, recherchées sans tenir compte des accents.
    const cityInput = document.getElementById('offer-location');
    const citySuggestions = document.getElementById('offer-city-suggestions');
    const cityDropdownToggle = document.querySelector('[data-city-dropdown-toggle]');
    const regionInput = document.getElementById('offer-region');
    const regionDropdownToggle = document.querySelector('[data-region-dropdown-toggle]');
    if (cityInput && citySuggestions) {
        let cities = [];
        let regionByCity = {};
        try {
            cities = JSON.parse(cityInput.dataset.cityOptions || '[]');
            const grouped = JSON.parse(cityInput.dataset.cityRegions || '{}');
            Object.entries(grouped).forEach(([region, names]) => names.forEach((name) => { regionByCity[normalizeText(name)] = region; }));
        } catch (_) { cities = []; }

        const closeCities = () => {
            citySuggestions.classList.add('hidden');
            cityInput.setAttribute('aria-expanded', 'false');
            if (cityDropdownToggle) cityDropdownToggle.setAttribute('aria-expanded', 'false');
            const chevron = cityDropdownToggle?.querySelector('[data-chevron="city"]');
            if (chevron) chevron.classList.remove('rotate-180');
        };
        const chooseCity = (city) => {
            cityInput.value = city;
            const matchedRegion = regionByCity[normalizeText(city)];
            if (regionInput && matchedRegion) {
                regionInput.value = matchedRegion;
                regionInput.dataset.autofilled = 'true';
            } else if (regionInput && regionInput.dataset.autofilled === 'true') {
                regionInput.value = '';
                delete regionInput.dataset.autofilled;
            }
            cityInput.dispatchEvent(new Event('change', { bubbles: true }));
            closeCities();
        };
        const renderCities = () => {
            const query = normalizeText(cityInput.value.trim());
            citySuggestions.replaceChildren();
            if (!query) { closeCities(); return; }
            const matches = (query === '' ? cities : cities.filter((city) => normalizeText(city).startsWith(query)));
            matches.forEach((city) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'block w-full rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 focus:bg-gray-100 dark:text-gray-100 dark:hover:bg-gray-800';
                option.setAttribute('role', 'option');
                option.textContent = city;
                option.addEventListener('mousedown', (event) => event.preventDefault());
                option.addEventListener('click', () => chooseCity(city));
                citySuggestions.append(option);
            });
            citySuggestions.classList.toggle('hidden', matches.length === 0);
            cityInput.setAttribute('aria-expanded', String(matches.length > 0));
            if (cityDropdownToggle) cityDropdownToggle.setAttribute('aria-expanded', String(matches.length > 0));
            const chevron = cityDropdownToggle?.querySelector('[data-chevron="city"]');
            if (chevron) chevron.classList.toggle('rotate-180', matches.length > 0);
        };
        cityInput.addEventListener('input', renderCities);
        cityInput.addEventListener('focus', renderCities);
        if (cityDropdownToggle) {
            cityDropdownToggle.addEventListener('mousedown', (event) => event.preventDefault());
            cityDropdownToggle.addEventListener('click', () => {
                if (cityInput.getAttribute('aria-expanded') === 'true') closeCities();
                else { cityInput.focus(); renderCities(); }
            });
        }
        cityInput.addEventListener('change', () => {
            const matchedRegion = regionByCity[normalizeText(cityInput.value.trim())];
            if (regionInput && matchedRegion) {
                regionInput.value = matchedRegion;
                regionInput.dataset.autofilled = 'true';
            } else if (regionInput && regionInput.dataset.autofilled === 'true') {
                regionInput.value = '';
                delete regionInput.dataset.autofilled;
            }
        });
        document.addEventListener('click', (event) => {
            if (!citySuggestions.contains(event.target) && event.target !== cityInput && !cityDropdownToggle?.contains(event.target)) closeCities();
        });
    }

    // Même comportement pour les gouvernorats : liste parcourable et saisie libre.
    const regionSuggestions = document.getElementById('offer-region-suggestions');
    if (regionInput && regionSuggestions) {
        let regions = [];
        try { regions = JSON.parse(regionInput.dataset.regionOptions || '[]'); } catch (_) { regions = []; }
        const closeRegions = () => {
            regionSuggestions.classList.add('hidden');
            regionInput.setAttribute('aria-expanded', 'false');
            if (regionDropdownToggle) regionDropdownToggle.setAttribute('aria-expanded', 'false');
            const chevron = regionDropdownToggle?.querySelector('[data-chevron="region"]');
            if (chevron) chevron.classList.remove('rotate-180');
        };
        const renderRegions = () => {
            const query = normalizeText(regionInput.value.trim());
            const matches = query ? regions.filter((region) => normalizeText(region).startsWith(query)) : regions;
            regionSuggestions.replaceChildren();
            matches.forEach((region) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'block w-full rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 focus:bg-gray-100 dark:text-gray-100 dark:hover:bg-gray-800';
                option.setAttribute('role', 'option');
                option.textContent = region;
                option.addEventListener('mousedown', (event) => event.preventDefault());
                option.addEventListener('click', () => {
                    regionInput.value = region;
                    regionInput.dispatchEvent(new Event('change', { bubbles: true }));
                    closeRegions();
                });
                regionSuggestions.append(option);
            });
            regionSuggestions.classList.toggle('hidden', matches.length === 0);
            regionInput.setAttribute('aria-expanded', String(matches.length > 0));
            if (regionDropdownToggle) regionDropdownToggle.setAttribute('aria-expanded', String(matches.length > 0));
            const chevron = regionDropdownToggle?.querySelector('[data-chevron="region"]');
            if (chevron) chevron.classList.toggle('rotate-180', matches.length > 0);
        };
        regionInput.addEventListener('focus', renderRegions);
        regionInput.addEventListener('input', renderRegions);
        if (regionDropdownToggle) {
            regionDropdownToggle.addEventListener('mousedown', (event) => event.preventDefault());
            regionDropdownToggle.addEventListener('click', () => {
                if (regionInput.getAttribute('aria-expanded') === 'true') closeRegions();
                else { regionInput.focus(); renderRegions(); }
            });
        }
        document.addEventListener('click', (event) => {
            if (!regionSuggestions.contains(event.target) && event.target !== regionInput && !regionDropdownToggle?.contains(event.target)) closeRegions();
        });
    }

    // Afficher/masquer les mots de passe sans modifier leur valeur.
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Masquer' : 'Afficher';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', `${reveal ? 'Masquer' : 'Afficher'} ${input.id === 'password' ? 'le mot de passe' : 'la confirmation du mot de passe'}`);
        });
    });

    // Confirmation explicite avant de masquer un type qui a des offres publiées.
    const offerTypeStatus = document.getElementById('offer-type-status');
    if (offerTypeStatus) {
        offerTypeStatus.addEventListener('change', () => {
            const count = Number(offerTypeStatus.dataset.publishedOffers || 0);
            if (offerTypeStatus.value === 'inactive' && offerTypeStatus.dataset.currentStatus === 'active' && count > 0) {
                const confirmed = window.confirm(`Ce type a ${count} offre(s) publiée(s). Les visiteurs ne les verront plus si vous le désactivez. Continuer ?`);
                if (!confirmed) offerTypeStatus.value = 'active';
            }
        });
    }
    // Validation côté navigateur des formulaires qui portent data-cp-validate.
    // Le contrôleur PHP répète les mêmes contrôles : le JavaScript ne remplace
    // jamais la validation serveur, car il peut être désactivé ou contourné.
    document.querySelectorAll('form[data-cp-validate]').forEach((form) => {
        const fields = Array.from(form.querySelectorAll('input, textarea, select'))
            .filter((field) => field.name && field.type !== 'hidden' && field.type !== 'submit');

        const validateField = (field) => {
            const rules = (field.dataset.v || '').split(/\s+/).filter(Boolean);
            const value = field.value.trim();
            const conditionalSelectors = (field.dataset.requiredIf || '')
                .split(',').map((selector) => selector.trim()).filter(Boolean);
            const conditionIsActive = conditionalSelectors.some((selector) => {
                const other = form.querySelector(selector);
                return other && other.value !== '';
            });
            const isRequired = field.required || rules.includes('required') || conditionIsActive;
            let message = '';

            if (isRequired && value === '') {
                message = `${field.dataset.label || 'Ce champ'} est obligatoire.`;
            } else if (value !== '' && rules.includes('username') && !/^[a-zA-Z0-9_-]{3,50}$/.test(value)) {
                message = 'Le nom doit contenir 3 à 50 caractères (lettres, chiffres, _ ou -).';
            } else if (value !== '' && (rules.includes('email') || field.type === 'email')
                && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
                message = 'Saisissez une adresse e-mail valide.';
            } else if (value !== '' && rules.includes('max') && value.length > Number(field.dataset.max || field.maxLength)) {
                message = `${field.dataset.label || 'Ce champ'} est trop long (maximum ${field.dataset.max || field.maxLength} caractères).`;
            } else if (value !== '' && rules.includes('password')
                && (value.length < 8 || value.length > 72 || !/[A-Za-z]/.test(value) || !/\d/.test(value))) {
                message = 'Le mot de passe doit contenir 8 à 72 caractères, une lettre et un chiffre.';
            } else if (value !== '' && rules.includes('match')) {
                const other = form.querySelector(field.dataset.match || '');
                if (other && value !== other.value) message = 'Les deux mots de passe ne correspondent pas.';
            }

            field.setCustomValidity(message);
            field.setAttribute('aria-invalid', String(message !== ''));
            return message === '';
        };

        fields.forEach((field) => {
            field.addEventListener('input', () => {
                validateField(field);
                // Réévalue les champs dépendants (ex. les trois champs mot de passe).
                fields.filter((candidate) => candidate.dataset.requiredIf || candidate.dataset.match)
                    .forEach(validateField);
            });
            field.addEventListener('blur', () => validateField(field));
        });

        form.addEventListener('submit', (event) => {
            const valid = fields.map(validateField).every(Boolean);
            if (!valid) {
                event.preventDefault();
                form.reportValidity();
            }
        });
    });

    const spinner = document.getElementById('cp-spinner');
    if (spinner) {
        window.setTimeout(() => spinner.classList.add('is-hidden'), 220);
    }

    const toggle = document.querySelector('[data-cp-toggle="nav"]');
    const menu = document.getElementById('navbarCollapse');
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            menu.classList.toggle('is-open', !expanded);
        });
    }

    document.querySelectorAll('form[data-cp-token-activation]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.cpSubmitting === 'true') return;
            event.preventDefault();
            form.dataset.cpSubmitting = 'true';
            form.classList.add('is-activating');
            form.setAttribute('aria-busy', 'true');
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;
            const delay = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 500;
            window.setTimeout(() => form.submit(), delay);
        });
    });

    const searchInput = document.getElementById('course-search');
    const categorySelect = document.getElementById('course-category-filter');
    const levelSelect = document.getElementById('course-level-filter');
    const pillsContainer = document.getElementById('category-pills');
    const cards = Array.from(document.querySelectorAll('.cp-course-wrapper'));
    const counter = document.getElementById('courses-counter');
    const emptyMsg = document.getElementById('no-courses-msg');
    const resetBtn = document.getElementById('reset-filters-btn');
    const onlyAccessible = document.getElementById('only-accessible'); // présent seulement pour un étudiant ayant passé le quiz

    if (cards.length > 0 && searchInput && categorySelect && levelSelect) {
        const updatePills = (selectedCategory) => {
            if (!pillsContainer) return;
            pillsContainer.querySelectorAll('button').forEach((btn) => {
                const active = btn.dataset.cat === selectedCategory;
                btn.classList.toggle('is-active', active);
            });
        };

        const filterCourses = () => {
            const query = searchInput.value.trim().toLowerCase();
            const cat = categorySelect.value.trim().toLowerCase();
            const lvl = levelSelect.value.trim().toLowerCase();

            const visibleCards = cards.filter((card) => {
                const matchTitle = query === '' || (card.dataset.title || '').includes(query);
                const matchCat = cat === '' || (card.dataset.category || '') === cat;
                const matchLvl = lvl === '' || (card.dataset.level || '') === lvl;
                const matchAccess = !onlyAccessible || !onlyAccessible.checked || card.dataset.locked !== '1';
                const isVisible = matchTitle && matchCat && matchLvl && matchAccess;
                card.classList.toggle('cp-hidden', !isVisible);
                return isVisible;
            });

            if (counter) {
                counter.textContent = `${visibleCards.length} formation(s) affichée(s)`;
            }
            if (emptyMsg) {
                emptyMsg.classList.toggle('cp-hidden', visibleCards.length > 0);
            }
            updatePills(cat);
        };

        searchInput.addEventListener('input', filterCourses);
        categorySelect.addEventListener('change', filterCourses);
        levelSelect.addEventListener('change', filterCourses);
        if (onlyAccessible) onlyAccessible.addEventListener('change', filterCourses);

        if (pillsContainer) {
            pillsContainer.addEventListener('click', (event) => {
                const btn = event.target.closest('button[data-cat]');
                if (!btn) return;
                categorySelect.value = btn.dataset.cat;
                filterCourses();
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                searchInput.value = '';
                categorySelect.value = '';
                levelSelect.value = '';
                if (onlyAccessible) onlyAccessible.checked = false;
                filterCourses();
            });
        }
    }


    // ---------------------------------------------------------------
    // Quiz de niveau : progression en direct + blocage de l'envoi tant qu'il reste des questions sans réponse
    // (la vérification est refaite côté serveur : QuizController::index)
    // ---------------------------------------------------------------
    const quizForm = document.getElementById('quiz-form');
    if (quizForm) {
        const questions = Array.from(quizForm.querySelectorAll('.cp-quiz-question'));
        const bar = document.getElementById('quiz-bar');
        const label = document.getElementById('quiz-progress');
        const answeredCount = () => questions.filter((q) => q.querySelector('input[type="radio"]:checked')).length;

        const updateProgress = () => {
            const done = answeredCount();
            if (bar) bar.value = done;
            if (label) label.textContent = `${done} / ${questions.length} question(s) répondue(s)`;
            questions.forEach((q) => {
                if (q.querySelector('input[type="radio"]:checked')) q.classList.remove('is-missing');
            });
        };

        quizForm.addEventListener('change', updateProgress);
        quizForm.addEventListener('submit', (event) => {
            const missing = questions.filter((q) => !q.querySelector('input[type="radio"]:checked'));
            if (missing.length > 0) {
                event.preventDefault();
                missing.forEach((q) => q.classList.add('is-missing'));
                missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
        updateProgress();
    }

    // ---------------------------------------------------------------
    // Aide à la saisie du formulaire d'inscription (JavaScript)
    // Les MÊMES règles sont vérifiées côté serveur (AuthController::register) :
    // le JavaScript améliore l'expérience mais ne remplace jamais la validation PHP.
    // ---------------------------------------------------------------
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        const MIN_PASSWORD = 8;                                   // longueur minimale
        const MAX_PASSWORD = 72;                                  // limite de bcrypt
        const USERNAME_REGEX = /^[a-zA-Z0-9_-]{3,50}$/;           // même regex que le PHP
        const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;        // format e-mail

        const field = (id) => registerForm.querySelector('#' + id);
        const errorBox = (id) => registerForm.querySelector(`[data-error-for="${id}"]`);

        const setError = (id, message) => {
            const input = field(id);
            const box = errorBox(id);
            if (box) box.textContent = message;
            if (input) {
                input.classList.toggle('is-invalid', message !== '');
                input.setAttribute('aria-invalid', String(message !== ''));
            }
            return message === '';
        };

        const rules = {
            length: (v) => v.length >= MIN_PASSWORD,
            letter: (v) => /[A-Za-zÀ-ÿ]/.test(v),
            digit: (v) => /\d/.test(v),
        };

        const updateRules = () => {
            const value = field('password').value;
            registerForm.querySelectorAll('#password-rules [data-rule]').forEach((li) => {
                li.classList.toggle('is-ok', rules[li.dataset.rule](value));
            });
        };

        const validators = {
            username() {
                const v = field('username').value.trim();
                if (v === '') return setError('username', "Le nom d'utilisateur est obligatoire.");
                if (!USERNAME_REGEX.test(v)) return setError('username', 'Nom d\'utilisateur : 3 à 50 caractères (lettres, chiffres, _ ou -).');
                return setError('username', '');
            },
            email() {
                const v = field('email').value.trim();
                if (v === '') return setError('email', "L'adresse e-mail est obligatoire.");
                if (!EMAIL_REGEX.test(v)) return setError('email', 'Adresse e-mail invalide (ex : nom@domaine.com).');
                return setError('email', '');
            },
            study() {
                if (field('study').value.trim().length > 160) return setError('study', '160 caractères maximum.');
                return setError('study', '');
            },
            password() {
                const v = field('password').value;
                updateRules();
                if (v === '') return setError('password', 'Le mot de passe est obligatoire.');
                if (!rules.length(v)) return setError('password', `Le mot de passe doit contenir au moins ${MIN_PASSWORD} caractères.`);
                if (v.length > MAX_PASSWORD) return setError('password', `Le mot de passe ne doit pas dépasser ${MAX_PASSWORD} caractères.`);
                if (!rules.letter(v)) return setError('password', 'Le mot de passe doit contenir au moins une lettre.');
                if (!rules.digit(v)) return setError('password', 'Le mot de passe doit contenir au moins un chiffre.');
                return setError('password', '');
            },
            password_confirm() {
                const v = field('password_confirm').value;
                if (v === '') return setError('password_confirm', 'Veuillez confirmer le mot de passe.');
                if (v !== field('password').value) return setError('password_confirm', 'Les deux mots de passe ne correspondent pas.');
                return setError('password_confirm', '');
            },
            consent() {
                if (!field('consent').checked) return setError('consent', 'Veuillez cocher cette case pour créer votre compte.');
                return setError('consent', '');
            },
        };

        const csrfInput = registerForm.querySelector('input[name="csrf_token"]');
        const availabilityChecks = {};
        const checkAvailability = async (id) => {
            const input = field(id);
            const status = document.getElementById(`${id}-availability`);
            if (!input || !status || !validators[id]()) { if (status) status.textContent = ''; return; }
            const value = input.value.trim();
            const prior = availabilityChecks[id];
            if (prior) prior.abort();
            const controller = new AbortController();
            availabilityChecks[id] = controller;
            status.textContent = 'Vérification…';
            status.classList.remove('is-available', 'is-unavailable');
            try {
                const body = new URLSearchParams({ field: id, value, csrf_token: csrfInput ? csrfInput.value : '' });
                const response = await fetch(registerForm.dataset.availabilityUrl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json' }, body, signal: controller.signal });
                const result = await response.json();
                if (availabilityChecks[id] !== controller) return;
                status.textContent = result.message || '';
                status.classList.toggle('is-available', result.available === true);
                status.classList.toggle('is-unavailable', result.available === false && result.message !== '');
                if (result.available === false && result.message) setError(id, result.message);
            } catch (error) {
                if (error.name !== 'AbortError' && availabilityChecks[id] === controller) status.textContent = 'Disponibilité vérifiée lors de la création du compte.';
            }
        };

        ['username', 'email'].forEach((id) => {
            field(id).addEventListener('blur', () => checkAvailability(id));
            field(id).addEventListener('input', () => {
                const status = document.getElementById(`${id}-availability`);
                if (availabilityChecks[id]) availabilityChecks[id].abort();
                if (status) { status.textContent = ''; status.classList.remove('is-available', 'is-unavailable'); }
            });
        });

        // Validation en direct : à la saisie, et à la sortie du champ
        Object.keys(validators).forEach((id) => {
            const input = field(id);
            input.addEventListener('blur', validators[id]);
            input.addEventListener('input', () => {
                if (input.classList.contains('is-invalid') || id === 'password') validators[id]();
                if (id === 'password' && field('password_confirm').value !== '') validators.password_confirm();
            });
        });
        updateRules();

        // Soumission : on bloque l'envoi tant qu'une règle n'est pas respectée
        registerForm.addEventListener('submit', (event) => {
            const results = Object.keys(validators).map((id) => validators[id]());
            if (results.includes(false)) {
                event.preventDefault();
                const firstInvalid = registerForm.querySelector('.is-invalid');
                if (firstInvalid) firstInvalid.focus();
            }
        });
    }

    // ---------------------------------------------------------------
    // Saisie fluide du code OTP à 4 chiffres (mot de passe oublié)
    // ---------------------------------------------------------------
    const otpGroup = document.getElementById('otp-group');
    if (otpGroup) {
        const otpInputs = Array.from(otpGroup.querySelectorAll('.cp-otp-input'));
        if (otpInputs.length > 0) {
            otpInputs[0].focus();
        }

        otpInputs.forEach((input, index) => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D/g, '').slice(0, 1);
                if (input.value !== '' && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Backspace' && input.value === '' && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });

            input.addEventListener('paste', (event) => {
                const text = (event.clipboardData || window.clipboardData).getData('text');
                const digits = text.replace(/\D/g, '').slice(0, otpInputs.length);
                if (!digits) return;
                event.preventDefault();
                digits.split('').forEach((digit, idx) => {
                    if (otpInputs[idx]) otpInputs[idx].value = digit;
                });
                const nextIndex = Math.min(digits.length, otpInputs.length - 1);
                otpInputs[nextIndex].focus();
            });
        });
    }
});
