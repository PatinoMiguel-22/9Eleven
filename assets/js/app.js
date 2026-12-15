(() => {
    const dialog = document.querySelector('[data-confirm-dialog]');
    let pendingForm = null;
    let pendingSubmitter = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmar || !dialog || form.dataset.confirmed === 'true') return;

        event.preventDefault();
        pendingForm = form;
        pendingSubmitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        const message = dialog.querySelector('[data-confirm-message]');
        const accept = dialog.querySelector('[data-confirm-accept]');
        if (message) message.textContent = form.dataset.confirmar;
        if (accept) accept.textContent = form.dataset.confirmarBoton || 'Confirmar';
        dialog.showModal();
    });

    dialog?.addEventListener('close', () => {
        if (dialog.returnValue === 'confirm' && pendingForm) {
            const form = pendingForm;
            const submitter = pendingSubmitter;
            pendingForm = null;
            pendingSubmitter = null;
            form.dataset.confirmed = 'true';
            if (typeof form.requestSubmit === 'function' && submitter) form.requestSubmit(submitter);
            else if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.submit();
            delete form.dataset.confirmed;
        } else {
            pendingForm = null;
            pendingSubmitter = null;
        }
    });

    const toggle = document.querySelector('[data-menu-toggle]');
    const sidebar = document.querySelector('[data-menu-backdrop]');
    const setMenu = (open) => {
        document.body.classList.toggle('menu-open', open);
        toggle?.setAttribute('aria-expanded', String(open));
        toggle?.setAttribute('aria-label', open ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
    };
    toggle?.addEventListener('click', () => setMenu(!document.body.classList.contains('menu-open')));
    sidebar?.addEventListener('click', () => setMenu(false));
    document.querySelector('.app-sidebar')?.addEventListener('click', (event) => {
        if (event.target.closest('a')) setMenu(false);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setMenu(false);
    });

    const region = document.querySelector('[data-toast-region]');
    window.showToast = (message, type = 'success', duration = 4000) => {
        if (!region || !message) return;
        const toast = document.createElement('div');
        toast.className = `toast toast-${type === 'error' ? 'error' : 'success'}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.textContent = message;
        region.append(toast);
        window.setTimeout(() => {
            toast.classList.add('toast-leaving');
            toast.addEventListener('transitionend', () => toast.remove(), { once: true });
            window.setTimeout(() => toast.remove(), 350);
        }, duration);
    };

    document.querySelectorAll('[data-toast]').forEach((item) => {
        window.showToast(item.dataset.toast, item.dataset.toastType || 'success');
    });
})();
