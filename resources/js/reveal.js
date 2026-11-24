/**
 * Padanan `whileInView` + `viewport={{ once: true }}` framer-motion di wia-umkm.
 * Elemen ber-atribut [data-reveal] mendapat .is-visible sekali saat terlihat.
 * Variabel CSS per elemen: --reveal-x/-y/-scale/-rotate/-duration/-delay.
 */
export default function initReveal(root = document) {
    const items = root.querySelectorAll('[data-reveal]:not(.is-visible)');
    if (!('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -100px 0px' },
    );
    items.forEach((el) => io.observe(el));
}
