import { z } from 'zod';
import type { FieldDef, Item } from './types';

/** Construit le schéma Zod d'un formulaire à partir de la description des champs (même source que le serveur). */
export function buildSchema(fields: Record<string, FieldDef>) {
  const shape: Record<string, z.ZodTypeAny> = {};
  for (const [name, f] of Object.entries(fields)) {
    if (f.readonly) continue;
    let s: z.ZodTypeAny;
    switch (f.type) {
      case 'int':
        s = z.coerce.number({ message: 'Nombre attendu.' }).int('Nombre entier attendu.');
        break;
      case 'bool':
        s = z.boolean();
        break;
      case 'email':
        s = f.required ? z.string().trim().email('Adresse email invalide.') : z.union([z.literal(''), z.string().trim().email('Adresse email invalide.')]);
        break;
      case 'url':
        s = z.union([z.literal(''), z.string().trim().url('URL invalide (https://…).')]);
        break;
      case 'tags':
        s = z.array(z.string());
        break;
      case 'images':
        s = z.array(z.object({ src: z.string(), label: z.string().trim().min(1, 'Donnez un libellé à chaque capture.').max(80) }));
        break;
      case 'relation':
        s = z.union([z.literal(''), z.coerce.number()]).nullable();
        break;
      case 'json':
        s = z.any();
        break;
      case 'color':
        s = z.union([z.literal(''), z.string().trim().regex(/^#[0-9a-fA-F]{6}$/, 'Couleur au format #rrggbb.')]);
        break;
      default:
        s = f.required ? z.string().trim().min(1, 'Champ obligatoire.') : z.string();
    }
    shape[name] = s;
  }
  return z.object(shape);
}

/** Valeurs initiales du formulaire à partir d'un objet de l'API. */
export function toFormValues(fields: Record<string, FieldDef>, item: Partial<Item> | undefined): Record<string, unknown> {
  const out: Record<string, unknown> = {};
  for (const [name, f] of Object.entries(fields)) {
    const v = item?.[name];
    if (f.type === 'bool') out[name] = v === undefined ? Boolean(f.default) : Boolean(v);
    else if (f.type === 'tags' || f.type === 'images') out[name] = Array.isArray(v) ? v : [];
    else if (f.type === 'relation') out[name] = v && typeof v === 'object' ? (v as { id: number }).id : '';
    else if (f.type === 'int') out[name] = typeof v === 'number' ? v : 0;
    else if (f.type === 'choice') out[name] = v === undefined || v === null ? Object.keys(f.choices ?? {})[0] ?? '' : String(v);
    else if (f.type === 'json') out[name] = v ?? null;
    else out[name] = v === null || v === undefined ? '' : String(v);
  }
  return out;
}

/** Valeurs envoyées à l'API (champs modifiables uniquement, vides → null). */
export function toPayload(fields: Record<string, FieldDef>, values: Record<string, unknown>): Record<string, unknown> {
  const out: Record<string, unknown> = {};
  for (const [name, f] of Object.entries(fields)) {
    if (f.readonly || !(name in values)) continue;
    const v = values[name];
    out[name] = v === '' && ['relation', 'date', 'url', 'email', 'file'].includes(f.type) ? null : v;
  }
  return out;
}
