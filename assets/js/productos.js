(() => {
    const actionMenus = Array.from(document.querySelectorAll?.('.product-actions-menu') ?? []);
    const portaledPanels = new Map();
    const getPanel = (menu) => menu.querySelector('.product-actions-panel') || portaledPanels.get(menu);

    const closePanel = (menu) => {
        const panel = getPanel(menu);
        if (!panel) return;
        if (typeof panel.hidePopover === 'function' && panel.matches(':popover-open')) panel.hidePopover();
        if (portaledPanels.has(menu)) {
            menu.appendChild(panel);
            panel.classList.remove('product-actions-panel--portaled');
            panel.removeAttribute('style');
            portaledPanels.delete(menu);
        }
    };

    const positionPanel = (menu) => {
        if (!menu.open) { closePanel(menu); return; }
        const trigger = menu.querySelector('summary');
        const panel = getPanel(menu);
        if (!trigger || !panel) return;

        // The native Popover API moves the panel into the browser top layer,
        // escaping clipping caused by tables, overflow and stacking contexts.
        if (typeof panel.showPopover === 'function') {
            if (!panel.matches(':popover-open')) panel.showPopover();
        } else if (!portaledPanels.has(menu)) {
            portaledPanels.set(menu, panel);
            document.body.appendChild(panel);
            panel.classList.add('product-actions-panel--portaled');
        }

        Object.assign(panel.style, {
            position: 'fixed', zIndex: '1000', inset: 'auto', right: 'auto',
            bottom: 'auto', margin: '0', visibility: 'hidden',
        });
        if (typeof panel.showPopover !== 'function') panel.style.display = 'block';

        const triggerRect = trigger.getBoundingClientRect();
        const panelRect = panel.getBoundingClientRect();
        const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        const panelWidth = Math.min(panelRect.width, viewportWidth - 16);
        const panelHeight = Math.min(panelRect.height, viewportHeight - 16);
        const left = Math.max(8, Math.min(triggerRect.right - panelWidth, viewportWidth - panelWidth - 8));
        const spaceBelow = viewportHeight - triggerRect.bottom - 8;
        const top = panelHeight <= spaceBelow || triggerRect.top < panelHeight + 16
            ? Math.min(triggerRect.bottom + 6, viewportHeight - panelHeight - 8)
            : Math.max(8, triggerRect.top - panelHeight - 6);

        Object.assign(panel.style, {
            left: `${left}px`, top: `${top}px`,
            maxWidth: 'calc(100vw - 16px)', maxHeight: 'calc(100dvh - 16px)',
            overflowY: 'auto', visibility: 'visible',
        });
    };

    const schedulePosition = (menu) => {
        const schedule = window.requestAnimationFrame || ((callback) => callback());
        schedule(() => positionPanel(menu));
    };

    actionMenus.forEach((menu) => menu.addEventListener('toggle', () => {
        if (menu.open) schedulePosition(menu);
        else closePanel(menu);
    }));

    const repositionOpenMenus = () => actionMenus.forEach((menu) => {
        if (menu.open) schedulePosition(menu);
    });
    window.addEventListener('resize', repositionOpenMenus);
    window.addEventListener('scroll', repositionOpenMenus, true);

    document.addEventListener('click', (event) => actionMenus.forEach((menu) => {
        const panel = getPanel(menu);
        if (menu.open && !menu.contains(event.target) && !panel?.contains(event.target)) {
            menu.open = false;
            closePanel(menu);
        }
    }));

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        actionMenus.forEach((menu) => {
            if (!menu.open) return;
            menu.open = false;
            closePanel(menu);
            menu.querySelector('summary')?.focus();
        });
    });

    const search = document.querySelector('[data-product-search]');
    const table = document.querySelector('#products-table');
    if (!search || !table) return;
    const rows = [...table.querySelectorAll('[data-product-row]')];
    const emptySearchRow = table.querySelector('[data-product-no-results]');
    const countLabel = document.querySelector('[data-product-search-count]');

    const normalize = (value) => value.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase();
    const filterProducts = () => {
        const query = normalize(search.value.trim());
        let visibleCount = 0;
        rows.forEach((row) => {
            const searchableText = normalize([row.dataset.productCode, row.dataset.productName, row.dataset.productCategory].join(' '));
            const matches = searchableText.includes(query);
            row.classList.toggle('product-row-hidden', !matches);
            if (matches) visibleCount += 1;
        });
        if (emptySearchRow) emptySearchRow.hidden = rows.length === 0 || visibleCount > 0;
        if (countLabel) countLabel.textContent = `${visibleCount} ${visibleCount === 1 ? 'producto' : 'productos'}`;
    };
    search.addEventListener('input', filterProducts);
    filterProducts();
})();;
