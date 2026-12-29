import { Controller } from '@hotwired/stimulus';

/**
 * Premier écran : les trois projets mis en avant sont des fenêtres empilées. En choisir une la passe devant,
 * repeint la scène à sa couleur et change le bouton. Les positions sont en CSS, par rang (data-slot).
 */
export default class extends Controller {
    static targets = ['stage', 'window', 'button', 'open'];

    show(event) {
        this.select(event.currentTarget.dataset.p);
    }

    /** Clic sur une fenêtre : elle passe devant ; celle de devant s'ouvre. */
    front(event) {
        const { p, slot } = event.currentTarget.dataset;
        if (slot === '0') this.openTarget.click(); else this.select(p);
    }

    select(slug) {
        const button = this.buttonTargets.find((b) => b.dataset.p === slug);
        if (!button) return;
        let slot = 0;
        for (const w of this.windowTargets) {
            const front = w.dataset.p === slug;
            w.dataset.slot = front ? 0 : (slot += 1);
            if (front) this.openTarget.firstElementChild.replaceChildren(w.querySelector('template').content.cloneNode(true));
        }
        for (const b of this.buttonTargets) b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
        this.stageTarget.dataset.p = slug;
        this.openTarget.dataset.pm = slug;
        this.openTarget.href = this.openTarget.href.replace(/[^/]+$/, slug);
    }
}
