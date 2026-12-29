import { describe, expect, it } from 'vitest';
import { buildSchema, toFormValues, toPayload } from './formSchema';
import type { FieldDef } from './types';

const fields: Record<string, FieldDef> = {
  title: { type: 'string', label: 'Titre', required: true },
  url: { type: 'url', label: 'URL' },
  pinned: { type: 'bool', label: 'Épinglé' },
  tags: { type: 'tags', label: 'Tags' },
  company: { type: 'relation', label: 'Entreprise', resource: 'companies' },
  status: { type: 'choice', label: 'Statut', choices: { sent: 'Envoyée', to_apply: 'À postuler' } },
  updatedAt: { type: 'datetime', label: 'Modifié', readonly: true },
};

describe('buildSchema', () => {
  it('refuse un titre vide et une URL invalide', () => {
    const r = buildSchema(fields).safeParse({ title: ' ', url: 'pas-une-url', pinned: false, tags: [], company: '', status: 'sent' });
    expect(r.success).toBe(false);
    const paths = r.success ? [] : r.error.issues.map((i) => i.path[0]);
    expect(paths).toContain('title');
    expect(paths).toContain('url');
  });

  it('accepte une URL vide', () => {
    const r = buildSchema(fields).safeParse({ title: 'Projet', url: '', pinned: true, tags: ['vue'], company: 3, status: 'sent' });
    expect(r.success).toBe(true);
  });

  it('accepte une couleur #rrggbb ou vide, refuse le reste', () => {
    const schema = buildSchema({ color: { type: 'color', label: 'Couleur' } });
    expect(schema.safeParse({ color: '#2fb55a' }).success).toBe(true);
    expect(schema.safeParse({ color: '' }).success).toBe(true);
    expect(schema.safeParse({ color: 'vert' }).success).toBe(false);
    expect(schema.safeParse({ color: '#2fb' }).success).toBe(false);
  });
});

describe('captures d’un projet', () => {
  const shots: Record<string, FieldDef> = { screens: { type: 'images', label: 'Captures' }, embed: { type: 'bool', label: 'Cadre', default: true } };

  it('exige un libellé pour chaque capture', () => {
    const schema = buildSchema(shots);
    expect(schema.safeParse({ screens: [{ src: '/uploads/a.webp', label: 'Accueil' }], embed: true }).success).toBe(true);
    expect(schema.safeParse({ screens: [{ src: '/uploads/a.webp', label: ' ' }], embed: true }).success).toBe(false);
  });

  it('part d’une liste vide et de la valeur par défaut des cases', () => {
    expect(toFormValues(shots, undefined)).toEqual({ screens: [], embed: true });
    expect(toFormValues(shots, { id: 1, screens: null, embed: false })).toEqual({ screens: [], embed: false });
  });
});

describe('toFormValues / toPayload', () => {
  it('convertit les relations en identifiant et ignore les champs en lecture seule', () => {
    const values = toFormValues(fields, { id: 1, title: 'A', url: null, company: { id: 7, label: 'ACME' }, updatedAt: '2026-01-01' });
    expect(values.company).toBe(7);
    expect(values.url).toBe('');
    expect(values.status).toBe('sent');
    const payload = toPayload(fields, { ...values, company: '' });
    expect(payload.company).toBeNull();
    expect(payload.url).toBeNull();
    expect('updatedAt' in payload).toBe(false);
  });
});
