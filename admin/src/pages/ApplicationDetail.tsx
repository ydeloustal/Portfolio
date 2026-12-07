import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { useState } from 'react';
import { ResourceForm } from '../components/ResourceForm';
import { RichText } from '../components/RichText';
import { useToast } from '../components/Toast';
import { api, ApiError, fmtDate, fmtDateTime, today } from '../lib/api';
import { useList, useSchema } from '../lib/hooks';
import type { AppEvent, Application, Letter } from '../lib/types';
import { useApplication } from './Applications';

export function ApplicationDetail({ id }: { id: string }) {
  const { data: schema } = useSchema();
  const { data: app } = useApplication(id);
  const qc = useQueryClient();
  const toast = useToast();
  const navigate = useNavigate();
  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['applications'] });
    qc.invalidateQueries({ queryKey: ['events', id] });
    qc.invalidateQueries({ queryKey: ['dashboard'] });
  };
  if (!schema || !app) return <div className="empty">Chargement…</div>;
  const def = schema.resources.applications;

  const remove = async () => {
    if (!window.confirm('Supprimer cette candidature, son historique et sa lettre ? Action définitive.')) return;
    await api(`/applications/${id}`, { method: 'DELETE' });
    refresh();
    navigate({ to: '/candidatures' });
  };

  return (
    <>
      <div className="head">
        <div><div className="sub"><Link to="/candidatures">Candidatures</Link> /</div><h1>{app.label}</h1>
          <div className="row" style={{ marginTop: 4 }}><span className={`badge b-${app.status}`}>{app.statusLabel}</span>
            {app.nextFollowUpAt && <span className={app.nextFollowUpAt <= today() ? 'late' : 'muted'}>Relance le {fmtDate(app.nextFollowUpAt)}</span>}
            {app.followUpCount > 0 && <span className="muted">· {app.followUpCount} relance(s) faite(s)</span>}</div></div>
        <button className="btn btn-danger" onClick={remove}>Supprimer</button>
      </div>
      <div className="grid-detail">
        <div style={{ display: 'grid', gap: 16 }}>
          <QuickActions app={app} onDone={refresh} />
          <div className="card"><div className="card-h">Informations</div><div className="card-b">
            <ResourceForm def={def} item={app} onSubmit={async (p) => { await api(`/applications/${id}`, { method: 'PATCH', body: p }); refresh(); toast('Candidature enregistrée'); }} />
          </div></div>
          <LetterPanel app={app} />
        </div>
        <History id={id} eventTypes={schema.eventTypes} />
      </div>
    </>
  );
}

function QuickActions({ app, onDone }: { app: Application; onDone: () => void }) {
  const toast = useToast();
  const [busy, setBusy] = useState(false);
  const log = async (type: string, ask?: string, status?: string) => {
    let note: string | null = null;
    if (ask) {
      note = window.prompt(ask);
      if (note === null) return;
    }
    setBusy(true);
    try {
      await api(`/applications/${app.id}/events`, { body: { type, note, status } });
      onDone();
      toast('Historique mis à jour');
    } catch (e) {
      toast(e instanceof ApiError ? e.message : 'Échec');
    } finally {
      setBusy(false);
    }
  };
  return (
    <div className="card"><div className="card-h">Actions rapides</div><div className="card-b row">
      {app.status === 'to_apply' && <button className="btn btn-primary" disabled={busy} onClick={() => log('sent')}>Marquer envoyée</button>}
      <button className="btn" disabled={busy} onClick={() => log('followup', 'Comment avez-vous relancé ? (optionnel)')}>Relancée aujourd'hui</button>
      <button className="btn" disabled={busy} onClick={() => log('response', 'Résumé de la réponse :')}>Réponse reçue</button>
      <button className="btn" disabled={busy} onClick={() => log('interview', 'Date, heure et lieu de l\'entretien :')}>Entretien</button>
      <button className="btn" disabled={busy} onClick={() => log('note', 'Note :')}>Ajouter une note</button>
      <button className="btn btn-danger" disabled={busy} onClick={() => log('response', 'Motif du refus (optionnel) :', 'rejected')}>Refusée</button>
    </div></div>
  );
}

