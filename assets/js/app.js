/**
 * IUA Vacations v3.0 — Application JavaScript
 * Multi-rôle : Admin, Enseignant, Comptable
 * Dark Mode + Threading + Enhanced UX
 */

document.addEventListener('DOMContentLoaded', function() {
    initThemeToggle();
    initSidebar();
    initModals();
    initDropdowns();
    initFlashMessages();
    initSearch();
    initDeleteConfirm();
    initEditButtons();
    initPaiementCalc();
    startPolling();
    initCounterAnimation();
});

// =============================================
// THEME TOGGLE (Dark / Light)
// =============================================
function initThemeToggle() {
    const saved = localStorage.getItem('iua_theme');
    if (saved) {
        document.documentElement.setAttribute('data-theme', saved);
    }
    const btn = document.getElementById('themeToggle');
    if (btn) {
        btn.addEventListener('click', function() {
            const current = document.documentElement.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('iua_theme', next);
        });
    }
}

// =============================================
// SIDEBAR TOGGLE
// =============================================
function initSidebar() {
    const toggle = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('mainContent');

    if (toggle && sidebar) {
        toggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            if (window.innerWidth > 768) {
                sidebar.style.transform = sidebar.style.transform === 'translateX(-100%)' 
                    ? 'translateX(0)' : 'translateX(-100%)';
                main.style.marginLeft = main.style.marginLeft === '0px' 
                    ? 'var(--sidebar-width)' : '0px';
            }
        });

        // Close sidebar on overlay click (mobile)
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768 && sidebar.classList.contains('show') &&
                !sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    }
}

// =============================================
// MODAL SYSTEM
// =============================================
function initModals() {
    document.querySelectorAll('[data-modal]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const modalId = this.getAttribute('data-modal');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        });
    });

    document.querySelectorAll('.modal-close, [data-dismiss="modal"]').forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal-overlay');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.show').forEach(modal => {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            });
            document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
        }
    });
}

// =============================================
// DROPDOWN SYSTEM
// =============================================
function initDropdowns() {
    const notifBtn = document.getElementById('navNotifBtn');
    const notifMenu = document.getElementById('notifMenu');
    if (notifBtn && notifMenu) {
        notifBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notifMenu.classList.toggle('show');
            const userMenu = document.getElementById('userMenu');
            if (userMenu) userMenu.classList.remove('show');
        });
    }

    const userBtn = document.getElementById('navUserBtn');
    const userMenu = document.getElementById('userMenu');
    if (userBtn && userMenu) {
        userBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userMenu.classList.toggle('show');
            if (notifMenu) notifMenu.classList.remove('show');
        });
    }

    document.addEventListener('click', function(e) {
        document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
            if (!menu.parentElement.contains(e.target)) {
                menu.classList.remove('show');
            }
        });
    });
}

// =============================================
// FLASH MESSAGES → TOAST (Enhanced v3)
// =============================================
function initFlashMessages() {
    const flash = document.getElementById('flashMessage');
    if (flash) {
        const type = flash.dataset.type;
        const message = flash.dataset.message;
        if (message) {
            showToast(type, message);
        }
        flash.remove();
    }
}

function showToast(type, message, duration = 5000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.style.position = 'relative';
    toast.innerHTML = `
        <div class="toast-icon"><i class="fas ${icons[type] || icons.info}"></i></div>
        <div class="toast-content"><p>${message}</p></div>
        <button class="toast-close" onclick="this.parentElement.style.animation='toastOut 0.3s ease forwards';setTimeout(()=>this.parentElement.remove(),300)">
            <i class="fas fa-times"></i>
        </button>
        <div class="toast-progress" style="animation: progressBar ${duration}ms linear forwards;"></div>
    `;

    container.appendChild(toast);
    setTimeout(() => {
        if (toast.parentElement) {
            toast.style.animation = 'toastOut 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }
    }, duration);
}

// =============================================
// SEARCH (with debounce)
// =============================================
function initSearch() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                const url = new URL(window.location);
                url.searchParams.set('search', this.value);
                url.searchParams.delete('page');
                window.location.href = url.toString();
            }
        });
    }
}

// =============================================
// DELETE CONFIRMATION
// =============================================
function initDeleteConfirm() {
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const msg = this.dataset.confirm || 'Êtes-vous sûr de vouloir supprimer ?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });
}

// =============================================
// EDIT BUTTONS (populate modals)
// =============================================
function initEditButtons() {
    document.querySelectorAll('[data-edit]').forEach(btn => {
        btn.addEventListener('click', function() {
            try {
                const data = JSON.parse(this.dataset.edit);
                const modalId = this.dataset.modal;
                const modal = document.getElementById(modalId);
                if (!modal) return;

                const form = modal.querySelector('form');
                if (form) {
                    Object.keys(data).forEach(key => {
                        const input = form.querySelector(`[name="${key}"]`);
                        if (input) {
                            if (input.type === 'checkbox') {
                                input.checked = !!data[key];
                            } else {
                                input.value = data[key] || '';
                            }
                        }
                    });
                }
            } catch (err) {
                console.error('Error parsing edit data:', err);
            }
        });
    });
}

