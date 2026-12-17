(() => {
    const tables = document.querySelectorAll(
        '.app-content table:not(#products-table):not(.grafica-ventas-tabla)'
    );

    tables.forEach((table) => {
        const headerCells = Array.from(table.querySelectorAll('thead th'));
        const headers = headerCells.map((cell, index) => {
            const label = cell.textContent.trim();
            return label || (index === headerCells.length - 1 ? 'Acciones' : 'Dato');
        });
        const body = table.tBodies[0];

        if (!headers.length || !body) {
            return;
        }

        const applyLabels = (row) => {
            if (row.tagName !== 'TR') {
                return;
            }

            const cells = Array.from(row.cells);
            if (cells.length !== headers.length || cells.some((cell) => cell.colSpan > 1)) {
                return;
            }

            row.dataset.mobileCard = 'true';
            cells.forEach((cell, index) => {
                cell.dataset.mobileLabel = headers[index];
            });
        };

        Array.from(body.rows).forEach(applyLabels);

        const observer = new MutationObserver((changes) => {
            changes.forEach((change) => {
                change.addedNodes.forEach((node) => {
                    if (node.nodeType !== Node.ELEMENT_NODE) {
                        return;
                    }

                    if (node.matches('tr')) {
                        applyLabels(node);
                    }

                    node.querySelectorAll?.('tr').forEach(applyLabels);
                });
            });
        });

        observer.observe(body, { childList: true, subtree: true });
    });
})();
