# Portfolio — ydeloustal.fr

[![CI](https://github.com/ydeloustal/Portfolio/actions/workflows/ci.yml/badge.svg)](https://github.com/ydeloustal/Portfolio/actions/workflows/ci.yml)
![PHPStan niveau 8](https://img.shields.io/badge/PHPStan-niveau%208-brightgreen)
![Symfony 7.4 LTS](https://img.shields.io/badge/Symfony-7.4%20LTS-black)

Mon portfolio, et l'outil personnel qui me sert à gérer ma recherche d'alternance.

- **Site public** ([ydeloustal.fr](https://ydeloustal.fr)) : une zone de lecture, puis une feuille de projets et une bande de contact ; police Schibsted Grotesk servie par le site, thèmes clair et sombre, rendu côté serveur, contenu entièrement géré depuis l'admin. Chaque projet s'ouvre dans une fenêtre où l'on peut l'essayer : le site en ligne dans un cadre, ou une reproduction dans la page pour l'app mobile et les programmes en terminal (`assets/previews/`). Sans JavaScript, chaque projet a sa page (`/projets/{slug}`).
- **Admin** (`/admin`) : application React + TypeScript protégée par mot de passe et double authentification (TOTP), avec réinitialisation du mot de passe par email.
- **Suivi des candidatures** : tableau filtrable, vue pipeline en glisser-déposer, historique daté, relances calculées automatiquement (J+7 puis J+14), import et export CSV.
- **Lettres de motivation** : modèles avec variables (`{{entreprise}}`, `{{poste}}`, `{{date}}`…), génération depuis une candidature, retouche dans un éditeur riche, export PDF.
- **Serveur MCP** (`/_mcp`) : Claude peut faire les mêmes opérations que l'admin, avec un jeton révocable. Chaque appel est journalisé.

## Architecture

```
                 ┌──────────────── Symfony 7.4 (PHP 8.4+) ────────────────┐
 Visiteur ──────▶│ Controller/Site  ─ Twig + Stimulus (aperçus de projets) │
                 │                                                         │
 Admin React ───▶│ /api  (session + CSRF) ─┐                               │
                 │                         ├─▶ Service/ ─▶ Doctrine ─▶ MariaDB
 Claude (MCP) ──▶│ /_mcp (jeton Bearer) ───┘   CrudService, ApplicationService,
                 │                             LetterService (dompdf), AuditLogger
                 └─────────────────────────────────────────────────────────┘
```

**Un champ = une description.** `src/Resource/ResourceRegistry.php` décrit chaque ressource (profil, projets, candidatures…) : type, libellé, choix possibles. Cette description alimente l'API générique, les formulaires de l'admin (générés avec React Hook Form + Zod) et les schémas JSON des outils MCP. Les règles métier vivent une seule fois dans `src/Service/`, et toute écriture passe par `AuditLogger`.

| Besoin | Choix |
|---|---|
| Back | Symfony 7.4 LTS, Doctrine ORM + migrations, MariaDB |
| Site public | Twig, Stimulus (AssetMapper, sans build JS), polices auto-hébergées |
| Admin | React 19, TypeScript strict, TanStack Router et Query, React Hook Form, Zod, Tiptap, dnd-kit |
| Sécurité | Connexion par formulaire, TOTP (`scheb/2fa`), limite de tentatives, CSRF, jetons MCP hachés (SHA-256), CSP |
| PDF | dompdf (rendu Twig → PDF, sans service externe) |
| Qualité | PHPUnit, PHPStan niveau 8, PHP-CS-Fixer, Vitest, ESLint, GitHub Actions |

> Pourquoi ni Docker, ni PostgreSQL, ni Gotenberg en production ? Le VPS est partagé : 1 Go de RAM pour une quinzaine d'autres sites. La version native (PHP-FPM et MariaDB déjà présents, PDF avec dompdf) remplit les mêmes besoins sans les mettre en danger.

## Installation locale

Prérequis : Docker et Node 22+. PHP tourne dans un conteneur (`deploy/php.Dockerfile`).

```bash
make php-image    # image PHP 8.5 + intl, gd, pdo_mysql, pdo_sqlite + composer
echo "APP_SECRET=$(openssl rand -hex 16)" > .env.local
make install      # dépendances PHP et admin
make db           # MariaDB locale, migrations, import du contenu de l'ancien site
docker run --rm -it --network host -u $(id -u):$(id -g) -v $PWD:/app -w /app pf-php \
  php bin/console app:create-admin vous@example.com   # affiche la clé TOTP à ajouter dans l'application d'authentification
make serve        # http://127.0.0.1:8765 (admin : /admin)
```

## Tests

```bash
make test         # PHP-CS-Fixer, PHPStan niveau 8, PHPUnit, puis typecheck, ESLint et Vitest de l'admin
```

Les tests fonctionnels couvrent le site (contenu, SEO, contact, anti-spam), la sécurité (accès, CSRF), le cycle de vie d'une candidature, la génération de lettre et de PDF, et le serveur MCP (jetons, droits lecture / écriture).

## Serveur MCP

Créez un jeton dans **Admin → Jetons MCP** (il n'est affiché qu'une fois), puis :

```bash
claude mcp add --transport http portfolio https://ydeloustal.fr/_mcp --header "Authorization: Bearer <jeton>"
```

Outils : `get_profile`, `update_profile`, `update_readme`, `list_projects`, `upsert_project`, `delete_project`, `reorder_projects`, `upsert_skill`, `upsert_timeline_item`, `list_applications`, `get_application`, `create_application`, `update_application`, `log_event`, `due_followups`, `application_stats`, `upsert_company`, `upsert_contact`, `list_letter_templates`, `get_letter_template`, `update_letter_template`, `generate_letter` (texte + lien PDF signé valable 7 jours), `update_letter`, `list_messages`, `mark_message_read`.

Un jeton « lecture seule » ne peut appeler que les outils de lecture.

## Déploiement

`deploy/deploy.sh` construit une release en local (dépendances sans dev, assets et admin compilés), l'envoie dans `/var/www/portfolio-app/releases/<date>`, joue les migrations, puis bascule le lien `current` de façon atomique. Les 3 dernières releases sont conservées pour un retour arrière immédiat (`ln -sfn releases/<précédente> current`).

Sur le serveur, `shared/` contient `.env.local` (secrets, jamais commité), `var/` (cache, journaux, sessions) et `uploads/`. La configuration nginx (HTTPS, HSTS, CSP, cache des assets) est dans `deploy/nginx.conf`.

Relances : `bin/console app:followups:digest` envoie chaque matin la liste des candidatures à relancer (cron).
