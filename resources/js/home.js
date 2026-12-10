/**
 * Jam besar di kepala beranda dan pengenalan 3 langkah (tampil sekali per browser).
 */
const ONBOARDING_KEY = 'sipinjam.onboarding.v1';

export function clock() {
    const format = () => {
        const now = new Date();
        return {
            time: now.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }),
            date: now.toLocaleDateString('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
        };
    };

    return {
        ...format(),
        _timer: null,
        init() {
            this._timer = setInterval(() => Object.assign(this, format()), 10_000);
        },
        destroy() {
            clearInterval(this._timer);
        },
    };
}

export function onboarding() {
    return {
        open: false,
        step: 0,
        steps: [
            { title: 'Pilih lantai dan jam', text: 'Pilih lantai di panel kiri (di HP: tombol Lt. 1–3), lalu geser penanda merah di strip waktu bawah denah. Batang abu-abu menunjukkan seberapa padat gedung tiap 30 menit.' },
            { title: 'Baca warna ruang', text: 'Putih bergaris hijau = kosong. Biru bergaris = sedang kuliah. Merah = dipinjam. Kuning bergaris putus = menunggu persetujuan. Abu gelap = perawatan.' },
            { title: 'Klik ruang, lalu Ajukan', text: 'Panel detail menampilkan jadwal ruang hari itu. Tekan "Ajukan peminjaman" — masuk dengan akun kampus bila diminta.' },
        ],
        init() {
            try {
                this.open = window.localStorage.getItem(ONBOARDING_KEY) !== 'done';
            } catch {
                this.open = false;
            }
            if (this.open) this.$nextTick(() => this.$refs.next?.focus());
        },
        next() {
            if (this.step < this.steps.length - 1) {
                this.step++;
            } else {
                this.finish();
            }
        },
        finish() {
            this.open = false;
            try {
                window.localStorage.setItem(ONBOARDING_KEY, 'done');
            } catch {
                // Penyimpanan diblokir: pengenalan tampil lagi lain kali, tidak masalah.
            }
        },
    };
}
