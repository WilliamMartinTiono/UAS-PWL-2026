import { rupiah, taxOf } from './format';

const form = document.querySelector('[data-purchase]');

if (form) {
    const rows = form.querySelector('[data-rows]');
    const template = form.querySelector('[data-row-template]');
    let next = rows.children.length;

    const update = () => {
        let subtotal = 0;

        rows.querySelectorAll('[data-row]').forEach((row) => {
            const line = (Number(row.querySelector('[data-quantity]').value) || 0) * (Number(row.querySelector('[data-price]').value) || 0);
            row.querySelector('[data-line-total]').textContent = rupiah(line);
            subtotal += line;
        });
        const tax = form.elements.ppn.checked ? taxOf(subtotal, Number(form.dataset.taxRate)) : 0;
        form.querySelector('[data-subtotal]').textContent = rupiah(subtotal);
        form.querySelector('[data-tax]').textContent = rupiah(tax);
        form.querySelector('[data-total]').textContent = rupiah(subtotal + tax);
    };

    form.querySelector('[data-add-row]').addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', next++));
        rows.lastElementChild.querySelector('[data-name]').focus();
        update();
    });

    rows.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-row]') && rows.children.length > 1) {
            event.target.closest('[data-row]').remove();
            update();
        }
    });

    rows.addEventListener('change', (event) => {
        if (!event.target.matches('[data-name]')) {
            return;
        }

        const known = [...document.querySelectorAll('#products option')].find((option) => option.value === event.target.value);
        const row = event.target.closest('[data-row]');

        if (known) {
            row.querySelector('[data-unit]').value = known.dataset.unit;
            row.querySelector('[data-price]').value ||= known.dataset.price;
            update();
        }
    });

    form.addEventListener('input', update);
    update();
}
