/**
 * Format nilai laporan — dipakai pratinjau Excel dan PDF agar tampilannya sama.
 * Tipe kolom berasal dari App\Filament\Reports\ReportColumn.
 */
const INTEGER = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const ONE_DECIMAL = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

export const NUMERIC_TYPES = ['int', 'decimal', 'money', 'percent'];

export function formatValue(value, type) {
    if (value === null || value === undefined || value === '') return '';

    switch (type) {
        case 'money':
            return `Rp${INTEGER.format(Math.round(Number(value)))}`;
        case 'int':
            return INTEGER.format(Number(value));
        case 'decimal':
            return ONE_DECIMAL.format(Number(value));
        case 'percent':
            return `${ONE_DECIMAL.format(Number(value))}%`;
        case 'date': {
            const [y, m, d] = String(value).split('-');
            return `${d}/${m}/${y}`;
        }
        case 'bool':
            return value ? 'Ya' : 'Tidak';
        default:
            return String(value);
    }
}

/** 0 → A, 25 → Z, 26 → AA (judul kolom lembar Excel). */
export function columnLetter(index) {
    let letter = '';
    for (let n = index + 1; n > 0; n = Math.floor((n - 1) / 26)) {
        letter = String.fromCharCode(65 + ((n - 1) % 26)) + letter;
    }
    return letter;
}
