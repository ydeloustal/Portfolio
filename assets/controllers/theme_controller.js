import { Controller } from '@hotwired/stimulus';

/** Bascule clair / sombre, mémorisée dans le navigateur. */
export default class extends Controller {
    toggle() {
        const root = document.documentElement;
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = theme;
        try { localStorage.setItem('theme', theme); } catch (e) { /* navigation privée */ }
    }
}
