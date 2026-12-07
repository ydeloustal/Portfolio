import { Controller } from '@hotwired/stimulus';

const RULES = {
    name: (v) => v.trim() !== '',
    email: (v) => /^\S+@\S+\.\S+$/.test(v.trim()),
    message: (v) => v.trim() !== '',
};

/** Validation côté client puis envoi en arrière-plan ; sans JS, le formulaire s'envoie normalement. */
export default class extends Controller {
    static targets = ['button', 'ok', 'error'];

    async submit(event) {
        event.preventDefault();
        const form = this.element;
        this.okTarget.removeAttribute('data-show');
        this.errorTarget.textContent = '';
        let first = null;
        for (const [name, valid] of Object.entries(RULES)) {
            const field = form.elements[name];
            const bad = !valid(field.value);
            this.mark(field, bad);
            if (bad && !first) first = field;
        }
        if (first) return first.focus();

        this.buttonTarget.disabled = true;
        try {
            const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.ok) {
                form.reset();
                this.okTarget.setAttribute('data-show', '');
                this.okTarget.focus?.();
            } else {
                const errors = data.errors || {};
                ['name', 'email', 'body'].forEach((k) => errors[k] && this.mark(form.elements[k === 'body' ? 'message' : k], true));
                this.errorTarget.textContent = errors._ || (Object.keys(errors).length ? 'Vérifiez les champs signalés.' : "L'envoi a échoué. Réessayez ou écrivez-moi directement par email.");
            }
        } catch (e) {
            this.errorTarget.textContent = "L'envoi a échoué. Réessayez ou écrivez-moi directement par email.";
        } finally {
            this.buttonTarget.disabled = false;
        }
    }

    mark(field, bad) {
        field.parentElement.classList.toggle('invalid', bad);
        field.setAttribute('aria-invalid', bad ? 'true' : 'false');
    }
}
