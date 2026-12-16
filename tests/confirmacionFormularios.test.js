const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../assets/js/app.js'), 'utf8');

class FakeElement {}
class FakeForm extends FakeElement {
    constructor() {
        super();
        this.dataset = { confirmar: '¿Eliminar?', confirmarBoton: 'Eliminar' };
        this.submissions = [];
    }
    requestSubmit(submitter) { this.submissions.push(submitter); }
}

function iniciar() {
    const documentListeners = {};
    const dialogListeners = {};
    const message = { textContent: '' };
    const accept = { textContent: '' };
    const dialog = {
        returnValue: '',
        shown: false,
        showModal() { this.shown = true; },
        querySelector(selector) {
            return selector === '[data-confirm-message]' ? message : accept;
        },
        addEventListener(event, listener) { dialogListeners[event] = listener; },
    };
    const document = {
        body: { classList: { toggle() {}, contains: () => false } },
        addEventListener(event, listener) { documentListeners[event] = listener; },
        querySelector(selector) { return selector === '[data-confirm-dialog]' ? dialog : null; },
        querySelectorAll: () => [],
    };
    vm.runInNewContext(script, {
        document,
        window: { setTimeout() {} },
        HTMLFormElement: FakeForm,
        HTMLElement: FakeElement,
    });
    return { documentListeners, dialogListeners, dialog, message, accept };
}

test('solicita confirmación antes de enviar y conserva el botón usado', () => {
    const ui = iniciar();
    const form = new FakeForm();
    const submitter = new FakeElement();
    let prevented = false;
    ui.documentListeners.submit({
        target: form,
        submitter,
        preventDefault() { prevented = true; },
    });

    assert.equal(prevented, true);
    assert.equal(ui.dialog.shown, true);
    assert.equal(ui.message.textContent, '¿Eliminar?');
    assert.equal(ui.accept.textContent, 'Eliminar');
    assert.deepEqual(form.submissions, []);

    ui.dialog.returnValue = 'confirm';
    ui.dialogListeners.close();
    assert.deepEqual(form.submissions, [submitter]);
    assert.equal(form.dataset.confirmed, undefined);
});

test('al cancelar no envía el formulario', () => {
    const ui = iniciar();
    const form = new FakeForm();
    ui.documentListeners.submit({ target: form, submitter: null, preventDefault() {} });
    ui.dialog.returnValue = 'cancel';
    ui.dialogListeners.close();

    assert.deepEqual(form.submissions, []);
});
