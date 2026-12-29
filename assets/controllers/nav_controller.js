import { Controller } from '@hotwired/stimulus';

/** Barre du haut : marque la section lue (accueil) et se détache du fond dès qu'on défile. */
export default class extends Controller {
    connect() {
        const menu = this.element.querySelector('nav');
        menu.addEventListener('click', (e) => { if (e.target.closest('a') && menu.matches(':popover-open')) menu.hidePopover(); });
        this.links = [...this.element.querySelectorAll('nav a')].filter((a) => a.pathname === location.pathname && a.hash);
        this.sections = this.links.map((a) => document.getElementById(a.hash.slice(1)));
        let raf = 0;
        this.onScroll = () => { raf ||= requestAnimationFrame(() => { raf = 0; this.update(); }); };
        addEventListener('scroll', this.onScroll, { passive: true });
        // Page ouverte depuis la fenêtre de projet : les deux partagent la même adresse, donc « Retour » ne fait que
        // changer l'adresse sans recharger. On recharge alors nous-mêmes la page demandée.
        const here = location.pathname;
        this.onPop = () => { if (!document.getElementById('pm') && location.pathname !== here) location.reload(); };
        addEventListener('popstate', this.onPop);
        this.onScroll();
    }

    disconnect() {
        removeEventListener('scroll', this.onScroll);
        removeEventListener('popstate', this.onPop);
    }

    update() {
        this.element.classList.toggle('lined', scrollY > 8);
        if (!this.links.length) return;
        const line = innerHeight * 0.35;
        let active = -1;
        this.sections.forEach((s, i) => { if (s && s.getBoundingClientRect().top < line) active = i; });
        if (innerHeight + scrollY >= document.documentElement.scrollHeight - 4) active = this.links.length - 1;
        this.links.forEach((a, i) => (i === active ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
    }
}
