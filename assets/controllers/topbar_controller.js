import { Controller } from '@hotwired/stimulus';

/**
 * Barre de titre : prend la couleur de la surface qu'elle recouvre ([data-surface]), reprend le titre
 * qui passe dessous et place la pastille de la commande segmentée sur la section lue.
 * Une page sans sections (fiche projet, confidentialité) fixe la pastille avec data-active sur la navigation
 * et fait défiler son titre ([data-crumb]) dans la barre.
 */
export default class extends Controller {
    connect() {
        const bar = this.element;
        this.seg = bar.querySelector('.seg');
        this.thumb = this.seg.querySelector('.thumb');
        this.links = [...this.seg.querySelectorAll('a')];
        this.sections = this.links.map((a) => (a.pathname === location.pathname && a.hash ? document.getElementById(a.hash.slice(1)) : null));
        this.surfaces = [...document.querySelectorAll('[data-surface]')];
        this.heads = [...document.querySelectorAll('[data-crumb]')].filter((h) => h !== bar);
        this.sheet = document.querySelector('.sheet');
        this.fixed = this.seg.dataset.active != null ? Number(this.seg.dataset.active) : null;
        this.current = null;

        let raf = 0;
        this.onScroll = () => { if (!raf) raf = requestAnimationFrame(() => { raf = 0; this.update(); }); };
        this.onResize = () => { this.current = null; this.update(); };
        addEventListener('scroll', this.onScroll, { passive: true });
        addEventListener('resize', this.onResize);
        document.fonts?.ready.then(this.onResize);
        this.update();
    }

    disconnect() {
        removeEventListener('scroll', this.onScroll);
        removeEventListener('resize', this.onResize);
    }

    update() {
        const bar = this.element;
        const H = bar.offsetHeight;
        let surface = bar.dataset.base;
        for (const e of this.surfaces) if (e.getBoundingClientRect().top < H) surface = e.dataset.surface;
        bar.dataset.on = surface;
        bar.classList.toggle('lined', scrollY > 2);
        bar.classList.toggle('past', !!this.sheet && this.sheet.getBoundingClientRect().top < innerHeight * 0.72);

        let active = this.fixed ?? -1;
        let crumb = 0;
        if (this.fixed == null) {
            this.sections.forEach((e, k) => { if (e && e.getBoundingClientRect().top < H + 16) active = k; });
            if (active >= 0 && innerHeight + scrollY >= document.documentElement.scrollHeight - 4) active = this.links.length - 1;
            crumb = active + 1;
        } else {
            for (const h of this.heads) if (h.getBoundingClientRect().bottom < H + 2) crumb = Number(h.dataset.crumb);
        }
        bar.dataset.crumb = crumb;
        if (active !== this.current) {
            const prev = this.current;
            this.current = active;
            this.place(active, prev);
        }
    }

    place(i, prev) {
        const th = this.thumb;
        this.links.forEach((l, k) => (k === i ? l.setAttribute('aria-current', 'true') : l.removeAttribute('aria-current')));
        if (i < 0) { th.style.opacity = 0; return; }
        const a = this.links[i];
        const appear = prev == null || prev < 0;
        if (appear) th.style.transition = 'opacity .25s';
        th.style.width = a.offsetWidth + 'px';
        th.style.transform = `translateX(${a.offsetLeft}px)`;
        th.style.opacity = 1;
        if (appear) { void th.offsetWidth; requestAnimationFrame(() => { th.style.transition = ''; }); }
    }
}
