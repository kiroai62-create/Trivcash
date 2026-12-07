/*
 * TrivCash progressive enhancement. Every page works without JavaScript;
 * this file only adds conveniences. It uses data-* attributes instead of
 * inline handlers so the Content-Security-Policy can forbid inline script.
 */

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

// Mobile navigation drawer / disclosure toggles.
function initToggles() {
    $$('[data-toggle]').forEach((btn) => {
        const target = document.getElementById(btn.dataset.toggle);
        if (!target) return;
        btn.addEventListener('click', () => {
            const open = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', String(!open));
            target.hidden = open;
            if (!open) {
                const focusable = target.querySelector('a, button, input, select, textarea');
                focusable?.focus();
            }
        });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        $$('[data-toggle][aria-expanded="true"]').forEach((btn) => {
            const target = document.getElementById(btn.dataset.toggle);
            if (target && target.dataset.dismissible !== 'false') {
                btn.setAttribute('aria-expanded', 'false');
                target.hidden = true;
                btn.focus();
            }
        });
    });
}

// Confirmation dialogs for destructive actions: <form data-confirm="Delete this card?">
function initConfirm() {
    const dialog = document.getElementById('confirm-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const message = $('[data-confirm-message]', dialog);
    const ok = $('[data-confirm-ok]', dialog);
    const cancel = $('[data-confirm-cancel]', dialog);
    let pending = null;

    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            pending = form;
            message.textContent = form.dataset.confirm;
            ok.textContent = form.dataset.confirmLabel || 'Confirm';
            dialog.showModal();
            cancel.focus();
        });
    });
    ok.addEventListener('click', () => {
        dialog.close();
        if (pending) {
            pending.dataset.confirmed = '1';
            pending.requestSubmit ? pending.requestSubmit() : pending.submit();
        }
    });
    cancel.addEventListener('click', () => {
        dialog.close();
        pending = null;
    });
}

// Prevent double submission and show a busy state.
function initSubmitGuard() {
    $$('form:not([data-no-guard])').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const btn = e.submitter || $('button[type="submit"]', form);
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            if (btn) {
                btn.setAttribute('aria-busy', 'true');
                btn.dataset.originalText = btn.textContent;
                if (btn.dataset.busyText) btn.textContent = btn.dataset.busyText;
            }
            setTimeout(() => {
                form.dataset.submitting = '0';
                btn?.removeAttribute('aria-busy');
            }, 8000);
        });
    });
}

// Show or hide dependent fields: <div data-show-when="field_name" data-show-value="a,b">
function initDependentFields() {
    $$('[data-show-when]').forEach((block) => {
        const name = block.dataset.showWhen;
        const values = (block.dataset.showValue || '').split(',');
        const inputs = $$(`[name="${name}"]`);
        const update = () => {
            const current = inputs.find((i) => (i.type === 'radio' || i.type === 'checkbox' ? i.checked : true));
            const value = current ? (current.type === 'checkbox' ? (current.checked ? '1' : '0') : current.value) : '';
            const show = values.includes(value);
            block.hidden = !show;
            $$('input, select, textarea', block).forEach((el) => (el.disabled = !show));
        };
        inputs.forEach((i) => i.addEventListener('change', update));
        update();
    });
}

// Auto-dismiss toasts.
function initToasts() {
    $$('[data-toast]').forEach((toast) => {
        const close = $('[data-toast-close]', toast);
        close?.addEventListener('click', () => toast.remove());
        if (toast.dataset.toast !== 'sticky') setTimeout(() => toast.remove(), 7000);
    });
}

// Client-side table filter for long admin lists: <input data-filter-table="table-id">
function initTableFilter() {
    $$('[data-filter-table]').forEach((input) => {
        const table = document.getElementById(input.dataset.filterTable);
        if (!table) return;
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            $$('tbody tr', table).forEach((tr) => {
                tr.hidden = q !== '' && !tr.textContent.toLowerCase().includes(q);
            });
        });
    });
}

// Copy to clipboard: <button data-copy="#recovery-codes">
function initCopy() {
    $$('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const el = $(btn.dataset.copy);
            if (!el || !navigator.clipboard) return;
            await navigator.clipboard.writeText(el.innerText.trim());
            const old = btn.textContent;
            btn.textContent = 'Copied';
            setTimeout(() => (btn.textContent = old), 2000);
        });
    });
}

// Compare page: limit selection to N items: <form data-max-checked="4">
function initMaxChecked() {
    $$('[data-max-checked]').forEach((form) => {
        const max = Number(form.dataset.maxChecked);
        const boxes = $$('input[type="checkbox"][data-limited]', form);
        const status = $('[data-max-status]', form);
        const update = () => {
            const count = boxes.filter((b) => b.checked).length;
            boxes.forEach((b) => (b.disabled = !b.checked && count >= max));
            if (status) status.textContent = `${count} of ${max} selected`;
        };
        boxes.forEach((b) => b.addEventListener('change', update));
        update();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initToggles();
    initConfirm();
    initSubmitGuard();
    initDependentFields();
    initToasts();
    initTableFilter();
    initCopy();
    initMaxChecked();
});
