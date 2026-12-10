import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../../public/js/profile-change-detection.js', import.meta.url), 'utf8');

class Input {
    constructor(name, value = '', type = 'text') {
        this.name = name;
        this.value = value;
        this.type = type;
        this.checked = false;
        this.files = [];
        this.dataset = {};
    }
}

class Select {}
class Textarea {}

const profileForm = (hydratedValues, baseline = 'rendered', originals = {org_acronym: 'older value'}) => {
    const controls = Object.entries(hydratedValues).map(([name, value]) => new Input(name, value));
    const logo = new Input('org_logo', '', 'file');
    controls.push(logo);

    const submit = {
        disabled: false,
        dataset: {},
        classList: {toggle() {}},
        setAttribute() {},
        querySelector() { return null; },
        textContent: 'Save changes',
    };
    const form = {
        dataset: {
            changeBaseline: baseline,
            changeOriginals: Buffer.from(JSON.stringify(originals)).toString('base64'),
        },
        elements: controls,
        listeners: new Map(),
        querySelector(selector) {
            return selector === '[data-change-submit]' ? submit : null;
        },
        addEventListener(name, callback) {
            this.listeners.set(name, callback);
        },
    };

    let onReady;
    const window = {addEventListener() {}};
    const document = {
        addEventListener(name, callback) {
            if (name === 'DOMContentLoaded') onReady = callback;
        },
        querySelectorAll() { return [form]; },
    };
    const context = {
        window,
        document,
        HTMLInputElement: Input,
        HTMLSelectElement: Select,
        HTMLTextAreaElement: Textarea,
        atob: globalThis.atob,
    };
    vm.runInNewContext(source, context);
    onReady();

    return {form, logo, detector: window.ProjectLinkProfileChangeDetection};
};

test('hydrated organization profile starts clean and only real field or logo edits become dirty', () => {
    const {form, logo, detector} = profileForm({
        org_acronym: 'loaded acronym',
        org_description: 'Loaded description',
    });

    assert.equal(detector.isDirty(form), false);
    assert.equal(detector.getChanges(form).length, 0);

    form.elements[0].value = 'Edited acronym';
    assert.equal(detector.isDirty(form), true);

    form.elements[0].value = 'loaded acronym';
    assert.equal(detector.isDirty(form), false);

    logo.files = [{name: 'new-logo.png'}];
    assert.equal(detector.isDirty(form), true);

    logo.files = [];
    assert.equal(detector.isDirty(form), false);
});

test('validation redisplay keeps the persisted server baseline for retained old input', () => {
    const {form, detector} = profileForm(
        {org_acronym: 'retained edited value'},
        'server',
        {org_acronym: 'persisted value'}
    );

    assert.equal(detector.isDirty(form), true);
});
