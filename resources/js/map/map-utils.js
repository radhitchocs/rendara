/**
 * Port dari wia-umkm: src/hooks/useUmkmUtils.ts + logika jam di
 * src/components/map/sidebar/UmkmDetailContent.tsx (OperatingHours).
 */

export const DAYS = [
    { id: 'senin', label: 'Senin' },
    { id: 'selasa', label: 'Selasa' },
    { id: 'rabu', label: 'Rabu' },
    { id: 'kamis', label: 'Kamis' },
    { id: 'jumat', label: 'Jumat' },
    { id: 'sabtu', label: 'Sabtu' },
    { id: 'minggu', label: 'Minggu' },
];

const DAYS_BY_WEEKDAY = { Sun: 'minggu', Mon: 'senin', Tue: 'selasa', Wed: 'rabu', Thu: 'kamis', Fri: 'jumat', Sat: 'sabtu' };

// Jam buka mitra dalam WIB — sama dengan perhitungan server (App\Casts\OpeningHours::isOpenAt)
const WIB = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Jakarta', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });

const wibNow = () => {
    const parts = Object.fromEntries(WIB.formatToParts(new Date()).map((p) => [p.type, p.value]));
    return { dayId: DAYS_BY_WEEKDAY[parts.weekday], minutes: Number(parts.hour) * 60 + Number(parts.minute) };
};

const toMinutes = (time) => {
    const [h, m] = String(time).split(':').map(Number);
    return h * 60 + m;
};

const previousDayId = (dayId) => DAYS[(DAYS.findIndex((d) => d.id === dayId) + 6) % 7].id;

/** Warna tipe (satu warna per tipe, diambil dari palet kategori wia-umkm). */
export const TYPE_META = {
    car: { label: 'Mobil', color: 'bg-type-car', hex: '#FF6B35', icon: 'car' },
    motorcycle: { label: 'Motor', color: 'bg-type-motorcycle', hex: '#0EA5E9', icon: 'motorbike' },
    both: { label: 'Mobil & Motor', color: 'bg-type-both', hex: '#6366F1', icon: 'car' },
};

/** Palet kategori wia-umkm (Makanan, Minuman, Jasa, Kesehatan, Pendidikan). */
export const CATEGORY_PALETTE = ['bg-cat-1', 'bg-cat-2', 'bg-cat-3', 'bg-cat-4', 'bg-cat-5'];

export const currentDayId = () => wibNow().dayId;

/** Label satu hari: "08:00 - 20:00", "24 jam", atau "Tutup". */
export const formatHours = (day) => (!day || day.closed ? 'Tutup' : day.all_day ? '24 jam' : `${day.open} - ${day.close}`);

/** Jam buka kemarin yang melewati tengah malam dan masih berjalan (mis. 20:00 - 02:00). */
const openFromYesterday = (hours, { dayId, minutes }) => {
    const prev = hours?.[previousDayId(dayId)];
    return Boolean(prev && !prev.closed && !prev.all_day && toMinutes(prev.close) < toMinutes(prev.open) && minutes < toMinutes(prev.close));
};

const openToday = (today, { minutes }) => {
    if (!today || today.closed) return false;
    if (today.all_day) return true;
    const open = toMinutes(today.open);
    const close = toMinutes(today.close);
    return close > open ? minutes >= open && minutes < close : minutes >= open;
};

export const isOpenNow = (hours) => {
    const now = wibNow();
    return openToday(hours?.[now.dayId], now) || openFromYesterday(hours, now);
};

/**
 * Teks status hari ini seperti getStatusText() wia-umkm.
 * @returns {{ text: string, tone: 'red'|'orange'|null, suffix: string }}
 */
export const todayStatus = (hours) => {
    const now = wibNow();
    const today = hours?.[now.dayId];
    if (today?.all_day) return { text: 'Buka 24 jam', tone: null, suffix: '' };
    if (openToday(today, now)) return { text: formatHours(today), tone: null, suffix: '' };
    if (openFromYesterday(hours, now)) {
        return { text: `Buka hingga ${hours[previousDayId(now.dayId)].close}`, tone: null, suffix: '' };
    }
    if (today && !today.closed && now.minutes < toMinutes(today.open)) {
        return { text: 'Tutup', tone: 'orange', suffix: ` (${formatHours(today)})` };
    }
    return { text: 'Tutup', tone: 'red', suffix: '' };
};

export const formatRupiah = (value) =>
    value == null ? '-' : `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}`;

/** 62812… → 0812… (formatPhoneNumber wia-umkm). */
export const formatPhone = (phone) => {
    if (!phone) return '';
    const cleaned = String(phone).replace(/[^0-9]/g, '');
    return cleaned.startsWith('62') ? `0${cleaned.slice(2)}` : String(phone);
};

export const whatsappUrl = (number) => `https://wa.me/${String(number || '').replace(/\D/g, '')}`;

export const instagramUrl = (handle) => `https://instagram.com/${String(handle || '').replace(/^@/, '')}`;

export const directionsUrl = (p) =>
    `https://www.google.com/maps/dir/?api=1&destination=${p.latitude},${p.longitude}`;

export const searchUrl = (p) => `https://www.google.com/maps/search/?api=1&query=${p.latitude},${p.longitude}`;
