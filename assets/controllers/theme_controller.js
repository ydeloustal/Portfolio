import { Controller } from '@hotwired/stimulus';

/** Bascule clair / sombre, mémorisée dans le navigateur. */
export default class extends Controller {
    connect() {
        this.sync();
    }

    toggle() {
        const theme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = theme;
        try { localStorage.setItem('theme', theme); } catch (e) { /* navigation privée */ }
        this.sync();
    }

    sync() {
        const dark = document.documentElement.dataset.theme === 'dark';
        this.element.setAttribute('aria-label', dark ? 'Passer en thème clair' : 'Passer en thème sombre');
        this.element.title = this.element.getAttribute('aria-label');
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#18191c' : '#f1f1f3');
    }
}
