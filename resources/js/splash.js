/**
 * Splash pembuka Rendara — mengatur kapan & bagaimana splash keluar.
 *
 * - Intro berjalan murni CSS sejak frame pertama (lihat .rd-splash* di app.css).
 * - Keluar setelah minimal MIN_MS, menunggu font & gambar hero siap (maks MAX_WAIT_MS).
 * - Landing: wordmark & logo splash "terbang" ke posisi wordmark & logo hero (teknik FLIP,
 *   Web Animations API) lalu latar memudar — splash seolah berubah menjadi hero.
 * - Halaman tanpa hero (/peta): tirai naik.
 * - Klik/ketuk/tombol apa saja = lewati. Tanpa dependensi.
 */
const MIN_MS = 1450;
const MAX_WAIT_MS = 2600;
const EASE = 'cubic-bezier(0.65, 0, 0.35, 1)';
const STORAGE_KEY = 'rd-splash';

const root = document.documentElement;

const visibleTarget = (name) =>
    [...document.querySelectorAll(`[data-splash-target="${name}"]`)].find((el) => {
        if (!el.offsetParent && getComputedStyle(el).position !== 'fixed') return false;
        const r = el.getBoundingClientRect();
        return r.width > 0 && r.bottom > 0 && r.top < window.innerHeight;
    });

/** Transform yang memindahkan & menskalakan `from` agar menempati kotak `to` (berpusat). */
const flip = (from, to) => {
    const scale = to.width / from.width;
    const dx = to.left + to.width / 2 - (from.left + from.width / 2);
    const dy = to.top + to.height / 2 - (from.top + from.height / 2);
    return `translate(${dx}px, ${dy}px) scale(${scale})`;
};

const settled = (promise, ms) => Promise.race([promise, new Promise((r) => setTimeout(r, ms))]);

function finish(splash) {
    // Splash sudah mendarat di posisi hero (masih terlihat) — titik kait sebelum serah-terima
    window.dispatchEvent(new CustomEvent('rendara:splash-landed'));
    try {
        sessionStorage.setItem(STORAGE_KEY, '1');
    } catch {
        /* mode privat */
    }
    root.classList.add('rd-splash-handoff');
    root.classList.remove('rd-splash-on');
    requestAnimationFrame(() => splash.remove());
    window.dispatchEvent(new CustomEvent('rendara:splash-done'));
}

async function leave(splash, { fast = false } = {}) {
    if (splash.dataset.leaving) return;
    splash.dataset.leaving = '1';

    // Selesaikan intro CSS seketika bila dilewati
    if (fast) splash.getAnimations({ subtree: true }).forEach((a) => a.finish());

    const word = splash.querySelector('[data-splash="word"]');
    const mark = splash.querySelector('[data-splash="mark"]');
    const extras = splash.querySelectorAll('.rd-splash__route, .rd-splash__tagline');
    const bg = splash.querySelector('.rd-splash__bg');
    const targetWord = visibleTarget('word');
    const targetMark = visibleTarget('mark');
    const duration = fast ? 450 : 750;
    const animations = [];

    extras.forEach((el) =>
        animations.push(el.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateY(6px)' }], { duration: 220, fill: 'forwards' })),
    );

    if (targetWord && targetMark) {
        // Serah-terima ke hero (FLIP per elemen agar presisi di semua breakpoint)
        const options = { duration, easing: EASE, fill: 'forwards' };
        animations.push(word.animate([{ transform: 'none' }, { transform: flip(word.getBoundingClientRect(), targetWord.getBoundingClientRect()) }], options));
        animations.push(mark.animate([{ transform: 'none' }, { transform: flip(mark.getBoundingClientRect(), targetMark.getBoundingClientRect()) }], options));
        animations.push(bg.animate([{ opacity: 1 }, { opacity: 0 }], { duration: duration * 0.75, delay: duration * 0.25, easing: 'ease-out', fill: 'forwards' }));
    } else {
        // Tirai naik membuka halaman
        const stage = splash.querySelector('.rd-splash__stage');
        animations.push(stage.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateY(-24px) scale(0.96)' }], { duration: duration * 0.6, easing: 'ease-in', fill: 'forwards' }));
        animations.push(
            splash.animate(
                [
                    { transform: 'translateY(0)', borderRadius: '0 0 0 0' },
                    { transform: 'translateY(-100%)', borderRadius: '0 0 40px 40px' },
                ],
                { duration, delay: duration * 0.15, easing: EASE, fill: 'forwards' },
            ),
        );
        splash.style.overflow = 'hidden';
    }

    await Promise.all(animations.map((a) => a.finished.catch(() => {})));
    finish(splash);
}

export default function initSplash() {
    const splash = document.getElementById('rd-splash');
    if (!splash || !root.classList.contains('rd-splash-on')) {
        splash?.remove();
        return;
    }

    // Intro CSS mulai saat first paint; hitung durasi minimal dari sana
    const paint = performance.getEntriesByType?.('paint').find((e) => e.name === 'first-paint');
    const start = paint ? paint.startTime : performance.now();
    const skip = () => leave(splash, { fast: true });
    splash.addEventListener('click', skip, { once: true });
    window.addEventListener('keydown', skip, { once: true });

    const heroImage = document.querySelector('img[fetchpriority="high"]');
    const ready = Promise.all([
        document.fonts?.ready ?? Promise.resolve(),
        heroImage?.decode ? heroImage.decode().catch(() => {}) : Promise.resolve(),
    ]);

    settled(ready, MAX_WAIT_MS).then(() => {
        const wait = Math.max(0, MIN_MS - (performance.now() - start));
        setTimeout(() => leave(splash), wait);
    });
}
