import './bootstrap';
import './admin-dashboard';
import './notifications';
import './maritime-news-live';
import './indonesia-map';
import './jek-assistant';

if (document.querySelector('[data-global-ais-map]')) {
    import('./global-ais-map');
}
import './maritime-charts';

const sidebarLayout = document.querySelector('.app-layout');
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('appSidebar');
const sidebarBackdrop = document.getElementById('sidebarBackdrop');

if (sidebarLayout && sidebarToggle && sidebar) {
    const storageKey = 'cargotrace-sidebar-collapsed';
    const isMobileViewport = () => window.innerWidth <= 768;

    const showSidebarLabel = sidebarToggle.dataset.showLabel || 'Show navigation';
    const hideSidebarLabel = sidebarToggle.dataset.hideLabel || 'Hide navigation';

    const updateSidebarState = () => {
        const isCollapsed = sidebarLayout.classList.contains('is-sidebar-collapsed');
        sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
        sidebarToggle.setAttribute('aria-label', isCollapsed ? showSidebarLabel : hideSidebarLabel);
    };

    try {
        if (isMobileViewport() || window.localStorage.getItem(storageKey) === 'true') {
            sidebarLayout.classList.add('is-sidebar-collapsed');
        }
    } catch {
        if (isMobileViewport()) {
            sidebarLayout.classList.add('is-sidebar-collapsed');
        }
    }

    sidebarToggle.addEventListener('click', () => {
        sidebarLayout.classList.toggle('is-sidebar-collapsed');
        const isCollapsed = sidebarLayout.classList.contains('is-sidebar-collapsed');

        if (!isMobileViewport()) {
            try {
                window.localStorage.setItem(storageKey, String(isCollapsed));
            } catch {
                // Storage unavailable; toggle still operates for active session.
            }
        }

        updateSidebarState();
    });

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => {
            sidebarLayout.classList.add('is-sidebar-collapsed');
            updateSidebarState();
        });
    }

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobileViewport()) {
                sidebarLayout.classList.add('is-sidebar-collapsed');
                updateSidebarState();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isMobileViewport()) {
            sidebarLayout.classList.add('is-sidebar-collapsed');
            updateSidebarState();
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobileViewport()) {
            let desktopCollapsed = false;
            try {
                desktopCollapsed = window.localStorage.getItem(storageKey) === 'true';
            } catch {
                desktopCollapsed = false;
            }
            sidebarLayout.classList.toggle('is-sidebar-collapsed', desktopCollapsed);
        } else {
            sidebarLayout.classList.add('is-sidebar-collapsed');
        }
        updateSidebarState();
    });

    updateSidebarState();
}

// Accessible Confirmation Modal replacing window.confirm() for destructive actions.
const confirmModal = document.getElementById('ctConfirmModal');
if (confirmModal) {
    const modalMessage = confirmModal.querySelector('[data-confirm-body]');
    const confirmBtn = confirmModal.querySelector('[data-confirm-proceed]');
    const cancelBtn = confirmModal.querySelector('[data-confirm-cancel]');
    let pendingForm = null;

    const closeConfirmModal = () => {
        confirmModal.hidden = true;
        pendingForm = null;
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage || form.dataset.confirmed === 'true') {
            return;
        }
        event.preventDefault();
        pendingForm = form;
        if (modalMessage) {
            modalMessage.textContent = form.dataset.confirmMessage;
        }
        confirmModal.hidden = false;
        confirmBtn?.focus();
    });

    confirmBtn?.addEventListener('click', () => {
        if (!pendingForm) {
            closeConfirmModal();
            return;
        }
        pendingForm.dataset.confirmed = 'true';
        const targetForm = pendingForm;
        closeConfirmModal();
        targetForm.submit();
    });

    cancelBtn?.addEventListener('click', closeConfirmModal);
    confirmModal.addEventListener('click', (event) => {
        if (event.target === confirmModal) {
            closeConfirmModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !confirmModal.hidden) {
            closeConfirmModal();
        }
    });
}

// Password visibility toggles on authentication and user forms.
document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = btn.closest('.ct-password-wrap')?.querySelector('input');
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.setAttribute('aria-pressed', String(isHidden));
    });
});

// Accessible tabbed detail sections (Vessels, Ports, Maritime Details).
document.querySelectorAll('[data-ct-tabs]').forEach((tabGroup) => {
    const buttons = tabGroup.querySelectorAll('[data-ct-tab-btn]');
    const panels = tabGroup.querySelectorAll('[data-ct-tab-panel]');

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const target = button.dataset.ctTabBtn;

            buttons.forEach((b) => {
                const active = b.dataset.ctTabBtn === target;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', String(active));
            });

            panels.forEach((panel) => {
                panel.hidden = panel.dataset.ctTabPanel !== target;
            });
        });
    });
});

// Respect reduced motion preferences for any sailing ship video animations.
if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-ct-sailing-animation] video').forEach((video) => {
        video.pause();
        video.removeAttribute('autoplay');
    });
}
