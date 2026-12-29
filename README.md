# Portfolio — ydeloustal.fr

[![CI](https://github.com/ydeloustal/Portfolio/actions/workflows/ci.yml/badge.svg)](https://github.com/ydeloustal/Portfolio/actions/workflows/ci.yml)
![PHPStan niveau 8](https://img.shields.io/badge/PHPStan-niveau%208-brightgreen)
![Symfony 7.4 LTS](https://img.shields.io/badge/Symfony-7.4%20LTS-black)

Mon portfolio, et l'outil personnel qui me sert à gérer ma recherche de stage.

- **Site public** ([ydeloustal.fr](https://ydeloustal.fr)) : les trois premiers projets épinglés sont des fenêtres ouvertes dès le premier écran, chacune à sa couleur. Suivent leurs études de cas, les autres projets en liste, le parcours, les compétences (avec les projets où les vérifier) et le contact. Rendu côté serveur, thèmes clair et sombre, police Schibsted Grotesk servie par le site, contenu entièrement géré depuis l'admin.
- **Fenêtre de projet** : le site en ligne dans un cadre, une reproduction dans la page pour les programmes en terminal (`assets/previews/`), ou les captures quand le site ne peut pas s'afficher ici. Sur petit écran, elle est en plein écran et remplace le cadre, inutilisable au doigt, par des captures à faire glisser et un lien. Ouverte, elle prend l'adresse de la page du projet (`/projets/{slug}`), qui sert aussi de version sans JavaScript.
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
| Site public | Twig, Stimulus (AssetMapper, sans build JS), police auto-hébergée, captures en WebP responsive (GD) |
| Admin | React 19, TypeScript strict, TanStack Router et Query, React Hook Form, Zod, Tiptap, dnd-kit |
| Sécurité | Connexion par formulaire, TOTP (`scheb/2fa`), limite de tentatives, CSRF, jetons MCP hachés (SHA-256), CSP à nonces |
| PDF | dompdf (rendu Twig → PDF, sans service externe) |
| Qualité | PHPUnit, PHPStan niveau 8, PHP-CS-Fixer, Vitest, ESLint, GitHub Actions |

> Pourquoi ni Docker, ni PostgreSQL, ni Gotenberg en production ? Le VPS est partagé : 1 Go de RAM pour une quinzaine d'autres sites. La version native (PHP-FPM et MariaDB déjà présents, PDF avec dompdf) remplit les mêmes besoins sans les mettre en danger.

### Le site public en bref

- **Styles** : `assets/styles/app.css` (tokens en tête de fichier, puis les pages) et `window.css` (fenêtre de projet et aperçus), chargé une fois la page affichée.
- **Couleurs d'un projet** : une seule se choisit dans l'admin. `src/Service/Palette.php` en tire l'aplat, le texte et l'accent des deux thèmes, avec un contraste WCAG AA garanti par les tests.
- **Images** : à l'envoi, `ImageVariants` crée des WebP de 480 à 1920 px dans `uploads/v/`. Pas d'AVIF : l'encoder demande plus de 100 Mo de mémoire, trop pour ce serveur. `ShareImage` compose l'image Open Graph de chaque projet à la première demande.
- **CSP** : `CspListener` envoie une politique à nonces. Donc aucun attribut `style=` ni `onclick=` dans les gabarits publics, un test le vérifie.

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

Les tests couvrent le site (contenu, études de cas, SEO, CSP, page 404, redirections, contact avec et sans JavaScript), les couleurs et les images, la sécurité (accès, CSRF, hôte falsifié, fichiers envoyés), le cycle de vie d'une candidature, l'aller-retour CSV, la génération de lettre et de PDF, la purge des messages et le serveur MCP (jetons, droits lecture / écriture). La CI les lance sur PHP 8.4 (version minimale) et 8.6 (version du serveur).

## Serveur MCP

Créez un jeton dans **Admin → Jetons MCP** (il n'est affiché qu'une fois), puis :

```bash
claude mcp add --transport http portfolio https://ydeloustal.fr/_mcp --header "Authorization: Bearer <jeton>"
```

Outils :

- **Site** : `get_profile`, `update_profile`, `update_readme`, `list_projects`, `upsert_project`, `delete_project`, `reorder_projects`, `list_skills`, `upsert_skill`, `delete_skill`, `reorder_skills`, `list_timeline`, `upsert_timeline_item`, `delete_timeline_item`, `reorder_timeline`, `upload_file`, `list_messages`, `mark_message_read`, `archive_message`.
- **Candidatures** : `list_applications`, `get_application`, `create_application`, `update_application`, `delete_application`, `log_event`, `due_followups`, `application_stats`, `list_companies`, `upsert_company`, `delete_company`, `list_contacts`, `upsert_contact`, `delete_contact`.
- **Lettres** : `list_letter_templates`, `get_letter_template`, `update_letter_template`, `generate_letter` (texte et lien PDF signé valable 7 jours), `update_letter`.

Un jeton « lecture seule » ne peut appeler que les outils de lecture.

## Déploiement

```bash
deploy/deploy.sh              # met en ligne la version commitée (HEAD)
deploy/rollback.sh            # remet la version précédente
deploy/rollback.sh <hôte> <release>   # remet une version précise
```

`deploy.sh` construit une release en local (dépendances sans dev, assets et admin compilés depuis HEAD) et l'envoie dans `/var/www/portfolio-app/releases/<date>`. Sur le serveur, il sauvegarde la base, joue les migrations, prépare les images, vérifie que l'accueil répond, puis bascule le lien `current` de façon atomique.

| Panne | Effet |
|---|---|
| Avant la bascule | la release est supprimée, le site n'a pas bougé |
| Après la bascule (accueil en erreur, TLS, connexion refusée) | retour automatique à la version précédente |

Un retour arrière change le code, jamais la base. Une migration doit donc rester lisible par la version précédente : des ajouts seulement. Les 5 dernières sauvegardes sont dans `shared/backups/` ; en restaurer une efface ce qui a été saisi depuis.

Sur le serveur, `shared/` contient `.env.local` (secrets, jamais commité), `var/` (journaux, sessions), `uploads/` et `backups/`. La configuration nginx (HTTPS, HSTS, CSP, compression, cache) est dans `deploy/nginx.conf` : elle se copie **à la main**, puis `sudo nginx -t && sudo systemctl reload nginx`.

Tâches planifiées (cron de l'utilisateur `www-data`) :

- `bin/console app:followups:digest`, chaque matin : liste des candidatures à relancer ;
- `bin/console app:messages:purge`, chaque mois : supprime les messages de plus de 3 ans, comme promis dans la page Confidentialité.

Une seule fois, juste après la mise en ligne de la refonte v5, depuis `/var/www/portfolio-app/current` :

```bash
sudo -u www-data php bin/console --env=prod app:import-case-studies --dry-run   # montre ce qui changera
sudo -u www-data php bin/console --env=prod app:import-case-studies
```

La commande remplit les études de cas et les captures de `data/etudes/`. Elle ne touche ni aux champs déjà remplis, ni à une capture changée depuis l'admin, ni à un projet déjà importé.
