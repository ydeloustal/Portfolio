import { Controller } from '@hotwired/stimulus';

/** Onglet actif selon la section visible, et mini-profil quand la photo sort de l'écran. */
export default class extends Controller {
    static targets = ['link'];

    connect() {
        this.sections = [...document.querySelectorAll('main section[id]')];
        this.onScroll = () => { if (!this.ticking) { this.ticking = true; requestAnimationFrame(() => { this.ticking = false; this.update(); }); } };
        addEventListener('scroll', this.onScroll, { passive: true });
        addEventListener('resize', this.onScroll, { passive: true });
        this.linkTargets.forEach((a) => a.addEventListener('click', () => this.activate(a.hash.slice(1))));
        this.update();

        const avatar = document.querySelector('.avatar');
        if (avatar) {
            this.avatar = new IntersectionObserver(([e]) => this.element.classList.toggle('stuck', !e.isIntersecting && e.boundingClientRect.top < 0));
            this.avatar.observe(avatar);
        }
    }

    disconnect() {
        removeEventListener('scroll', this.onScroll);
        removeEventListener('resize', this.onScroll);
        this.avatar?.disconnect();
    }

    /** Section active : la dernière dont le haut a passé le premier tiers de l'écran (la dernière en bas de page). */
    update() {
        if (!this.sections.length) return;
        const atBottom = innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
        let current = this.sections[0];
        if (atBottom) current = this.sections[this.sections.length - 1];
        else for (const s of this.sections) if (s.getBoundingClientRect().top <= innerHeight / 3) current = s;
        this.activate(current.id);
    }

    activate(id) {
        this.linkTargets.forEach((a) => a.hash === '#' + id ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
    }
}
