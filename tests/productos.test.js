const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../assets/js/productos.js'), 'utf8');

function crearListado(productos) {
    const listeners = {};
    const rows = productos.map(({ code, name, category }) => {
        const row = {
            dataset: { productCode: code, productName: name, productCategory: category },
            hiddenByFilter: false,
            classList: {
                toggle(className, hidden) {
                    assert.equal(className, 'product-row-hidden');
                    row.hiddenByFilter = hidden;
                },
            },
        };
        return row;
    });
    const search = {
        value: '',
        addEventListener(event, listener) { listeners[event] = listener; },
    };
    const emptyRow = { hidden: true };
    const count = { textContent: '' };
    const table = {
        querySelectorAll: () => rows,
        querySelector: () => emptyRow,
    };
    const document = {
        body: {},
        documentElement: { clientWidth: 1024, clientHeight: 768 },
        addEventListener() {},
        querySelectorAll: () => [],
        querySelector(selector) {
            return {
                '[data-product-search]': search,
                '#products-table': table,
                '[data-product-search-count]': count,
            }[selector] ?? null;
        },
    };
    const window = {
        innerWidth: 1024,
        innerHeight: 768,
        addEventListener() {},
    };

    vm.runInNewContext(script, { document, window });
    return { search, rows, emptyRow, count, input: () => listeners.input() };
}

test('filtra por código, nombre y categoría sin distinguir mayúsculas ni tildes', () => {
    const listado = crearListado([
        { code: 'P-01', name: 'Café molido', category: 'Bebidas' },
        { code: 'P-02', name: 'Pan integral', category: 'Panadería' },
    ]);

    for (const query of ['p-02', 'PAN INTEGRAL', 'panaderia']) {
        listado.search.value = query;
        listado.input();
        assert.deepEqual(listado.rows.map((row) => row.hiddenByFilter), [true, false]);
        assert.equal(listado.count.textContent, '1 producto');
        assert.equal(listado.emptyRow.hidden, true);
    }
});

test('muestra las filas y el conteo completo con búsqueda vacía', () => {
    const listado = crearListado([
        { code: 'P-01', name: 'Café', category: 'Bebidas' },
        { code: 'P-02', name: 'Pan', category: 'Panadería' },
    ]);

    assert.deepEqual(listado.rows.map((row) => row.hiddenByFilter), [false, false]);
    assert.equal(listado.count.textContent, '2 productos');
    assert.equal(listado.emptyRow.hidden, true);
});

test('indica cuando una búsqueda no encuentra productos', () => {
    const listado = crearListado([{ code: 'P-01', name: 'Café', category: 'Bebidas' }]);
    listado.search.value = 'inexistente';
    listado.input();

    assert.equal(listado.rows[0].hiddenByFilter, true);
    assert.equal(listado.count.textContent, '0 productos');
    assert.equal(listado.emptyRow.hidden, false);
});
