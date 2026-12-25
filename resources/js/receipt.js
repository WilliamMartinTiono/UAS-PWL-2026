const text = document.querySelector('[data-receipt-text]')?.value;
const message = document.querySelector('[data-receipt-message]');

const say = (content) => {
    message.textContent = content;
    message.classList.remove('hidden');
};

document.querySelector('[data-share]')?.addEventListener('click', async () => {
    if (navigator.share) {
        await navigator.share({ title: document.title, text }).catch(() => {});

        return;
    }

    await navigator.clipboard.writeText(text);
    say(message.dataset.copied);
});

/** Services used by common Bluetooth LE receipt printers. */
const PRINTER_SERVICES = [
    '000018f0-0000-1000-8000-00805f9b34fb',
    '0000ff00-0000-1000-8000-00805f9b34fb',
    '0000ffe0-0000-1000-8000-00805f9b34fb',
    'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
    '49535343-fe7d-4ae5-8fa9-9fafd205e455',
];

const print = async (content) => {
    const device = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: PRINTER_SERVICES });
    const server = await device.gatt.connect();

    try {
        for (const service of await server.getPrimaryServices()) {
            const output = (await service.getCharacteristics()).find(({ properties }) => properties.write || properties.writeWithoutResponse);

            if (!output) {
                continue;
            }

            // ESC @ resets the printer. The blank lines push the paper past the tear bar.
            const plain = content.normalize('NFKD').replace(/[^\x20-\x7e\n]/g, '');
            const bytes = new Uint8Array([0x1b, 0x40, ...new TextEncoder().encode(`${plain}\n\n\n\n`)]);

            for (let i = 0; i < bytes.length; i += 20) {
                const chunk = bytes.slice(i, i + 20);
                await (output.properties.write ? output.writeValueWithResponse(chunk) : output.writeValueWithoutResponse(chunk));
            }

            return;
        }

        throw new Error('No writable printer service');
    } finally {
        device.gatt.disconnect();
    }
};

document.querySelectorAll('[data-bluetooth]').forEach((button) => {
    button.addEventListener('click', async () => {
        if (!navigator.bluetooth) {
            return say(button.dataset.unsupported);
        }

        try {
            await print(text);
        } catch (error) {
            // NotFoundError means the person closed the device picker.
            if (error.name !== 'NotFoundError') {
                say(button.dataset.failed);
            }
        }
    });
});
