/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';
import { coverPreview, framePreview } from '../previews/frame.js';
import { EMULATORS } from '../previews/emulators.js';
import { small } from '../previews/shared.js';

/**
 * Fenêtre de projet : les informations à gauche, l'aperçu à essayer à droite ; sur petit écran, une feuille
 * qui monte du bas avec deux onglets. Chaque projet a son adresse (#p-slug) : retour arrière, lien direct.
 * Sans JavaScript, chaque vignette reste un lien vers la page du projet.
 */
export default class extends Controller {
    static targets = ['top'];

    connect() {
        const dlg = this.element;
        const dataEl = document.getElementById('pdata');
        if (!dataEl || typeof dlg.showModal !== 'function') return;
        this.projects = JSON.parse(dataEl.textContent);
        this.body = dlg.querySelector('.pm-body');
        this.view = dlg.querySelector('.pm-view');
        this.info = dlg.querySelector('.pm-info');
        this.prevB = dlg.querySelector('.pm-prev');
        this.nextB = dlg.querySelector('.pm-next');
        this.pos = dlg.querySelector('.pm-pos');
        this.tabs = [...dlg.querySelectorAll('.pm-tabs button')];
        this.live = null;
        this.pushed = false;

        this.onPop = (e) => {
            const slug = e.state && e.state.pm;
            if (slug) { this.open(slug, 'none'); this.pushed = true; } else if (dlg.open) { this.pushed = false; this.finish(); }
        };
        this.onClick = (e) => {
            const a = e.target.closest('a[data-pm]');
            if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            e.preventDefault();
            this.open(a.dataset.pm, 'push');
        };
        this.onMedia = () => { if (dlg.open && !small.matches) this.live?.start(); };
        addEventListener('popstate', this.onPop);
        document.addEventListener('click', this.onClick);
        small.addEventListener('change', this.onMedia);

        dlg.querySelector('.pm-x').addEventListener('click', () => this.close());
        dlg.addEventListener('cancel', (e) => { e.preventDefault(); this.close(); });
        dlg.addEventListener('click', (e) => { if (e.target === dlg) this.close(); });
        this.prevB.addEventListener('click', () => this.open(this.prevB.dataset.go, 'replace'));
        this.nextB.addEventListener('click', () => this.open(this.nextB.dataset.go, 'replace'));
        this.tabs.forEach((b) => b.addEventListener('click', () => this.setTab(b.dataset.tab)));
        dlg.addEventListener('keydown', (e) => {
            if (e.target.closest('input, textarea, select, [contenteditable], .seg2, .pm-tabs')) return;
            if (e.key === 'ArrowLeft') { e.preventDefault(); this.prevB.click(); }
            if (e.key === 'ArrowRight') { e.preventDefault(); this.nextB.click(); }
        });
        this.dragToClose();

        // Lien direct vers un projet : la fenêtre s'ouvre au chargement.
        const m = location.hash.match(/^#p-([a-z0-9-]+)$/);
        if (m && this.projects.p[m[1]]) this.open(m[1], 'none');
    }

    disconnect() {
        removeEventListener('popstate', this.onPop);
        document.removeEventListener('click', this.onClick);
        small.removeEventListener('change', this.onMedia);
        this.live?.stop();
    }

    setTab(t) {
        this.element.dataset.tab = t;
        this.tabs.forEach((b) => { const on = b.dataset.tab === t; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); });
        if (t === 'view') this.live?.start();
    }

    render(slug) {
        const { order, p: all } = this.projects;
        const p = all[slug];
        this.live?.stop();
        this.element.style.setProperty('--pc', p.pc);
        this.body.replaceChildren(document.getElementById('pm-' + slug).content.cloneNode(true));
        this.info.scrollTop = 0;
        const i = order.indexOf(slug);
        const n = order.length;
        const ps = order[(i - 1 + n) % n];
        const ns = order[(i + 1) % n];
        this.prevB.dataset.go = ps;
        this.nextB.dataset.go = ns;
        this.prevB.querySelector('span').textContent = all[ps].title;
        this.nextB.querySelector('span').textContent = all[ns].title;
        this.prevB.setAttribute('aria-label', 'Projet précédent : ' + all[ps].title);
        this.nextB.setAttribute('aria-label', 'Projet suivant : ' + all[ns].title);
        this.pos.textContent = `${i + 1} / ${n}`;
        this.tabs[1].textContent = p.tab;
        const build = p.mode === 'emulator' && EMULATORS[p.slug] ? EMULATORS[p.slug] : p.mode === 'frame' ? framePreview : coverPreview;
        this.live = build(p);
        this.view.replaceChildren(this.live.el);
        if (!small.matches || this.element.dataset.tab === 'view') this.live.start();
    }

    open(slug, mode) {
        if (!this.projects.p[slug]) return;
        const dlg = this.element;
        const first = !dlg.open;
        if (first) this.setTab('info');
        this.render(slug);
        if (first) dlg.showModal();
        if (mode === 'push') { history.pushState({ pm: slug }, '', '#p-' + slug); this.pushed = true; } else if (mode === 'replace') history.replaceState({ pm: slug }, '', '#p-' + slug);
    }

    finish() {
        this.live?.stop();
        this.live = null;
        this.element.close();
    }

    close() {
        if (this.pushed) { this.pushed = false; history.back(); } else { history.replaceState(null, '', location.pathname + location.search); this.finish(); }
    }

    /** Sur mobile, la fenêtre est une feuille : on la ferme en la tirant vers le bas par sa poignée. */
    dragToClose() {
        const dlg = this.element;
        const top = this.topTarget;
        let y0 = null;
        let dy = 0;
        top.addEventListener('pointerdown', (e) => {
            if (!small.matches || e.target.closest('button')) return;
            y0 = e.clientY; dy = 0; top.setPointerCapture(e.pointerId); dlg.style.transition = 'none';
        });
        top.addEventListener('pointermove', (e) => {
            if (y0 === null) return;
            dy = Math.max(0, e.clientY - y0); dlg.style.transform = `translateY(${dy}px)`;
        });
        const release = () => {
            if (y0 === null) return;
            y0 = null; dlg.style.transition = ''; dlg.style.transform = '';
            if (dy > 110) this.close();
        };
        top.addEventListener('pointerup', release);
        top.addEventListener('pointercancel', release);
    }
}
