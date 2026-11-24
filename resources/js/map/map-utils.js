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

const DAYS_BY_INDEX = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

/** Warna tipe (satu warna per tipe, diambil dari palet kategori wia-umkm). */
export const TYPE_META = {
    car: { label: 'Mobil', color: 'bg-type-car', hex: '#FF6B35', icon: 'car' },
    motorcycle: { label: 'Motor', color: 'bg-type-motorcycle', hex: '#0EA5E9', icon: 'motorbike' },
    both: { label: 'Mobil & Motor', color: 'bg-type-both', hex: '#6366F1', icon: 'car' },
};

/** Palet kategori wia-umkm (Makanan, Minuman, Jasa, Kesehatan, Pendidikan). */
export const CATEGORY_PALETTE = ['bg-cat-1', 'bg-cat-2', 'bg-cat-3', 'bg-cat-4', 'bg-cat-5'];

export const currentDayId = () => DAYS_BY_INDEX[new Date().getDay()];

export const currentTime = () => {
    const now = new Date();
    return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
};

/** Sama dengan isOpenNow() wia-umkm (waktu lokal peramban). */
export const isOpenNow = (hours) => {
    const today = hours?.[currentDayId()];
    if (!today || today.closed || !today.open || !today.close) return false;
    const toMin = (t) => {
        const [h, m] = t.split(':').map(Number);
        return h * 60 + m;
    };
    const now = new Date();
    const cur = now.getHours() * 60 + now.getMinutes();
    return cur >= toMin(today.open) && cur <= toMin(today.close);
};

/**
 * Teks status hari ini seperti getStatusText() wia-umkm.
 * @returns {{ text: string, tone: 'red'|'orange'|null, suffix: string }}
 */
export const todayStatus = (hours) => {
    const today = hours?.[currentDayId()];
    const now = currentTime();
    if (!today || today.closed) return { text: 'Tutup', tone: 'red', suffix: '' };
    if (today.open && now < today.open) {
        return { text: 'Tutup', tone: 'orange', suffix: ` (${today.open} - ${today.close})` };
    }
    if (today.close && !(now < today.close)) return { text: 'Tutup', tone: 'red', suffix: '' };
    return { text: `${today.open || ''} - ${today.close || ''}`, tone: null, suffix: '' };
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

export const instagramUrl = (handle) => `https://instagram.com/${String(handle || '').replace('@', '')}`;

export const directionsUrl = (p) =>
    `https://www.google.com/maps/dir/?api=1&destination=${p.latitude},${p.longitude}`;

export const searchUrl = (p) => `https://www.google.com/maps/search/?api=1&query=${p.latitude},${p.longitude}`;
