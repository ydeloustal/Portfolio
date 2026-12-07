import { DndContext, PointerSensor, useDraggable, useDroppable, useSensor, useSensors, type DragEndEvent } from '@dnd-kit/core';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { useMemo, useRef, useState } from 'react';
import { Cell } from '../components/Cell';
import { useToast } from '../components/Toast';
import { api, ApiError, fmtDate, today } from '../lib/api';
import { useList, useSchema } from '../lib/hooks';
import type { Application } from '../lib/types';

type SortKey = 'company' | 'jobTitle' | 'status' | 'sentAt' | 'nextFollowUpAt' | 'updatedAt';

export function ApplicationsPage() {
  const { data: schema } = useSchema();
  const [view, setView] = useState<'table' | 'pipeline'>(() => (localStorage.getItem('apps-view') as 'table' | 'pipeline') || 'table');
  const [filters, setFilters] = useState({ status: '', type: '', source: '', q: '' });
  const [sort, setSort] = useState<{ key: SortKey; dir: 1 | -1 }>({ key: 'updatedAt', dir: -1 });
  const params = Object.fromEntries(Object.entries(filters).filter(([, v]) => v));
  const { data, isLoading } = useList<Application>('applications', { ...params, limit: '500' });
  const qc = useQueryClient();
  const toast = useToast();
  const fileRef = useRef<HTMLInputElement>(null);
  const fields = schema?.resources.applications.fields;

  const rows = useMemo(() => {
    const val = (a: Application, k: SortKey) => (k === 'company' ? a.company?.label ?? '' : String(a[k] ?? ''));
    return [...(data?.items ?? [])].sort((a, b) => val(a, sort.key).localeCompare(val(b, sort.key), 'fr') * sort.dir);
  }, [data, sort]);

  const importCsv = async (file: File) => {
    const form = new FormData();
    form.append('file', file);
    try {
      const r = await api<{ created: number; errors: Record<string, string> }>('/applications/import', { form });
      toast(`${r.created} candidature(s) importée(s)${Object.keys(r.errors).length ? `, ${Object.keys(r.errors).length} ligne(s) en erreur` : ''}`);
      if (Object.keys(r.errors).length) window.alert(Object.entries(r.errors).map(([l, e]) => `Ligne ${l} : ${e}`).join('\n'));
      qc.invalidateQueries({ queryKey: ['applications'] });
    } catch (e) {
      toast(e instanceof ApiError ? e.message : 'Import impossible');
    }
  };

  if (!fields) return null;
  const th = (key: SortKey, label: string) => (
    <th aria-sort={sort.key === key ? (sort.dir === 1 ? 'ascending' : 'descending') : undefined}>
      <button onClick={() => setSort((s) => ({ key, dir: s.key === key ? (s.dir === 1 ? -1 : 1) : 1 }))}>{label}{sort.key === key ? (sort.dir === 1 ? ' ↑' : ' ↓') : ''}</button>
    </th>
  );
  const setView2 = (v: 'table' | 'pipeline') => { setView(v); localStorage.setItem('apps-view', v); };

  return (
    <>
      <div className="head">
        <div><h1>Candidatures</h1><div className="sub">{data?.total ?? '…'} candidature(s)</div></div>
        <div className="row">
          <div className="tabs-inline" role="group" aria-label="Affichage">
            <button aria-pressed={view === 'table'} onClick={() => setView2('table')}>Tableau</button>
            <button aria-pressed={view === 'pipeline'} onClick={() => setView2('pipeline')}>Pipeline</button>
          </div>
          <a className="btn" href="/api/applications/export.csv">Exporter CSV</a>
          <button className="btn" onClick={() => fileRef.current?.click()}>Importer CSV</button>
          <input ref={fileRef} type="file" accept=".csv,text/csv" hidden onChange={(e) => { if (e.target.files?.[0]) importCsv(e.target.files[0]); e.target.value = ''; }} />
          <Link className="btn btn-primary" to="/r/$resource/$id" params={{ resource: 'applications', id: 'new' }}>Nouvelle</Link>
        </div>
      </div>
      <div className="row" style={{ marginBottom: 12 }} role="search">
        <input type="search" className="grow" placeholder="Rechercher (poste, notes, lieu…)" aria-label="Rechercher" value={filters.q} onChange={(e) => setFilters({ ...filters, q: e.target.value })} style={{ maxWidth: 320 }} />
        {(['status', 'type', 'source'] as const).map((k) => (
          <select key={k} aria-label={fields[k].label} value={filters[k]} onChange={(e) => setFilters({ ...filters, [k]: e.target.value })} style={{ width: 'auto' }}>
            <option value="">{fields[k].label} : tous</option>
            {Object.entries(fields[k].choices ?? {}).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
          </select>
        ))}
      </div>
      {isLoading ? <div className="empty">Chargement…</div> : view === 'pipeline' ? <Pipeline rows={rows} statuses={fields.status.choices ?? {}} /> : (
        <div className="card" style={{ overflowX: 'auto' }}>
          {!rows.length ? <div className="empty">Aucune candidature. Ajoutez-en une ou importez un CSV.</div> : (
            <table>
              <thead><tr>{th('company', 'Entreprise')}{th('jobTitle', 'Poste')}{th('status', 'Statut')}<th className="hide-sm">Type</th>{th('sentAt', 'Envoyée')}{th('nextFollowUpAt', 'Relance')}</tr></thead>
              <tbody>{rows.map((a) => (
                <tr key={a.id}>
                  <td><Link to="/candidatures/$id" params={{ id: String(a.id) }}>{a.company?.label ?? '—'}</Link></td>
                  <td>{a.jobTitle}</td>
                  <td><Cell f={fields.status} v={a.status} name="status" /></td>
                  <td className="hide-sm"><Cell f={fields.type} v={a.type} name="type" /></td>
                  <td className="num">{fmtDate(a.sentAt)}</td>
                  <td className={`num ${a.nextFollowUpAt && a.nextFollowUpAt <= today() ? 'late' : ''}`}>{fmtDate(a.nextFollowUpAt)}</td>
                </tr>
              ))}</tbody>
            </table>
          )}
        </div>
      )}
    </>
  );
}

/** Vue pipeline : une colonne par statut, glisser-déposer pour changer de statut. */
function Pipeline({ rows, statuses }: { rows: Application[]; statuses: Record<string, string> }) {
  const qc = useQueryClient();
  const toast = useToast();
  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 6 } }));
  const move = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => api(`/applications/${id}`, { method: 'PATCH', body: { status } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['applications'] }); toast('Statut mis à jour'); },
    onError: (e) => toast(e instanceof ApiError ? e.message : 'Échec'),
  });
  const onDragEnd = (e: DragEndEvent) => {
    const a = rows.find((r) => r.id === e.active.id);
    if (a && e.over && e.over.id !== a.status) move.mutate({ id: a.id, status: String(e.over.id) });
  };
  return (
    <DndContext sensors={sensors} onDragEnd={onDragEnd}>
      <div className="kanban">
        {Object.entries(statuses).map(([s, label]) => <Column key={s} id={s} label={label} items={rows.filter((r) => r.status === s)} />)}
      </div>
    </DndContext>
  );
}

