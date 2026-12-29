import { Controller } from '@hotwired/stimulus';

/**
 * Projets superposés sur téléphone : tout l'effet est en CSS (position: sticky). Ce contrôleur ne sert que si un
 * panneau est plus haut que l'écran, par exemple avec un texte agrandi : il le laisse alors défiler jusqu'à sa fin
 * avant de se fixer, pour que rien ne soit recouvert sans avoir été lu.
 */
export default class extends Controller {
    connect() {
        this.observer = new ResizeObserver(() => this.measure());
        this.element.querySelectorAll('.case').forEach((c) => this.observer.observe(c));
        this.onResize = () => this.measure();
        addEventListener('resize', this.onResize);
    }

    disconnect() {
        this.observer.disconnect();
        removeEventListener('resize', this.onResize);
    }

    measure() {
        this.element.querySelectorAll('.case').forEach((c) => {
            if (getComputedStyle(c).position !== 'sticky') return;
            const lift = parseFloat(c.style.getPropertyValue('--lift')) || 0;
            const top = parseFloat(getComputedStyle(c).top) + lift;
            const next = Math.max(0, Math.ceil(top + c.offsetHeight - innerHeight));
            if (next !== lift) c.style.setProperty('--lift', next + 'px');
        });
    }
}
