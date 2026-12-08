import { fmtDate, fmtDateTime } from '../lib/api';
import type { FieldDef } from '../lib/types';

/** Affichage d'une valeur dans un tableau. */
export function Cell({ f, v, name }: { f: FieldDef; v: unknown; name: string }) {
  if (v === null || v === undefined || v === '') return <span className="muted">—</span>;
  switch (f.type) {
    case 'bool': return v ? <span aria-label="oui">✓</span> : <span className="muted" aria-label="non">·</span>;
    case 'date': return <>{fmtDate(v)}</>;
    case 'datetime': return <>{fmtDateTime(v)}</>;
    case 'relation': return <>{(v as { label: string }).label}</>;
    case 'tags': return <>{(v as string[]).join(', ')}</>;
    case 'choice': return name === 'status' ? <span className={`badge b-${v}`}>{f.choices?.[String(v)]}</span> : <>{f.choices?.[String(v)] ?? String(v)}</>;
    case 'json': return <code>{JSON.stringify(v).slice(0, 80)}</code>;
    case 'color': return <span className="swatch-cell"><i className="swatch" style={{ background: String(v) }} />{String(v)}</span>;
    default: return <>{String(v).slice(0, 120)}</>;
  }
}
