export const rupiah = (amount) => `${amount < 0 ? '-' : ''}Rp${Math.abs(Math.round(amount)).toLocaleString('id-ID')}`;

/** Matches the rounding used on the server. */
export const taxOf = (amount, rate) => Math.round((amount * rate) / 100);
