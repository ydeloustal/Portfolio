import { Controller } from '@hotwired/stimulus';

const NAMES = { ui: 'Interface', api: 'API', db: 'Données' };

/** Tuiles « réglages rapides » : n'affiche que les projets qui touchent toutes les couches activées. */
export default class extends Controller {
    static targets = ['tile', 'card', 'chips', 'text', 'none'];

    connect() {
        this.defaultText = this.textTarget.textContent;
    }

    toggle(event) {
        const tile = event.currentTarget;
        tile.setAttribute('aria-pressed', tile.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
        this.apply();
    }

    clear() {
        this.tileTargets.forEach((t) => t.setAttribute('aria-pressed', 'false'));
        this.apply();
    }

    apply() {
        const on = this.tileTargets.filter((t) => t.getAttribute('aria-pressed') === 'true').map((t) => t.dataset.key);
        let n = 0;
        this.cardTargets.forEach((card) => {
            const layers = card.dataset.layers.split(' ');
            const ok = on.every((k) => layers.includes(k));
            card.hidden = !ok;
            if (ok) n++;
        });
        this.noneTarget.hidden = n > 0;
        this.chipsTarget.replaceChildren();
        if (!on.length) {
            this.textTarget.textContent = this.defaultText;
            return;
        }
        on.forEach((k) => {
            const chip = document.createElement('span');
            chip.textContent = NAMES[k];
            this.chipsTarget.append(chip);
        });
        const clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'clear';
        clear.textContent = 'Tout afficher';
        clear.addEventListener('click', () => this.clear());
        this.chipsTarget.append(clear);
        const s = n > 1 ? 's' : '';
        this.textTarget.textContent = `${n} projet${s} avec ${on.map((k) => NAMES[k].toLowerCase()).join(' + ')}.`;
    }
}
