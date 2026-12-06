function toCents(decimalString: string | number | null | undefined): bigint {
    const raw = String(decimalString ?? '0').trim();
    if (!/^-?\d+(?:\.\d+)?$/.test(raw)) {
        return 0n;
    }

    const negative = raw.startsWith('-');
    const clean = negative ? raw.slice(1) : raw;
    const [wholePart, fracPart = ''] = clean.split('.');
    const paddedFrac = `${fracPart}00`.slice(0, 2);
    const cents = BigInt(wholePart) * 100n + BigInt(paddedFrac);

    return negative ? -cents : cents;
}

export function sumDecimalStrings(values: Array<string | null | undefined>): string {
    const totalCents = values.reduce<bigint>((acc, val) => acc + toCents(val), 0n);
    const negative = totalCents < 0n;
    const abs = negative ? -totalCents : totalCents;
    const whole = abs / 100n;
    const frac = (abs % 100n).toString().padStart(2, '0');

    return `${negative ? '-' : ''}${whole.toString()}.${frac}`;
}

export function compareDecimalStrings(
    left: string | number | null | undefined,
    right: string | number | null | undefined,
): -1 | 0 | 1 {
    const leftCents = toCents(left);
    const rightCents = toCents(right);

    if (leftCents < rightCents) {
        return -1;
    }

    if (leftCents > rightCents) {
        return 1;
    }

    return 0;
}

export function formatRupiah(value: string | number | null | undefined): string {
    const raw = String(value ?? '0').trim();
    if (!/^-?\d+(?:\.\d+)?$/.test(raw)) {
        return 'Rp 0';
    }

    const negative = raw.startsWith('-');
    const clean = negative ? raw.slice(1) : raw;
    const [wholePart, fracPart = '00'] = clean.split('.');
    const formattedWhole = wholePart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const twoDigitFrac = `${fracPart}00`.slice(0, 2);
    const suffix = twoDigitFrac === '00' ? '' : `,${twoDigitFrac}`;

    return `${negative ? '-' : ''}Rp ${formattedWhole}${suffix}`;
}

export function splitDateParts(isoDate: string): { yearMonth: string; day: string } {
    return {
        yearMonth: isoDate.slice(0, 7),
        day: isoDate.slice(8, 10),
    };
}