function History({ id, eventTypes }: { id: string; eventTypes: Record<string, string> }) {
  const { data } = useQuery({ queryKey: ['events', id], queryFn: () => api<AppEvent[]>(`/applications/${id}/events`) });
  return (
    <section className="card" aria-labelledby="h-hist" style={{ position: 'sticky', top: 16 }}>
      <div className="card-h" id="h-hist">Historique</div>
      {data?.length ? <ul className="timeline">{data.map((e) => (
        <li key={e.id}><div className="t"><b>{eventTypes[e.type] ?? e.type}</b><span>{fmtDateTime(e.occurredAt)}</span></div>{e.note && <p>{e.note}</p>}</li>
      ))}</ul> : <div className="empty">Pas encore d'événement.</div>}
    </section>
  );
}

function LetterPanel({ app }: { app: Application }) {
  const qc = useQueryClient();
  const toast = useToast();
  const { data: templates } = useList<{ name: string; isDefault: boolean }>('letter_templates');
  const { data: letter, isLoading } = useQuery({ queryKey: ['letter', app.id], queryFn: () => api<Letter | null>(`/applications/${app.id}/letter`) });
  const [tpl, setTpl] = useState('');

  const generate = useMutation({
    mutationFn: (regenerate: boolean) => api<Letter>(`/applications/${app.id}/letter`, { body: { templateId: tpl || null, regenerate } }),
    onSuccess: (l) => { qc.setQueryData(['letter', app.id], l); toast('Lettre générée'); },
    onError: (e) => toast(e instanceof ApiError ? e.message : 'Génération impossible'),
  });

  return (
    <section className="card" aria-labelledby="h-letter">
      <div className="card-h" id="h-letter">Lettre de motivation
        <div className="row">
          <select aria-label="Modèle" value={tpl} onChange={(e) => setTpl(e.target.value)} style={{ width: 'auto', height: 28, minHeight: 28 }}>
            <option value="">Modèle principal</option>
            {templates?.items.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
          </select>
          {letter
            ? <button className="btn btn-sm" disabled={generate.isPending} onClick={() => window.confirm('Remplacer le texte actuel par une nouvelle génération ?') && generate.mutate(true)}>Régénérer</button>
            : <button className="btn btn-sm btn-primary" disabled={generate.isPending} onClick={() => generate.mutate(false)}>Générer la lettre</button>}
        </div>
      </div>
      <div className="card-b">
        {isLoading ? 'Chargement…' : !letter ? <p className="muted">Aucune lettre. « Générer la lettre » remplit le modèle avec l'entreprise, le poste, la date, l'adresse et le contact de cette candidature.</p> : (
          <LetterEditor key={letter.id + letter.updatedAt} letter={letter} onSaved={(l) => qc.setQueryData(['letter', app.id], l)} />
        )}
      </div>
    </section>
  );
}

/** Texte final de la lettre ; réinitialisé (via key) quand la lettre change côté serveur. */
function LetterEditor({ letter, onSaved }: { letter: Letter; onSaved: (l: Letter) => void }) {
  const toast = useToast();
  const [draft, setDraft] = useState({ subject: letter.subject, body: letter.body });
  const save = useMutation({
    mutationFn: () => api<Letter>(`/letters/${letter.id}`, { method: 'PATCH', body: draft }),
    onSuccess: (l) => { onSaved(l); toast('Lettre enregistrée'); },
    onError: (e) => toast(e instanceof ApiError ? e.message : 'Échec'),
  });
  return (
    <div style={{ display: 'grid', gap: 12 }}>
      <div className="field"><label htmlFor="l-subject">Objet</label><input id="l-subject" value={draft.subject} onChange={(e) => setDraft({ ...draft, subject: e.target.value })} /></div>
      <div className="field"><span className="label">Texte final</span><RichText value={draft.body} onChange={(body) => setDraft((d) => ({ ...d, body }))} /></div>
      <div className="row" style={{ justifyContent: 'flex-end' }}>
        <span className="muted grow">Modifiée {fmtDateTime(letter.updatedAt)}</span>
        <a className="btn" href={`/api/letters/${letter.id}/pdf`} target="_blank" rel="noreferrer">Ouvrir le PDF</a>
        <button className="btn btn-primary" disabled={save.isPending} onClick={() => save.mutate()}>Enregistrer</button>
      </div>
    </div>
  );
}
