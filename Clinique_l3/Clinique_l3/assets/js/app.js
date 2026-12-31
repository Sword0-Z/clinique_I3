/**
 * Validation basique côté client et interactions légères de l'interface.
 * TP DREAMWEAVER - IST Campus Gounghin (Licence 3 RIT, 2026-2027)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Gestion du menu latéral responsive (off-canvas mobile) + repli desktop
    const sidebar = document.getElementById('sidebarNav');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');

    const closeMobileSidebar = () => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('show');
        backdrop.classList.remove('show');
        document.body.classList.remove('sidebar-open');
    };

    const openMobileSidebar = () => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.add('show');
        backdrop.classList.add('show');
        document.body.classList.add('sidebar-open');
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            if (sidebar && sidebar.classList.contains('show')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', closeMobileSidebar);
    }
    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
    }
    if (sidebar) {
        sidebar.querySelectorAll('a.sidebar-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    closeMobileSidebar();
                }
            });
        });
    }

    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('clinique_sidebar_collapsed', collapsed ? '1' : '0');
            } catch (e) {}
        });
    }

    // 2. Validation Bootstrap 5 côté client + état de chargement à l'envoi
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            } else {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Traitement...';
                }
            }
            form.classList.add('was-validated');
        });
    });

    // 3. Validation spécifique : date de naissance ne pouvant pas être dans le futur
    const dobInputs = document.querySelectorAll('input[data-no-future="true"]');
    const aujourdhui = new Date().toISOString().split('T')[0];
    dobInputs.forEach((input) => {
        input.setAttribute('max', aujourdhui);
        input.addEventListener('change', () => {
            if (input.value && input.value > aujourdhui) {
                input.setCustomValidity('La date de naissance ne peut pas être dans le futur.');
            } else {
                input.setCustomValidity('');
            }
        });
    });

    // 4. Afficher / masquer le mot de passe sur la page de connexion
    const togglePwdBtn = document.getElementById('togglePasswordBtn');
    const pwdInput = document.getElementById('mot_de_passe');
    if (togglePwdBtn && pwdInput) {
        togglePwdBtn.addEventListener('click', () => {
            const isPwd = pwdInput.type === 'password';
            pwdInput.type = isPwd ? 'text' : 'password';
            const icon = togglePwdBtn.querySelector('i');
            if (icon) {
                icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    }

    // 5. Modale Bootstrap de confirmation avant suppression
    const deleteModal = document.getElementById('modalConfirmationSuppression');
    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;
            const form = document.getElementById('formConfirmationSuppression');
            const nameSpan = document.getElementById('modalDeleteItemName');
            const idInput = document.getElementById('modalDeleteInputId');

            form.action = trigger.getAttribute('data-delete-action') || '';
            nameSpan.textContent = trigger.getAttribute('data-delete-name') || 'cet élément';
            idInput.name = trigger.getAttribute('data-delete-field') || 'id';
            idInput.value = trigger.getAttribute('data-delete-id') || '';
        });
    }

    // 6. Validation côté client des plages de dates (date_debut <= date_fin)
    document.querySelectorAll('form[data-date-range-form="true"]').forEach((form) => {
        const d1 = form.querySelector('input[name="date_debut"]');
        const d2 = form.querySelector('input[name="date_fin"]');
        if (!d1 || !d2) return;
        const validateRange = () => {
            if (d1.value && d2.value && d1.value > d2.value) {
                d2.setCustomValidity('La date de fin doit être postérieure ou égale à la date de début.');
            } else {
                d2.setCustomValidity('');
            }
        };
        d1.addEventListener('change', validateRange);
        d2.addEventListener('change', validateRange);
        form.addEventListener('submit', (e) => {
            validateRange();
            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
            }
        });
    });

    // 7. Compteurs animés sur le tableau de bord (respecte prefers-reduced-motion)
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduceMotion) {
        document.querySelectorAll('[data-countup]').forEach((el) => {
            const target = parseInt(el.getAttribute('data-countup') || '0', 10);
            const suffix = el.getAttribute('data-suffix') || '';
            if (isNaN(target) || target <= 0) return;

            const duration = 420;
            const start = performance.now();
            const step = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const val = Math.round(target * (1 - Math.pow(1 - progress, 3)));
                el.textContent = new Intl.NumberFormat('fr-FR').format(val) + suffix;
                if (progress < 1) {
                    requestAnimationFrame(step);
                }
            };
            requestAnimationFrame(step);
        });
    }

    // 8. Bascule Mode clair / Mode sombre mémorisée dans localStorage
    const themeBtns = document.querySelectorAll('.js-theme-toggle');
    const themeIcons = document.querySelectorAll('.js-theme-icon');
    const themeLabels = document.querySelectorAll('.js-theme-label');

    const syncThemeUI = (theme) => {
        const isDark = theme === 'dark';
        if (isDark) {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        themeIcons.forEach((icon) => {
            icon.className = isDark ? 'bi bi-sun js-theme-icon' : 'bi bi-moon-stars js-theme-icon';
        });
        themeLabels.forEach((label) => {
            label.textContent = isDark ? 'Mode clair' : 'Mode sombre';
        });
        if (typeof Chart !== 'undefined' && Chart.instances) {
            const tickColor = isDark ? '#F3EEE3' : '#111111';
            const borderColor = isDark ? '#1B1B1B' : '#FFFFFF';
            Object.values(Chart.instances).forEach((chart) => {
                if (chart.options && chart.options.scales) {
                    if (chart.options.scales.x && chart.options.scales.x.ticks) {
                        chart.options.scales.x.ticks.color = tickColor;
                    }
                    if (chart.options.scales.y && chart.options.scales.y.ticks) {
                        chart.options.scales.y.ticks.color = tickColor;
                    }
                }
                if (chart.options && chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
                    chart.options.plugins.legend.labels.color = tickColor;
                }
                if (chart.config && chart.config.type === 'doughnut' && chart.data.datasets[0]) {
                    chart.data.datasets[0].borderColor = borderColor;
                    chart.data.datasets[0].backgroundColor = [isDark ? '#E5DFD3' : '#111111', '#D9541E'];
                }
                chart.update('none');
            });
        }
    };

    try {
        syncThemeUI(localStorage.getItem('clinique_theme') === 'dark' ? 'dark' : 'light');
    } catch (e) {}

    themeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const isCurrentlyDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const next = isCurrentlyDark ? 'light' : 'dark';
            try {
                localStorage.setItem('clinique_theme', next);
            } catch (e) {}
            syncThemeUI(next);
        });
    });
});
