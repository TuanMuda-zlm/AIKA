/**
 * AIKA Al Barokah - Global UI Helpers
 */
window.AIKA = {
    showToast(title, desc = '', type = 'success') {
        const container = document.getElementById('aika-toast-container');
        if (!container) return;

        const colors = {
            success: 'bg-primary-900 text-surface-pure border-l-4 border-l-success-600',
            warning: 'bg-primary-900 text-surface-pure border-l-4 border-l-accent-gold-500',
            error: 'bg-critical-600 text-surface-pure border-l-4 border-l-surface-pure',
            info: 'bg-primary-900 text-surface-pure border-l-4 border-l-info-600'
        };
        const icons = {
            success: 'check_circle',
            warning: 'info',
            error: 'error',
            info: 'notifications'
        };

        const el = document.createElement('div');
        el.className = `pointer-events-auto flex items-start gap-3 px-4 py-3 rounded-xl shadow-lg max-w-md transition-all duration-200 ${colors[type] || colors.success}`;
        el.innerHTML = `
            <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5">${icons[type] || 'check_circle'}</span>
            <div class="flex-1 min-w-0">
                <div class="font-body-strong text-caption font-semibold leading-tight">${this.escapeHtml(title)}</div>
                ${desc ? `<div class="font-caption text-micro opacity-85 mt-0.5 leading-snug">${this.escapeHtml(desc)}</div>` : ''}
            </div>
            <button type="button" class="opacity-70 hover:opacity-100 shrink-0" onclick="this.parentElement.remove()">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        `;
        container.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(6px)';
            setTimeout(() => el.remove(), 200);
        }, 4200);
    },

    escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    },

    openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
        document.body.style.overflow = 'hidden';
    },

    closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
        document.body.style.overflow = '';
    },

    toggleMobileSidebar(open) {
        const drawer = document.getElementById('mobile-sidebar-drawer');
        const backdrop = document.getElementById('mobile-sidebar-backdrop');
        if (!drawer || !backdrop) return;
        if (open) {
            drawer.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            drawer.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    }
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('[data-modal-backdrop]:not(.hidden)').forEach((modal) => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        });
    }
});

// Prevent double-submission and show loading indicator on POST forms
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.method || '').toUpperCase() !== 'POST') return;
    if (form.dataset.submitting === '1') {
        e.preventDefault();
        return;
    }
    form.dataset.submitting = '1';
    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
    if (submitBtn && !submitBtn.disabled) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-70', 'cursor-wait');
        if (submitBtn.tagName === 'BUTTON') {
            const icon = submitBtn.querySelector('.material-symbols-outlined');
            if (icon) {
                icon.textContent = 'progress_activity';
                icon.classList.add('animate-spin');
            }
        }
    }
});