// =============================================
// PAIEMENT AUTO-CALC
// =============================================
function initPaiementCalc() {
    const enseignantSelect = document.getElementById('enseignant_id_paiement');
    if (enseignantSelect) {
        enseignantSelect.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const taux = option.dataset.taux;
            const tauxInput = document.getElementById('taux_horaire');
            if (tauxInput && taux) {
                tauxInput.value = taux;
                calcMontant();
            }
        });
    }

    const heuresInput = document.getElementById('total_heures');
    const tauxInput = document.getElementById('taux_horaire');
    if (heuresInput) heuresInput.addEventListener('input', calcMontant);
    if (tauxInput) tauxInput.addEventListener('input', calcMontant);
}

function calcMontant() {
    const heures = parseFloat(document.getElementById('total_heures')?.value) || 0;
    const taux = parseFloat(document.getElementById('taux_horaire')?.value) || 0;
    const total = heures * taux;
    const display = document.getElementById('montant_total');
    const hidden = document.getElementById('montant_total_hidden');
    if (display) display.value = total.toLocaleString('fr-FR') + ' FCFA';
    if (hidden) hidden.value = total;
}

// =============================================
// COUNTER ANIMATION
// =============================================
function initCounterAnimation() {
    document.querySelectorAll('.stat-counter').forEach(counter => {
        const target = parseInt(counter.dataset.target);
        if (isNaN(target)) return;

        let current = 0;
        const increment = Math.max(1, Math.ceil(target / 40));
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            counter.textContent = current.toLocaleString('fr-FR');
        }, 30);
    });
}

// =============================================
// AJAX POLLING (Notifications & Messages)
// =============================================
function startPolling() {
    if (typeof APP_CONFIG === 'undefined') return;
    fetchCounts();
    setInterval(fetchCounts, APP_CONFIG.pollInterval || 30000);
}

function fetchCounts() {
    if (typeof APP_CONFIG === 'undefined') return;

    fetch(APP_CONFIG.baseUrl + 'api/notifications.php?action=counts')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                updateBadge('notifBadge', data.notifications);
                updateBadge('msgBadge', data.messages);
            }
        })
        .catch(() => {});
}

function updateBadge(id, count) {
    let badge = document.getElementById(id);
    const parent = badge?.parentElement;

    if (count > 0) {
        if (!badge && parent) {
            badge = document.createElement('span');
            badge.id = id;
            badge.className = 'nav-badge';
            parent.appendChild(badge);
        }
        if (badge) {
            badge.textContent = count > 9 ? '9+' : count;
            badge.style.display = '';
        }
    } else if (badge) {
        badge.style.display = 'none';
    }
}

// =============================================
// MARK NOTIFICATION AS READ
// =============================================
document.addEventListener('click', function(e) {
    const notifItem = e.target.closest('.notif-item[data-notif-id]');
    if (notifItem && typeof APP_CONFIG !== 'undefined') {
        const notifId = notifItem.dataset.notifId;
        fetch(APP_CONFIG.baseUrl + 'api/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=mark_read&id=${notifId}`
        }).catch(() => {});
    }
});

// =============================================
// VACATION VALIDATION (Admin)
// =============================================
function validateVacation(vacationId, status, comment = '') {
    if (typeof APP_CONFIG === 'undefined') return;

    const data = new URLSearchParams({
        id: vacationId,
        statut: status,
        commentaire: comment
    });

    fetch(APP_CONFIG.baseUrl + 'api/validation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: data
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast('error', data.message || 'Erreur');
        }
    })
    .catch(() => showToast('error', 'Erreur de connexion'));
}

// =============================================
// GENERATE MONTHLY PAYMENTS
// =============================================
function generateMonthlyPayments() {
    if (typeof APP_CONFIG === 'undefined') return;

    const mois = document.getElementById('gen_mois')?.value;
    const annee = document.getElementById('gen_annee')?.value;
    if (!mois || !annee) { showToast('warning', 'Sélectionnez le mois et l\'année'); return; }

    fetch(APP_CONFIG.baseUrl + 'api/paiements.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=generate_monthly&mois=${mois}&annee=${annee}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', data.message || 'Erreur');
        }
    })
    .catch(() => showToast('error', 'Erreur de connexion'));
}

// =============================================
// CHAT / REPLY IN THREAD
// =============================================
function sendReply(threadId) {
    const input = document.getElementById('replyInput');
    if (!input || !input.value.trim()) return;

    fetch(APP_CONFIG.baseUrl + 'api/messages.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=reply&thread_id=${threadId}&contenu=${encodeURIComponent(input.value)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showToast('error', data.message || 'Erreur');
        }
    })
    .catch(() => showToast('error', 'Erreur de connexion'));
}

// =============================================
// UTILITY FUNCTIONS
// =============================================
function formatNumber(num) {
    return new Intl.NumberFormat('fr-FR').format(num);
}

function formatCurrency(amount) {
    return formatNumber(amount) + ' FCFA';
}
