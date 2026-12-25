/**
 * Replaces the browser's own <datalist> popup, which can appear in the wrong place, with a searchable
 * dropdown under the field. Any value can still be typed. Works for rows added later too.
 */
const popup = document.createElement('ul');
popup.id = 'combobox-list';
popup.role = 'listbox';
popup.popover = 'manual';
popup.className = 'border-line text-rack fixed inset-auto m-0 max-h-64 overflow-y-auto rounded-xl border bg-white p-1 text-[15px] shadow-float';
document.body.append(popup);

let field = null;
let active = -1;

const optionsOf = (input) => [...(document.getElementById(input.dataset.combobox)?.options ?? [])].map((option) => option.value);

const place = () => {
    if (!field) {
        return;
    }

    const box = field.getBoundingClientRect();
    const below = window.innerHeight - box.bottom - 12;
    const above = box.top - 12;
    const openUp = below < 160 && above > below;
    popup.style.width = `${box.width}px`;
    popup.style.left = `${box.left}px`;
    popup.style.maxHeight = `${Math.min(256, openUp ? above : below)}px`;
    popup.style.top = openUp ? 'auto' : `${box.bottom + 4}px`;
    popup.style.bottom = openUp ? `${window.innerHeight - box.top + 4}px` : 'auto';
};

const close = () => {
    if (popup.matches(':popover-open')) {
        popup.hidePopover();
    }

    field?.setAttribute('aria-expanded', 'false');
    field?.removeAttribute('aria-activedescendant');
    active = -1;
};

const highlight = (index) => {
    active = index;
    [...popup.children].forEach((item, i) => {
        item.setAttribute('aria-selected', String(i === index));
        item.classList.toggle('bg-tag/40', i === index);
    });
    popup.children[index]?.scrollIntoView({ block: 'nearest' });
    field.setAttribute('aria-activedescendant', popup.children[index]?.id ?? '');
};

const choose = (value) => {
    field.value = value;
    field.dispatchEvent(new Event('input', { bubbles: true }));
    field.dispatchEvent(new Event('change', { bubbles: true }));
    close();
};

const open = (search) => {
    const term = search.trim().toLowerCase();
    const matches = optionsOf(field).filter((value) => value.toLowerCase().includes(term));

    if (!matches.length) {
        return close();
    }

    popup.replaceChildren(
        ...matches.map((value, i) => {
            const item = document.createElement('li');
            item.id = `combobox-option-${i}`;
            item.role = 'option';
            item.className = 'hover:bg-floor cursor-pointer rounded-lg px-3 py-2';
            item.textContent = value;

            return item;
        }),
    );

    if (!popup.matches(':popover-open')) {
        popup.showPopover();
    }

    field.setAttribute('aria-expanded', 'true');
    active = -1;
    field.removeAttribute('aria-activedescendant');
    popup.scrollTop = 0;
    place();
};

// Taking over before the first click keeps the browser's own popup from opening.
const adopt = (input) => {
    input.dataset.combobox = input.getAttribute('list');
    input.removeAttribute('list');
    input.autocomplete = 'off';
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', popup.id);
    input.classList.add('combobox');
};
const adoptAll = () => document.querySelectorAll('input[list]').forEach(adopt);
adoptAll();
new MutationObserver(adoptAll).observe(document.body, { childList: true, subtree: true });

document.addEventListener('click', (event) => {
    if (event.target.matches('input[data-combobox]')) {
        field = event.target;
        // A click shows every choice, also when the field is already filled.
        open('');
    }
});

document.addEventListener('input', (event) => {
    if (event.isTrusted && event.target.matches('input[data-combobox]')) {
        field = event.target;
        open(field.value);
    }
});

document.addEventListener('keydown', (event) => {
    if (!event.target.matches?.('input[data-combobox]')) {
        return;
    }

    field = event.target;
    const isOpen = popup.matches(':popover-open');

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();

        if (!isOpen) {
            open('');
        }

        const count = popup.children.length;

        if (popup.matches(':popover-open')) {
            highlight(event.key === 'ArrowDown' ? (active + 1) % count : (Math.max(active, 0) - 1 + count) % count);
        }
    } else if (event.key === 'Enter' && isOpen && active >= 0) {
        event.preventDefault();
        choose(popup.children[active].textContent);
    } else if (event.key === 'Escape' && isOpen) {
        event.preventDefault();
        close();
    }
});

// Keep focus in the field while the list is clicked or scrolled.
popup.addEventListener('mousedown', (event) => event.preventDefault());
popup.addEventListener('click', (event) => {
    const item = event.target.closest('li');

    if (item) {
        choose(item.textContent);
    }
});
document.addEventListener('focusout', (event) => {
    if (event.target === field) {
        close();
    }
});
window.addEventListener('resize', place);
document.addEventListener('scroll', (event) => event.target !== popup && place(), true);
