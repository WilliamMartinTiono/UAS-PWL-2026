import { startCamera } from './camera';

const fillForm = (dialog, action, values = {}) => {
    const form = dialog.querySelector('form');

    if (action) {
        form.action = action;
        form.elements._action.value = action;
    }

    for (const [name, value] of Object.entries(values)) {
        const input = form.elements[name];

        if (input && !name.startsWith('_') && input.type !== 'file') {
            input.value = value ?? '';
        }
    }
};

document.addEventListener('click', (event) => {
    const target = event.target.closest('button, [data-open]');

    if (!target) {
        return;
    }

    if (target.dataset.open) {
        const dialog = document.getElementById(target.dataset.open);
        fillForm(dialog, target.dataset.action, JSON.parse(target.dataset.values ?? '{}'));
        dialog.showModal();
    } else if ('close' in target.dataset) {
        target.closest('dialog').close();
    } else if (target.dataset.reveal) {
        const input = document.getElementById(target.dataset.reveal);
        const hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        target.textContent = hidden ? target.dataset.hide : target.dataset.show;
    } else if (target.dataset.toggle) {
        const hidden = document.getElementById(target.dataset.toggle).classList.toggle('hidden');
        target.setAttribute('aria-expanded', String(!hidden));
    } else if ('print' in target.dataset) {
        window.print();
    }
});

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;

    if (message) {
        event.preventDefault();
        const dialog = document.getElementById('confirm');
        const yes = dialog.querySelector('[data-confirm-yes]');
        dialog.querySelector('p').textContent = message;
        yes.textContent = event.submitter?.textContent.trim() || 'OK';
        // submit() skips this listener, so the question is asked once.
        yes.onclick = () => {
            yes.disabled = true;
            event.target.submit();
        };
        yes.disabled = false;
        dialog.showModal();
    }
});

document.querySelectorAll('[data-check-all]').forEach((box) => {
    box.addEventListener('change', () => {
        document.querySelectorAll(`input[name="${box.dataset.checkAll}"]`).forEach((item) => (item.checked = box.checked));
    });
});

if (document.body.dataset.reopen) {
    const { dialog: id, action, values } = JSON.parse(document.body.dataset.reopen);
    const dialog = document.getElementById(id);

    // Only ever post back to this application.
    if (dialog && (!action || new URL(action, location.href).origin === location.origin)) {
        fillForm(dialog, action, values);
        dialog.showModal();
    }
}

document.querySelectorAll('[data-clock]').forEach((clock) => {
    const format = new Intl.DateTimeFormat(clock.dataset.locale, { dateStyle: 'full', timeStyle: 'medium' });
    const tick = () => (clock.textContent = format.format(new Date()));
    tick();
    setInterval(tick, 1000);
});

document.querySelectorAll('[data-countdown]').forEach((element) => {
    const end = Date.now() + Number(element.dataset.countdown) * 1000;
    const tick = () => {
        const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        element.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;

        if (left === 0) {
            clearInterval(timer);
            element.parentElement.remove();
        }
    };
    const timer = setInterval(tick, 1000);
    tick();
});

document.querySelectorAll('[data-upload]').forEach((box) => {
    const input = box.querySelector('input[type=file]');
    const preview = box.querySelector('[data-preview]');
    const dialog = box.querySelector('[data-camera-dialog]');
    const video = dialog.querySelector('video');
    const error = dialog.querySelector('[data-camera-error]');
    let stop = null;

    input.addEventListener('change', () => {
        const file = input.files[0];
        URL.revokeObjectURL(preview.src);
        preview.classList.toggle('hidden', !file?.type.startsWith('image/'));

        if (file?.type.startsWith('image/')) {
            preview.src = URL.createObjectURL(file);
        }
    });

    box.querySelector('[data-camera]').addEventListener('click', async () => {
        error.classList.add('hidden');
        dialog.showModal();

        try {
            stop = await startCamera(video);

            if (!dialog.open) {
                stop();
            }
        } catch {
            error.classList.remove('hidden');
        }
    });
    dialog.addEventListener('close', () => {
        stop?.();
        stop = null;
    });
    box.querySelector('[data-camera-close]').addEventListener('click', () => dialog.close());
    box.querySelector('[data-camera-shot]').addEventListener('click', () => {
        if (!video.videoWidth) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        canvas.toBlob(
            (blob) => {
                const files = new DataTransfer();
                files.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
                input.files = files.files;
                input.dispatchEvent(new Event('change'));
                dialog.close();
            },
            'image/jpeg',
            0.9,
        );
    });
});

document.querySelectorAll('[data-chart]').forEach((chart) => {
    const tip = chart.querySelector('[data-tip]');
    const show = (bar) => {
        tip.querySelector('strong').textContent = bar.dataset.tipValue;
        tip.querySelector('span').textContent = bar.dataset.tipLabel;
        tip.classList.remove('hidden');
        const box = chart.getBoundingClientRect();
        const mark = bar.getBoundingClientRect();
        const left = mark.left - box.left + chart.scrollLeft + mark.width / 2 - tip.offsetWidth / 2;
        tip.style.left = `${Math.max(0, Math.min(left, chart.scrollWidth - tip.offsetWidth))}px`;
    };

    chart.querySelectorAll('[data-tip-value]').forEach((bar) => {
        bar.addEventListener('pointerenter', () => show(bar));
        bar.addEventListener('focus', () => show(bar));
        bar.addEventListener('pointerleave', () => tip.classList.add('hidden'));
        bar.addEventListener('blur', () => tip.classList.add('hidden'));
    });
});
