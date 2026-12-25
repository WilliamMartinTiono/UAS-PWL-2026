import { watchForBarcode } from './barcode-reader';
import { startCamera } from './camera';
import { rupiah, taxOf } from './format';

const root = document.querySelector('[data-pos]');

if (root) {
    const $ = (name) => root.querySelector(`[data-${name}]`);
    const strings = JSON.parse(root.dataset.strings);
    const taxRate = Number(root.dataset.taxRate);
    const cart = new Map();
    const number = (input) => Math.max(0, Math.floor(Number(input?.value) || 0));
    let total = 0;

    const say = (message = '') => {
        $('message').textContent = message;
        $('message').classList.toggle('hidden', !message);
    };

    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        node.className = className;
        node.textContent = text ?? '';

        return node;
    };

    const renderTotals = () => {
        const subtotal = [...cart.values()].reduce((sum, line) => sum + line.price * line.quantity, 0);
        const taxable = Math.max(0, subtotal - number($('discount')));
        const tax = taxOf(taxable, taxRate);
        const isCash = $('method').value === 'cash';
        total = taxable + tax;
        $('subtotal').textContent = rupiah(subtotal);
        $('tax').textContent = rupiah(tax);
        $('total').textContent = rupiah(total);
        $('cash-fields').classList.toggle('hidden', !isCash);
        $('change').textContent = rupiah(Math.max(0, number($('paid')) - total));

        if ($('pay')) {
            $('pay').disabled = !cart.size || number($('discount')) > subtotal || (isCash && number($('paid')) < total);
        }
    };

    const renderCart = () => {
        $('cart').replaceChildren(
            ...[...cart.values()].map((line) => {
                const row = document.createElement('tr');
                const name = element('td', 'font-semibold', line.name);
                name.append(element('span', 'text-steel block text-xs font-normal', line.code));
                const quantity = element('input', 'input w-16 text-center');
                quantity.type = 'number';
                quantity.min = 1;
                quantity.max = line.stock;
                quantity.value = line.quantity;
                quantity.setAttribute('aria-label', `${strings.quantity} ${line.name}`);
                quantity.addEventListener('change', () => {
                    const wanted = Math.max(1, number(quantity));
                    say(wanted > line.stock ? strings.maxStock : '');
                    line.quantity = Math.min(wanted, line.stock);
                    renderCart();
                });
                const cell = document.createElement('td');
                const step = (label, sign, change) => {
                    const button = element('button', 'btn btn-small size-10 p-0 text-lg', sign);
                    button.type = 'button';
                    button.disabled = change < 0 && line.quantity <= 1;
                    button.setAttribute('aria-label', `${label} ${line.name}`);
                    button.addEventListener('click', () => {
                        quantity.value = line.quantity + change;
                        quantity.dispatchEvent(new Event('change'));
                    });

                    return button;
                };
                const stepper = element('div', 'flex items-center gap-1');
                stepper.append(step(strings.less, '\u2212', -1), quantity, step(strings.more, '+', 1));
                cell.append(stepper);
                const remove = element('button', 'btn btn-small text-stop', strings.remove);
                remove.type = 'button';
                remove.addEventListener('click', () => {
                    cart.delete(line.id);
                    renderCart();
                });
                const last = element('td', 'num');
                last.append(remove);
                row.append(name, element('td', 'num', rupiah(line.price)), cell, element('td', 'num font-semibold', rupiah(line.price * line.quantity)), last);

                return row;
            }),
        );
        $('cart-empty').classList.toggle('hidden', cart.size > 0);
        renderTotals();
    };

    const add = (product) => {
        const line = cart.get(product.id);

        if (!product.price) return say(strings.noPrice);
        if (product.stock < 1) return say(strings.outOfStock);
        if (line && line.quantity >= product.stock) return say(strings.maxStock);

        say();
        cart.set(product.id, { ...product, quantity: (line?.quantity ?? 0) + 1 });
        renderCart();
    };

    const fetchProducts = async (params) => (await window.axios.get(root.dataset.productsUrl, { params })).data;

    const addByBarcode = async (barcode) => {
        try {
            const [product] = await fetchProducts({ barcode });
            product ? add(product) : say(strings.notFound);
        } catch {
            say(strings.failed);
        }
    };

    $('barcode').addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.value.trim()) {
            event.preventDefault();
            addByBarcode(event.target.value.trim());
            event.target.value = '';
        }
    });

    const renderItems = (products) => {
        $('item-list').replaceChildren(
            ...products.map((product) => {
                const card = element('button', 'border-line hover:border-series grid content-start gap-1 rounded-xl border p-2.5 transition-colors text-left text-sm disabled:opacity-50');
                card.type = 'button';
                card.disabled = product.stock < 1;

                if (product.photo) {
                    const image = element('img', 'aspect-square w-full rounded-lg object-cover');
                    image.src = product.photo;
                    image.alt = '';
                    image.loading = 'lazy';
                    card.append(image);
                } else {
                    card.append(element('span', 'bg-floor text-steel font-sign grid aspect-square w-full place-items-center rounded-lg text-4xl', product.name[0].toUpperCase()));
                }

                card.append(
                    element('span', 'font-semibold', product.name),
                    element('span', 'text-steel text-xs', product.code),
                    element('span', 'font-sign text-base font-semibold', rupiah(product.price)),
                    element('span', 'text-xs', `${strings.stock}: ${product.stock} ${product.unit}`),
                );
                card.addEventListener('click', () => {
                    add(product);
                    card.classList.add('bg-tag/40');
                    setTimeout(() => card.classList.remove('bg-tag/40'), 250);
                });

                return card;
            }),
        );

        if (!products.length) {
            $('item-list').append(element('p', 'text-steel col-span-full py-8 text-center', strings.notFound));
        }
    };

    let searchId = 0;
    const search = async () => {
        const id = ++searchId;

        try {
            const products = await fetchProducts({ q: $('item-search').value });

            if (id === searchId) {
                renderItems(products);
            }
        } catch {
            say(strings.failed);
        }
    };
    let timer;
    $('item-search').addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });
    $('add-item').addEventListener('click', () => {
        $('item-dialog').showModal();
        search();
    });

    let stopScan = null;
    $('scan').addEventListener('click', async () => {
        const dialog = $('scan-dialog');
        const video = dialog.querySelector('video');
        dialog.showModal();

        try {
            const stopCamera = await startCamera(video);
            const stopWatching = await watchForBarcode(video, (code) => {
                dialog.close();
                addByBarcode(code);
            });
            stopScan = () => {
                stopWatching();
                stopCamera();
            };

            if (!dialog.open) {
                stopScan();
            }
        } catch {
            dialog.close();
            say(strings.camera);
        }
    });
    $('scan-dialog').addEventListener('close', () => {
        stopScan?.();
        stopScan = null;
    });

    ['discount', 'paid', 'method'].forEach((name) => $(name).addEventListener('input', renderTotals));

    root.querySelectorAll('[data-cash]').forEach((button) => {
        button.addEventListener('click', () => {
            $('paid').value = button.dataset.cash === 'exact' ? total : button.dataset.cash;
            renderTotals();
        });
    });

    $('pay')?.addEventListener('click', async () => {
        $('pay').disabled = true;
        say();

        try {
            const { data } = await window.axios.post(root.dataset.storeUrl, {
                items: [...cart.values()].map(({ id, quantity }) => ({ product_id: id, quantity })),
                discount: number($('discount')),
                payment_method: $('method').value,
                paid: number($('paid')),
            });
            window.location.assign(data.receipt);
        } catch (error) {
            say(Object.values(error.response?.data?.errors ?? {})[0]?.[0] ?? strings.failed);
            renderTotals();
        }
    });

    renderCart();
}
