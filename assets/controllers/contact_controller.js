/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

const FAILED = 'L’envoi a échoué. Réessayez ou écrivez-moi directement par email.';
const fmt = (n) => n.toLocaleString('fr-FR');

/**
 * Formulaire de contact : erreurs affichées après la saisie ou à l'envoi, compteur de caractères,
 * envoi en arrière-plan. Sans JavaScript, le formulaire s'envoie normalement et la page affiche la confirmation.
 */
export default class extends Controller {
    static targets = ['field', 'count', 'button', 'ok', 'error'];

    connect() {
        this.fieldTargets.forEach((f) => {
            const input = this.input(f);
            // Un temps d'attente : quitter le champ en appuyant sur « Envoyer » ferait descendre le bouton sous le doigt,
            // et l'appui serait perdu.
            input.addEventListener('blur', () => { setTimeout(() => { if (input.value && document.activeElement !== input) this.mark(f, this.invalid(f)); }, 250); });
            input.addEventListener('input', () => {
                if (f.classList.contains('bad')) this.mark(f, this.invalid(f));
                this.okTarget.classList.remove('on');
                this.errorTarget.textContent = '';
            });
        });
        this.count();
    }

    count() {
        const msg = this.element.elements.message;
        const max = Number(msg.maxLength) || 5000;
        this.countTarget.textContent = `${fmt(msg.value.length)} / ${fmt(max)}`;
        this.countTarget.classList.toggle('hi', msg.value.length > max * 0.9);
    }

    async submit(event) {
        event.preventDefault();
        if (this.buttonTarget.getAttribute('aria-disabled') === 'true') return;
        const form = this.element;
        this.okTarget.classList.remove('on');
        this.errorTarget.textContent = '';
        let first = null;
        this.fieldTargets.forEach((f) => {
            const bad = this.invalid(f);
            this.mark(f, bad);
            if (bad && !first) first = f;
        });
        if (first) { this.input(first).focus(); return; }

        this.busy(true);
        try {
            const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.ok) {
                form.reset();
                this.count();
                this.okTarget.classList.add('on');
                this.okTarget.focus();
                return;
            }
            // Erreurs du serveur : « body » est le champ message.
            const errors = data.errors || {};
            let marked = null;
            for (const [key, name] of [['name', 'name'], ['email', 'email'], ['body', 'message']]) {
                if (!errors[key]) continue;
                const f = this.fieldTargets.find((t) => this.input(t).name === name);
                if (!f) continue;
                this.mark(f, true, errors[key]);
                marked ??= f;
            }
            this.errorTarget.textContent = errors._ || (marked ? '' : FAILED);
            if (marked) this.input(marked).focus();
        } catch (e) {
            this.errorTarget.textContent = FAILED;
        } finally {
            this.busy(false);
        }
    }

    input(field) {
        return field.querySelector('input, textarea');
    }

    invalid(field) {
        const i = this.input(field);
        return !i.value.trim() || !i.checkValidity();
    }

    /** Signale un champ ; le message par défaut est celui écrit dans la page, sauf message du serveur. */
    mark(field, bad, message) {
        const err = field.querySelector('.err');
        err.dataset.text ??= err.textContent;
        err.textContent = message || err.dataset.text;
        field.classList.toggle('bad', bad);
        const input = this.input(field);
        input.setAttribute('aria-invalid', bad ? 'true' : 'false');
        // Le message n'est rattaché au champ que s'il y a une erreur : sinon, un lecteur d'écran le lirait dès l'arrivée.
        if (bad) input.setAttribute('aria-describedby', err.id); else input.removeAttribute('aria-describedby');
    }

    busy(on) {
        const b = this.buttonTarget;
        // aria-disabled et non disabled : le bouton garde le focus pendant l'envoi.
        b.setAttribute('aria-disabled', on ? 'true' : 'false');
        b.classList.toggle('busy', on);
        b.querySelector('.send-l').textContent = on ? 'Envoi…' : 'Envoyer le message';
    }
}
