import { closestCenter, DndContext, KeyboardSensor, PointerSensor, useSensor, useSensors, type DragEndEvent } from '@dnd-kit/core';
import { arrayMove, SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { useState } from 'react';
import { Cell } from '../components/Cell';
import { ResourceForm } from '../components/ResourceForm';
import { useToast } from '../components/Toast';
import { api } from '../lib/api';
import { useList, useSchema } from '../lib/hooks';
import type { Item, ResourceDef } from '../lib/types';

export function ResourceListPage({ resource }: { resource: string }) {
  const { data: schema } = useSchema();
  const [q, setQ] = useState('');
  const params: Record<string, string> = q ? { q } : {};
  const { data, isLoading, error } = useList<Item>(resource, params);
  const qc = useQueryClient();
  const toast = useToast();
  const rows = data?.items ?? [];
  const sensors = useSensors(useSensor(PointerSensor), useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }));
  const reorder = useMutation({
    mutationFn: (ids: number[]) => api(`/${resource}/reorder`, { body: { ids } }),
    onSuccess: () => { toast('Ordre enregistré'); qc.invalidateQueries({ queryKey: [resource] }); },
  });
  const def = schema?.resources[resource];
  if (!def) return null;
  const cols = Object.entries(def.fields).filter(([, f]) => f.list);
  const sortable = def.sortable && !q;

  const onDragEnd = (e: DragEndEvent) => {
    if (!e.over || e.active.id === e.over.id) return;
    const next = arrayMove(rows, rows.findIndex((r) => r.id === e.active.id), rows.findIndex((r) => r.id === e.over!.id));
    qc.setQueryData([resource, 'list', params], { ...data, items: next }); // ordre affiché tout de suite
    reorder.mutate(next.map((r) => r.id));
  };

  return (
    <>
      <div className="head">
        <div><h1>{def.label}</h1><div className="sub">{data?.total ?? '…'} élément(s){sortable ? ' · glisser-déposer ⠿ pour réordonner' : ''}</div></div>
        <div className="row">
          <input type="search" placeholder="Rechercher…" aria-label="Rechercher" value={q} onChange={(e) => setQ(e.target.value)} style={{ width: 220 }} />
          {def.creatable !== false && !def.readonly && <Link className="btn btn-primary" to="/r/$resource/$id" params={{ resource, id: 'new' }}>Nouveau</Link>}
        </div>
      </div>
      <div className="card" style={{ overflowX: 'auto' }}>
        {error ? <div className="empty">Chargement impossible.</div> : isLoading ? <div className="empty">Chargement…</div> : !rows.length ? <div className="empty">Rien pour l'instant.</div> : (
          <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
            <table>
              <thead><tr>{sortable && <th><span className="sr-only">Ordre</span></th>}{cols.map(([k, f]) => <th key={k}>{f.label}</th>)}<th /></tr></thead>
              <SortableContext items={rows.map((r) => r.id)} strategy={verticalListSortingStrategy}>
                <tbody>{rows.map((r) => <Row key={r.id} r={r} def={def} resource={resource} cols={cols} sortable={!!sortable} />)}</tbody>
              </SortableContext>
            </table>
          </DndContext>
        )}
      </div>
    </>
  );
}

function Row({ r, def, resource, cols, sortable }: { r: Item; def: ResourceDef; resource: string; cols: [string, ResourceDef['fields'][string]][]; sortable: boolean }) {
  const { attributes, listeners, setNodeRef, transform, transition } = useSortable({ id: r.id, disabled: !sortable });
  return (
    <tr ref={setNodeRef} style={{ transform: CSS.Transform.toString(transform), transition }}>
      {sortable && <td><button type="button" className="sortable" aria-label="Déplacer" {...attributes} {...listeners}>⠿</button></td>}
      {cols.map(([k, f], i) => (
        <td key={k}>{i === 0 && !def.readonly ? <Link to="/r/$resource/$id" params={{ resource, id: String(r.id) }}><Cell f={f} v={r[k]} name={k} /></Link> : <Cell f={f} v={r[k]} name={k} />}</td>
      ))}
      <td style={{ textAlign: 'right' }}>{!def.readonly && <Link to="/r/$resource/$id" params={{ resource, id: String(r.id) }} className="btn btn-sm">Ouvrir</Link>}</td>
    </tr>
  );
}

export function ResourceEditPage({ resource, id }: { resource: string; id: string }) {
  const { data: schema } = useSchema();
  const isNew = id === 'new';
  const qc = useQueryClient();
  const toast = useToast();
  const navigate = useNavigate();
  const { data: item, isLoading } = useQuery({ queryKey: [resource, id], queryFn: () => api<Item>(`/${resource}/${id}`), enabled: !isNew });
  const def = schema?.resources[resource];
  if (!def || (!isNew && isLoading)) return <div className="empty">Chargement…</div>;

  const save = async (payload: Record<string, unknown>) => {
    const saved = await api<Item>(isNew ? `/${resource}` : `/${resource}/${id}`, { method: isNew ? 'POST' : 'PATCH', body: payload });
    qc.invalidateQueries({ queryKey: [resource] });
    toast('Enregistré');
    if (isNew) navigate({ to: '/r/$resource/$id', params: { resource, id: String(saved.id) } });
  };
  const remove = async () => {
    if (!window.confirm(`Supprimer ce ${def.singular} ? Cette action est définitive.`)) return;
    await api(`/${resource}/${id}`, { method: 'DELETE' });
    qc.invalidateQueries({ queryKey: [resource] });
    toast('Supprimé');
    navigate({ to: '/r/$resource', params: { resource } });
  };

  return (
    <>
      <div className="head">
        <div><div className="sub"><Link to="/r/$resource" params={{ resource }}>{def.label}</Link> /</div><h1>{isNew ? `Nouveau ${def.singular}` : String(item?.[def.title] ?? def.singular)}</h1></div>
        {!isNew && def.deletable !== false && <button className="btn btn-danger" onClick={remove}>Supprimer</button>}
      </div>
      <div className="card"><div className="card-b">
        <ResourceForm def={def} item={item} onSubmit={save} variables={resource === 'letter_templates' ? schema.letterVariables : undefined} />
      </div></div>
    </>
  );
}

export function ProfilePage() {
  const { data: schema } = useSchema();
  const qc = useQueryClient();
  const toast = useToast();
  const { data: item } = useQuery({ queryKey: ['profile'], queryFn: () => api<Item>('/profile') });
  if (!schema || !item) return <div className="empty">Chargement…</div>;
  return (
    <>
      <div className="head"><div><h1>Profil et README</h1><div className="sub">Contenu de la colonne de gauche et du bloc README du site.</div></div><a className="btn" href="/" target="_blank" rel="noreferrer">Voir le site ↗</a></div>
      <div className="card"><div className="card-b">
        <ResourceForm def={schema.resources.profile} item={item} onSubmit={async (p) => { await api('/profile', { method: 'PATCH', body: p }); qc.invalidateQueries({ queryKey: ['profile'] }); toast('Profil enregistré'); }} />
      </div></div>
    </>
  );
}
