import { Controller } from '@hotwired/stimulus';

/** Onglet actif selon la section visible, et mini-profil quand la photo sort de l'écran. */
export default class extends Controller {
    static targets = ['link'];

    connect() {
        this.sections = new IntersectionObserver((entries) => entries.forEach((e) => {
            if (!e.isIntersecting) return;
            this.linkTargets.forEach((a) => a.hash === '#' + e.target.id ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
        }), { rootMargin: '-30% 0px -60% 0px' });
        document.querySelectorAll('main section[id]').forEach((s) => this.sections.observe(s));

        const avatar = document.querySelector('.avatar');
        if (avatar) {
            this.avatar = new IntersectionObserver(([e]) => this.element.classList.toggle('stuck', !e.isIntersecting && e.boundingClientRect.top < 0));
            this.avatar.observe(avatar);
        }
    }

    disconnect() {
        this.sections?.disconnect();
        this.avatar?.disconnect();
    }
}
