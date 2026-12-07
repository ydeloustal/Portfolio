import { Controller } from '@hotwired/stimulus';

/** Recherche texte et filtre par langage sur « Tous les projets ». */
export default class extends Controller {
    static targets = ['query', 'lang', 'row', 'results', 'empty'];

    apply() {
        const q = this.queryTarget.value.trim().toLowerCase();
        const lang = this.langTarget.value;
        let n = 0;
        this.rowTargets.forEach((row) => {
            const ok = (!q || row.textContent.toLowerCase().includes(q)) && (!lang || row.dataset.langs.split('|').includes(lang));
            row.hidden = !ok;
            if (ok) n++;
        });
        const s = n > 1 ? 's' : '';
        this.resultsTarget.innerHTML = `<b>${n}</b> projet${s}${q || lang ? ' trouvé' + s : ''}`;
        this.emptyTarget.hidden = n > 0;
    }
}
