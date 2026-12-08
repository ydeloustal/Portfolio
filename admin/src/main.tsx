import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { createRootRoute, createRoute, createRouter, Link, Outlet, RouterProvider, useParams } from '@tanstack/react-router';
import { StrictMode, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { ToastProvider } from './components/Toast';
import { useSchema } from './lib/hooks';
import { ApplicationDetail } from './pages/ApplicationDetail';
import { ApplicationsPage } from './pages/Applications';
import { Dashboard } from './pages/Dashboard';
import { ProfilePage, ResourceEditPage, ResourceListPage } from './pages/ResourcePages';
import { TemplateEditor } from './pages/TemplateEditor';
import { TokensPage } from './pages/Tokens';
import './styles.css';

const NAV: [string, [string, string][]][] = [
  ['Suivi', [['/', 'Tableau de bord'], ['/candidatures', 'Candidatures'], ['/r/companies', 'Entreprises'], ['/r/contacts', 'Contacts'], ['/lettres', 'Modèles de lettre'], ['/r/letters', 'Lettres']]],
  ['Site', [['/profil', 'Profil et README'], ['/r/projects', 'Projets'], ['/r/skills', 'Compétences'], ['/r/timeline', 'Parcours'], ['/r/messages', 'Messages']]],
  ['Accès', [['/jetons', 'Jetons MCP'], ['/r/audit', 'Journal']]],
];

function Layout() {
  const { data: schema, error } = useSchema();
  const [open, setOpen] = useState(false);
  const toggleTheme = () => {
    const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = t;
    localStorage.setItem('theme', t);
  };
  return (
    <div className="shell">
      <a className="skip" href="#main">Aller au contenu</a>
      <nav className={`side${open ? ' open' : ''}`} aria-label="Navigation de l'admin" onClick={(e) => (e.target as HTMLElement).closest('a') && setOpen(false)}>
        <Link to="/" className="brand"><span className="mark" aria-hidden="true" />Admin</Link>
        {NAV.map(([title, links]) => (
          <div key={title}><h2>{title}</h2>{links.map(([to, label]) => <Link key={to} to={to} activeOptions={{ exact: to === '/' }}>{label}</Link>)}</div>
        ))}
        <div className="foot">
          <span>{schema?.user}</span>
          <div className="row"><button className="btn btn-sm" onClick={toggleTheme}>Thème</button><a className="btn btn-sm" href="/" target="_blank" rel="noreferrer">Site ↗</a><a className="btn btn-sm" href="/admin/logout">Déconnexion</a></div>
        </div>
      </nav>
      <main className="main" id="main">
        <button className="btn menu-toggle" style={{ marginBottom: 12 }} aria-expanded={open} onClick={() => setOpen(!open)}>☰ Menu</button>
        {error ? <div className="alert alert-err">Impossible de joindre l'API. Rechargez la page.</div> : schema ? <Outlet /> : <div className="empty">Chargement…</div>}
      </main>
    </div>
  );
}

const root = createRootRoute({ component: Layout, notFoundComponent: () => <div className="empty">Page introuvable. <Link to="/">Retour</Link></div> });
const routes = [
  createRoute({ getParentRoute: () => root, path: '/', component: Dashboard }),
  createRoute({ getParentRoute: () => root, path: '/profil', component: ProfilePage }),
  createRoute({ getParentRoute: () => root, path: '/candidatures', component: ApplicationsPage }),
  createRoute({ getParentRoute: () => root, path: '/candidatures/$id', component: function C() { const { id } = useP(); return <ApplicationDetail key={id} id={id} />; } }),
  createRoute({ getParentRoute: () => root, path: '/lettres', component: () => <ResourceListPageRedirect /> }),
  createRoute({ getParentRoute: () => root, path: '/lettres/$id', component: function C() { const { id } = useP(); return <TemplateEditor key={id} id={id} />; } }),
  createRoute({ getParentRoute: () => root, path: '/jetons', component: TokensPage }),
  createRoute({ getParentRoute: () => root, path: '/r/$resource', component: function C() { const { resource } = useP(); return <ResourceListPage key={resource} resource={resource} />; } }),
  createRoute({ getParentRoute: () => root, path: '/r/$resource/$id', component: function C() { const { resource, id } = useP(); return <ResourceRouter key={resource + id} resource={resource} id={id} />; } }),
];
function useP() { return useParams({ strict: false }) as { id: string; resource: string }; }

/** Les candidatures et modèles de lettre ont leur propre écran détaillé. */
function ResourceRouter({ resource, id }: { resource: string; id: string }) {
  if (resource === 'applications' && id !== 'new') return <ApplicationDetail id={id} />;
  if (resource === 'letter_templates') return <TemplateEditor id={id} />;
  return <ResourceEditPage resource={resource} id={id} />;
}
function ResourceListPageRedirect() {
  return <ResourceListPage resource="letter_templates" />;
}

const router = createRouter({ routeTree: root.addChildren(routes), basepath: '/admin', defaultPreload: 'intent' });
const queryClient = new QueryClient({ defaultOptions: { queries: { retry: 1, refetchOnWindowFocus: false } } });

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <ToastProvider><RouterProvider router={router} /></ToastProvider>
    </QueryClientProvider>
  </StrictMode>,
);
