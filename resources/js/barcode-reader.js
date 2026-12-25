/**
 * Reads Code 128 and EAN-13 / UPC-A from one row of brightness values (0-255).
 * Used where the browser has no built-in BarcodeDetector, such as Chrome on Windows.
 */
const CODE128 =
    '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232'
        .split(' ')
        .map((widths) => [...widths].map(Number));
const EAN_L = ['3211', '2221', '2122', '1411', '1132', '1231', '1114', '1312', '1213', '3112'].map((widths) => [...widths].map(Number));
const EAN_G = EAN_L.map((widths) => [...widths].reverse());
const EAN_FIRST = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

/** Index of the pattern closest to these run lengths, or -1 when none is close enough. */
const match = (runs, start, patterns, modules) => {
    const size = patterns[0].length;
    let total = 0;

    for (let i = 0; i < size; i++) {
        total += runs[start + i] ?? NaN;
    }

    if (!(total > 0)) {
        return -1;
    }

    const unit = total / modules;
    let best = -1;
    let bestError = 0.25 * modules;

    patterns.forEach((pattern, index) => {
        let error = 0;

        for (let i = 0; i < size; i++) {
            error += Math.abs(runs[start + i] / unit - pattern[i]);
        }

        if (error < bestError) {
            bestError = error;
            best = index;
        }
    });

    return best;
};

const decode128 = (runs, start) => {
    const first = match(runs, start, CODE128, 11);

    // Start codes A, B, C. A quiet zone must come first.
    if (first < 103 || runs[start - 1] < (runs[start] / 2) * 5) {
        return null;
    }

    const values = [first];

    for (let position = start + 6; position + 6 < runs.length; position += 6) {
        // The stop code has the widths 2331112. Other symbols can look similar, so the checksum decides.
        if (values.length > 2 && match(runs, position, [[2, 3, 3, 1, 1, 1, 2]], 13) === 0) {
            const content = values.slice(0, -1);
            const sum = content.reduce((carry, value, index) => carry + value * Math.max(1, index), 0);

            if (sum % 103 === values.at(-1)) {
                return text128(content);
            }
        }

        const value = match(runs, position, CODE128, 11);

        if (value < 0 || value > 102) {
            return null;
        }

        values.push(value);
    }

    return null;
};

const text128 = ([start, ...values]) => {
    let set = 'ABC'[start - 103];
    let text = '';

    for (const value of values) {
        if (set === 'C') {
            if (value < 100) text += String(value).padStart(2, '0');
            else if (value === 100) set = 'B';
            else if (value === 101) set = 'A';
        } else if (value < 96) {
            text += String.fromCharCode(set === 'A' && value >= 64 ? value - 64 : value + 32);
        } else if (value === 99) set = 'C';
        else if (value === 100 && set === 'A') set = 'B';
        else if (value === 101 && set === 'B') set = 'A';
        else if (value !== 102) return null; // Shift and extended characters are not used on product labels.
    }

    return text || null;
};

const decodeEan13 = (runs, start) => {
    // 3 guard + 24 left + 5 centre + 24 right + 3 guard runs.
    if (start + 59 > runs.length) {
        return null;
    }

    let total = 0;

    for (let i = 0; i < 59; i++) {
        total += runs[start + i];
    }

    const unit = total / 95;
    const guards = [0, 1, 2, 27, 28, 29, 30, 31, 56, 57, 58];

    if (runs[start - 1] < unit * 5 || guards.some((i) => runs[start + i] > unit * 1.9 || runs[start + i] < unit * 0.3)) {
        return null;
    }

    let digits = '';
    let parity = '';

    for (let i = 0; i < 6; i++) {
        const value = match(runs, start + 3 + i * 4, [...EAN_L, ...EAN_G], 7);

        if (value < 0) return null;
        digits += value % 10;
        parity += value < 10 ? 'L' : 'G';
    }

    for (let i = 0; i < 6; i++) {
        const value = match(runs, start + 32 + i * 4, EAN_L, 7);

        if (value < 0) return null;
        digits += value;
    }

    const first = EAN_FIRST.indexOf(parity);

    if (first < 0) {
        return null;
    }

    const code = `${first}${digits}`;
    const sum = [...code].reduce((carry, digit, i) => carry + Number(digit) * (i % 2 ? 3 : 1), 0);

    return sum % 10 === 0 ? code : null;
};

/** Run lengths alternating light, dark, light... with sub-pixel edges. */
const toRuns = (row) => {
    const radius = Math.max(8, Math.round(row.length / 24));
    const sums = new Float64Array(row.length + 1);
    row.forEach((value, i) => (sums[i + 1] = sums[i] + value));

    const signal = Array.from(row, (value, i) => {
        const from = Math.max(0, i - radius);
        const to = Math.min(row.length, i + radius + 1);

        // Slightly below the local average, so plain paper does not flicker between light and dark.
        return value - (sums[to] - sums[from]) / (to - from) + 6;
    });
    const runs = [];
    let edge = 0;
    let dark = false;

    for (let i = 1; i < signal.length; i++) {
        if (signal[i] < 0 !== dark) {
            const position = i - 1 + signal[i - 1] / (signal[i - 1] - signal[i] || 1);
            runs.push(position - edge);
            edge = position;
            dark = !dark;
        }
    }

    runs.push(row.length - edge);

    return runs;
};

export const decodeRow = (row) => {
    const runs = toRuns(row);

    for (const direction of [runs, [...(runs.length % 2 ? runs : [...runs, 0])].reverse()]) {
        for (let start = 1; start < direction.length; start += 2) {
            const code = decode128(direction, start) ?? decodeEan13(direction, start);

            if (code) {
                return code;
            }
        }
    }

    return null;
};

/** Watch a playing video and call back once with the first code seen twice in a row. */
export const watchForBarcode = async (video, onFound) => {
    let detector = null;

    if ('BarcodeDetector' in window) {
        const wanted = ['code_128', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_39', 'qr_code'];
        const formats = (await window.BarcodeDetector.getSupportedFormats().catch(() => [])).filter((format) => wanted.includes(format));
        detector = formats.length ? new window.BarcodeDetector({ formats }) : null;
    }

    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    let running = true;
    let last = null;

    const read = async () => {
        if (detector) {
            return (await detector.detect(video).catch(() => []))[0]?.rawValue ?? null;
        }

        canvas.width = video.videoWidth;
        canvas.height = 1;

        for (let i = -4; i <= 4; i++) {
            const y = Math.round(video.videoHeight * (0.5 + i * 0.05));
            // Average a few lines to calm camera noise.
            context.drawImage(video, 0, y, video.videoWidth, 4, 0, 0, video.videoWidth, 1);
            const { data } = context.getImageData(0, 0, canvas.width, 1);
            const row = new Float32Array(canvas.width);

            for (let x = 0; x < row.length; x++) {
                row[x] = data[x * 4] * 0.3 + data[x * 4 + 1] * 0.59 + data[x * 4 + 2] * 0.11;
            }

            const code = decodeRow(row);

            if (code) {
                return code;
            }
        }

        return null;
    };

    const loop = async () => {
        if (!running) {
            return;
        }

        const code = video.videoWidth ? await read() : null;

        if (running && code && code === last) {
            running = false;
            onFound(code);

            return;
        }

        last = code ?? last;
        setTimeout(loop, 80);
    };
    loop();

    return () => (running = false);
};
