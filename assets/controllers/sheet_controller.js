import { Controller } from '@hotwired/stimulus';

/** Fiches projet : panneau natif <dialog> (Échap ferme, le focus revient sur la carte). */
export default class extends Controller {
    open(event) {
        const dialog = document.getElementById(event.currentTarget.dataset.sheet);
        if (!dialog?.showModal) return; // navigateur trop ancien : on suit le lien
        event.preventDefault();
        this.opener = event.currentTarget;
        this.show(dialog);
    }

    show(dialog) {
        this.element.querySelectorAll('dialog[open]').forEach((d) => d !== dialog && d.close());
        if (!dialog.open) dialog.showModal();
        dialog.scrollTop = 0;
        if (!dialog.dataset.bound) {
            dialog.dataset.bound = '1';
            dialog.addEventListener('click', (e) => e.target === dialog && dialog.close());
            dialog.addEventListener('close', () => this.opener?.focus());
        }
    }

    close(event) {
        event.currentTarget.closest('dialog').close();
    }

    /** Projet suivant parmi les projets visibles (filtre des tuiles respecté). */
    next(event) {
        const current = event.currentTarget.closest('dialog').id;
        const ids = [...this.element.querySelectorAll('.projs li:not([hidden]) [data-sheet]')].map((a) => a.dataset.sheet);
        if (!ids.length) return;
        const nextId = ids[(ids.indexOf(current) + 1) % ids.length];
        this.show(document.getElementById(nextId));
    }
}
