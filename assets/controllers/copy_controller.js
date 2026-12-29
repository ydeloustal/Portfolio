/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

/** Bouton « Copier » de l'adresse email ; si le presse-papiers est refusé, l'adresse est sélectionnée. */
export default class extends Controller {
    static targets = ['source', 'button', 'status'];
    static values = { text: String };

    async copy() {
        const label = this.buttonTarget.querySelector('span');
        clearTimeout(this.timer);
        try {
            await navigator.clipboard.writeText(this.textValue);
            this.buttonTarget.classList.add('ok');
            label.textContent = 'Copié';
            this.statusTarget.textContent = 'Adresse email copiée';
        } catch (e) {
            const range = document.createRange();
            range.selectNodeContents(this.sourceTarget);
            const sel = getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
            label.textContent = 'Sélectionnée';
            this.statusTarget.textContent = 'Adresse sélectionnée : Ctrl+C pour la copier';
        }
        this.timer = setTimeout(() => {
            this.buttonTarget.classList.remove('ok');
            label.textContent = 'Copier';
            this.statusTarget.textContent = '';
        }, 2400);
    }

    disconnect() {
        clearTimeout(this.timer);
    }
}
