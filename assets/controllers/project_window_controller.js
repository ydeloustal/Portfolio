/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';
import { framePreview, shotsPreview } from '../previews/frame.js';
import { small } from '../previews/shared.js';

/**
 * Fenêtre de projet : le projet à gauche, l'aperçu à essayer à droite ; sur petit écran, une feuille qui monte
 * du bas avec deux onglets. Ouverte, elle prend l'adresse de la page du projet : on peut la partager, la recharger
 * ou revenir en arrière. Sans JavaScript, chaque lien [data-pm] mène simplement à cette page.
 */
export default class extends Controller {
    static targets = ['top', 'status'];
    static values = { css: String };

    connect() {
        const dlg = this.element;
        const dataEl = document.getElementById('pdata');
        if (!dataEl || typeof dlg.showModal !== 'function') return;
        this.projects = JSON.parse(dataEl.textContent);
        this.home = location.pathname + location.search;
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
            this.open(a.dataset.pm, 'push', a.dataset.tab);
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
            if (e.altKey || e.ctrlKey || e.metaKey || e.target.closest('input, textarea, select, [contenteditable], [role="group"]')) return;
            const go = { ArrowLeft: this.prevB, ArrowRight: this.nextB }[e.key];
            if (!go) return;
            e.preventDefault();
            // Si le focus était dans le contenu remplacé, il passe au titre du nouveau projet au lieu de se perdre.
            const kept = this.element.contains(e.target) && !this.body.contains(e.target) && !this.view.contains(e.target);
            this.open(go.dataset.go, 'replace').then(() => { if (!kept) this.body.querySelector('.pm-title')?.focus(); });
        });
        this.dragToClose();

        // Les styles de la fenêtre arrivent quand la page est au repos, bien avant le premier clic.
        (window.requestIdleCallback || setTimeout)(() => this.styles());

        // Lien direct (#p-slug) : la fenêtre s'ouvre au chargement.
        const m = location.hash.match(/^#p-([a-z0-9-]+)$/);
        if (m && this.projects.p[m[1]]) {
            history.replaceState(null, '', this.home);
            this.open(m[1], 'push', 'view');
        }
    }

    disconnect() {
        removeEventListener('popstate', this.onPop);
        document.removeEventListener('click', this.onClick);
        small.removeEventListener('change', this.onMedia);
        this.live?.stop();
    }

    /** Charge window.css une seule fois ; l'ouverture attend sa fin. */
    styles() {
        this.ready ??= new Promise((done) => {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = this.cssValue;
            link.onload = link.onerror = () => done();
            document.head.append(link);
        });
        return this.ready;
    }

    setTab(t) {
        this.element.dataset.tab = t;
        this.tabs.forEach((b) => b.setAttribute('aria-pressed', b.dataset.tab === t ? 'true' : 'false'));
        if (t === 'view') this.live?.start();
    }

    async render(slug) {
        const { order, p: all } = this.projects;
        const p = all[slug];
        this.live?.stop();
        this.live = null;
        this.slug = slug;
        this.element.dataset.p = slug;
        this.body.replaceChildren(document.getElementById('pm-' + slug).content.cloneNode(true));
        this.info.scrollTop = 0;
        const n = order.length;
        const i = order.indexOf(slug);
        for (const [button, step, word] of [[this.prevB, n - 1, 'précédent'], [this.nextB, 1, 'suivant']]) {
            const to = order[(i + step) % n];
            button.dataset.go = to;
            button.querySelector('span').textContent = all[to].title;
            button.setAttribute('aria-label', `Projet ${word} : ${all[to].title}`);
        }
        this.pos.textContent = `${i + 1} / ${n}`;
        this.tabs[1].textContent = p.verb;
        const live = p.mode === 'emulator' ? await this.emulator(p) : (p.mode === 'frame' ? framePreview : shotsPreview)(p);
        if (this.slug !== slug) return; // un autre projet a été demandé entre-temps
        this.live = live;
        this.view.replaceChildren(live.el);
        if (!small.matches || this.element.dataset.tab === 'view') live.start();
    }

    /** Programmes reproduits dans la page : leur code n'est téléchargé que si on en ouvre un. */
    async emulator(p) {
        const { EMULATORS } = await import('../previews/emulators.js');
        return (EMULATORS[p.slug] || shotsPreview)(p);
    }

    async open(slug, mode, tab) {
        const p = this.projects.p[slug];
        if (!p) return;
        const dlg = this.element;
        const url = `${this.projects.base}${slug}`;
        if (mode === 'push') {
            if (location.pathname === url) return; // double clic : elle s'ouvre déjà
            history.pushState({ pm: slug }, '', url);
            this.pushed = true;
            this.length = history.length;
        }
        if (mode === 'replace') history.replaceState({ pm: slug }, '', url);
        await this.styles();
        if (mode !== 'none' && location.pathname !== url) return; // retour arrière pendant le chargement
        if (!dlg.open) this.setTab(tab || 'info');
        const rendered = this.render(slug);
        if (!dlg.open) dlg.showModal();
        await rendered;
        this.statusTarget.textContent = `${p.title}, projet ${this.projects.order.indexOf(slug) + 1} sur ${this.projects.order.length}`;
    }

    finish() {
        this.slug = null;
        this.live?.stop();
        this.live = null;
        this.element.close();
        this.statusTarget.textContent = '';
    }

    close() {
        // Si le site du cadre a changé de page, « Retour » reculerait dans le cadre au lieu de fermer la fenêtre.
        const clean = this.pushed && history.length === this.length;
        this.pushed = false;
        if (clean) history.back(); else { history.replaceState(null, '', this.home); this.finish(); }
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
