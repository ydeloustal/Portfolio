import { Controller } from '@hotwired/stimulus';

/**
 * Bascule clair / sombre, mémorisée dans le navigateur. Le nouveau thème s'étend en cercle depuis le bouton ;
 * sans View Transitions, ou si les animations sont réduites, il s'applique d'un coup.
 */
export default class extends Controller {
    connect() {
        this.sync();
    }

    toggle() {
        const root = document.documentElement;
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        const apply = () => {
            root.dataset.theme = theme;
            this.sync();
        };
        try { localStorage.setItem('theme', theme); } catch (e) { /* navigation privée */ }
        if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) { apply(); return; }

        this.running?.skipTransition();
        const { left, top, width, height } = this.element.getBoundingClientRect();
        const [x, y] = [left + width / 2, top + height / 2];
        const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
        // Pendant le balayage, les fondus de couleur de la page sont coupés : le cercle doit rester net.
        root.classList.add('theming');
        const run = this.running = document.startViewTransition(apply);
        run.ready.then(() => root.animate(
            { clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
            { duration: 620, easing: 'cubic-bezier(.65,0,.25,1)', pseudoElement: '::view-transition-new(root)' },
        )).catch(() => {}); // interrompue par un nouvel appui
        run.finished.finally(() => {
            if (this.running !== run) return;
            this.running = null;
            root.classList.remove('theming');
        });
    }

    sync() {
        const dark = document.documentElement.dataset.theme === 'dark';
        this.element.setAttribute('aria-label', dark ? 'Passer en thème clair' : 'Passer en thème sombre');
        this.element.title = this.element.getAttribute('aria-label');
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#17181b' : '#f1f1f3');
    }
}
