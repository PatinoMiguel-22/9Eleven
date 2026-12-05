(() => {
    const search = document.querySelector('[data-product-search]');
    const table = document.querySelector('#products-table');
    if (!search || !table) return;

    const rows = [...table.querySelectorAll('[data-product-row]')];
    const emptySearchRow = table.querySelector('[data-product-no-results]');
    const countLabel = document.querySelector('[data-product-search-count]');

    const normalize = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase();

    const filterProducts = () => {
        const query = normalize(search.value.trim());
        let visibleCount = 0;

        rows.forEach((row) => {
            const searchableText = normalize([
                row.dataset.productCode,
                row.dataset.productName,
                row.dataset.productCategory,
            ].join(' '));
            const matches = searchableText.includes(query);
            row.classList.toggle('product-row-hidden', !matches);
            if (matches) visibleCount += 1;
        });

        if (emptySearchRow) emptySearchRow.hidden = rows.length === 0 || visibleCount > 0;
        if (countLabel) {
            countLabel.textContent = `${visibleCount} ${visibleCount === 1 ? 'producto' : 'productos'}`;
        }
    };

    search.addEventListener('input', filterProducts);
    filterProducts();
})();
