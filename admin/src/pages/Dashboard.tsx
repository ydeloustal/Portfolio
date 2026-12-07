import { useQuery } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { api, fmtDate, fmtDateTime } from '../lib/api';
import type { Application, Item, Stats } from '../lib/types';

export function Dashboard() {
  const { data, isLoading } = useQuery({ queryKey: ['dashboard'], queryFn: () => api<{ stats: Stats; due: Application[]; messages: Item[] }>('/dashboard') });
  if (isLoading || !data) return <div className="empty">Chargement…</div>;
  const { stats, due, messages } = data;
  const tiles: [string, string | number, string?][] = [
    ['Candidatures', stats.total],
    ['Envoyées', stats.sent],
    ['Taux de réponse', stats.responseRate + ' %'],
    ['En attente', stats.pending],
    ['Relances dues', stats.dueFollowUps, stats.dueFollowUps ? 'late' : undefined],
    ['Messages non lus', stats.unreadMessages],
  ];
  return (
    <>
      <div className="head"><div><h1>Tableau de bord</h1><div className="sub">{new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })}</div></div>
        <Link className="btn btn-primary" to="/r/$resource/$id" params={{ resource: 'applications', id: 'new' }}>Nouvelle candidature</Link></div>
      <div className="stats">{tiles.map(([l, v, c]) => <div key={l} className="card stat"><b className={c}>{v}</b><span>{l}</span></div>)}</div>
      <div className="grid2">
        <section className="card" aria-labelledby="h-due">
          <div className="card-h" id="h-due">Relances à faire</div>
          {due.length ? <ul className="list">{due.map((a) => (
            <li key={a.id}><Link to="/candidatures/$id" params={{ id: String(a.id) }}>{a.label}</Link><span className="late">{fmtDate(a.nextFollowUpAt)}</span></li>
          ))}</ul> : <div className="empty">Aucune relance en retard. 👌</div>}
        </section>
        <section className="card" aria-labelledby="h-int">
          <div className="card-h" id="h-int">Entretiens à venir</div>
          {stats.upcomingInterviews.length ? <ul className="list">{stats.upcomingInterviews.map((i) => (
            <li key={i.applicationId + i.at}><Link to="/candidatures/$id" params={{ id: String(i.applicationId) }}>{i.label}</Link><span>{fmtDateTime(i.at)}</span></li>
          ))}</ul> : <div className="empty">Aucun entretien planifié.</div>}
        </section>
        <section className="card" aria-labelledby="h-msg">
          <div className="card-h" id="h-msg">Derniers messages <Link to="/r/$resource" params={{ resource: 'messages' }} className="btn btn-sm">Tout voir</Link></div>
          {messages.length ? <ul className="list">{messages.map((m) => (
            <li key={m.id}><Link to="/r/$resource/$id" params={{ resource: 'messages', id: String(m.id) }}>{m.readAt ? '' : '● '}{String(m.name)}</Link><span className="muted">{fmtDate(m.createdAt)}</span></li>
          ))}</ul> : <div className="empty">Aucun message.</div>}
        </section>
        <section className="card" aria-labelledby="h-st">
          <div className="card-h" id="h-st">Par statut</div>
          <ul className="list">{Object.entries(stats.byStatus).filter(([, n]) => n > 0).map(([s, n]) => <li key={s}><span className={`badge b-${s}`}>{s}</span><b>{n}</b></li>)}</ul>
        </section>
      </div>
    </>
  );
}