function Column({ id, label, items }: { id: string; label: string; items: Application[] }) {
  const { setNodeRef, isOver } = useDroppable({ id });
  return (
    <section ref={setNodeRef} className={`col${isOver ? ' over' : ''}`} aria-label={label}>
      <h3><span>{label}</span><span className="muted">{items.length}</span></h3>
      <div className="cards">{items.map((a) => <KCard key={a.id} a={a} />)}</div>
    </section>
  );
}

function KCard({ a }: { a: Application }) {
  const { attributes, listeners, setNodeRef, transform } = useDraggable({ id: a.id });
  return (
    <div ref={setNodeRef} className="kcard" style={transform ? { transform: `translate(${transform.x}px,${transform.y}px)`, position: 'relative', zIndex: 10 } : undefined} {...attributes} {...listeners}>
      <b><Link to="/candidatures/$id" params={{ id: String(a.id) }} onPointerDown={(e) => e.stopPropagation()}>{a.company?.label ?? 'Sans entreprise'}</Link></b>
      <small>{a.jobTitle}</small>
      {a.nextFollowUpAt && <div><small className={a.nextFollowUpAt <= today() ? 'late' : ''}>Relance {fmtDate(a.nextFollowUpAt)}</small></div>}
    </div>
  );
}

export function useApplication(id: string) {
  return useQuery({ queryKey: ['applications', id], queryFn: () => api<Application>(`/applications/${id}`) });
}
