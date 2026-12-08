<?php

// Contenu repris du site actuel (ydeloustal.fr) et de la maquette v4.
// Utilisé une seule fois par « bin/console app:import-legacy ».

return [
    'profile' => [
        'name' => 'Yoan Deloustal',
        'handle' => 'ydeloustal',
        'headline' => 'Développeur web Full Stack',
        'intro' => "Salut, moi c’est Yoan. Je développe des applications web et mobiles, de\u{00A0}l’API à\u{00A0}l’interface.",
        'bio' => 'Je suis en troisième année de BUT MMI à l’IUT de Troyes, en parcours développement web. En 2026, j’ai fait un premier stage de 10 semaines chez Heyer et Martin : outils internes, sites WordPress et déploiement.',
        'status' => 'Recherche un stage',
        'searchPeriod' => "13\u{00A0}avril → 2\u{00A0}août 2027, 16\u{00A0}semaines",
        'searchField' => 'Web, mobile, back-end, full stack ou jeu vidéo',
        'city' => 'Troyes, Aube — France',
        'email' => 'contact@ydeloustal.fr',
        'githubUrl' => 'https://github.com/ydeloustal',
        'linkedinUrl' => 'https://www.linkedin.com/in/ydeloustal',
        'yearsExperience' => 3,
        'technologiesCount' => 15,
        'seoDescription' => 'Portfolio de Yoan Deloustal, étudiant en BUT MMI à Troyes. Développement web et mobile : Symfony, Vue.js, React Native. Recherche un stage.',
        'readme' => <<<'MD'
### Salut, moi c'est Yoan

Je suis en deuxième année de **BUT MMI** à l'IUT de Troyes, en parcours développement web. Je construis des applications de bout en bout : l'API côté serveur, puis l'interface web ou mobile qui l'utilise.

- Côté serveur : `Symfony`, `API Platform`, `Node.js`
- Côté interface : `Vue.js`, `React Native`, `SCSS`
- À côté : du jeu vidéo avec `Unity`

> Je cherche une alternance en développement web, pour travailler sur des projets concrets au sein d'une équipe.
MD,
    ],
    'projects' => [
        [
            'slug' => 'troco',
            'title' => 'Troco',
            'label' => 'SAÉ 401',
            'image' => 'cover-troco.webp',
            'pinned' => true,
            'date' => '2026-04-12',
            'kind' => 'web',
            'color' => '#2fb55a',
            'summary' => 'Plateforme d\'échange de services sans argent : on aide quelqu\'un, quelqu\'un nous aide en retour. API Symfony + API Platform, front Vue.js en français et en anglais.',
            'description' => '**Troco** part d\'une question simple : et si tes compétences valaient plus que de l\'argent ? L\'application met en relation des personnes qui échangent des services (cours, bricolage, aide ponctuelle) sans paiement.

### Ce que j\'ai réalisé
- **API REST** avec Symfony et API Platform : ressources, filtres, validation et règles d\'accès.
- **Authentification JWT** : inscription, connexion et routes protégées.
- **Front Vue.js** : catalogue des services, fiches détaillées, suggestions « Peuvent vous intéresser », messagerie, notifications et panier.
- **Interface bilingue** (FR / EN) avec vue-i18n.

### Ce que j\'en retiens
Concevoir l\'API d\'abord, puis construire l\'interface dessus : un vrai découpage front / back, comme en entreprise.',
            'languages' => ['Vue', 'PHP'],
            'technologies' => ['Vue.js', 'Symfony', 'API Platform', 'JWT', 'i18n'],
            'demoUrl' => 'https://sae401.mmi24c04.mmi-troyes.fr/',
            'repoUrl' => null,
            'previewNote' => '',
        ],
        [
            'slug' => 'portfolio',
            'title' => 'Portfolio',
            'label' => 'Perso',
            'image' => 'cover-portfolio.webp',
            'pinned' => true,
            'date' => '2026-12-07',
            'kind' => 'web',
            'color' => '#ef7a2c',
            'summary' => 'Ce site, et l\'outil qui gère ma recherche de stage : Symfony 7.4, admin React + TypeScript, suivi des candidatures, lettres en PDF et serveur MCP pour Claude.',
            'description' => 'Mon portfolio est aussi mon outil de travail au quotidien.

### Site public
Interface inspirée de One UI : widgets en verre dépoli, accent orange, thèmes clair et sombre. Rendu côté serveur avec Twig et Stimulus, tout le contenu se gère depuis l\'admin.

### Admin
Application **React 19 + TypeScript** protégée par mot de passe et double authentification (TOTP) :
- suivi des candidatures en tableau ou en pipeline (glisser-déposer), relances calculées automatiquement (J+7 puis J+14), import / export CSV ;
- lettres de motivation à partir de modèles à variables, retouche dans un éditeur riche, export PDF.

### Serveur MCP
Claude peut lire et mettre à jour le portfolio et les candidatures via un jeton révocable ; chaque appel est journalisé.

### Qualité
PHPStan niveau 8, PHPUnit, Vitest, ESLint et intégration continue sur GitHub Actions. Déploiement sans coupure sur un VPS partagé.',
            'languages' => ['PHP', 'TypeScript', 'Twig'],
            'technologies' => ['Symfony', 'Doctrine', 'React', 'TypeScript', 'TanStack', 'MCP'],
            'demoUrl' => 'https://ydeloustal.fr/',
            'repoUrl' => 'https://github.com/ydeloustal/Portfolio',
            'previewNote' => 'C’est ce site : l’aperçu le charge dans sa propre fenêtre.',
        ],
        [
            'slug' => 'datarail',
            'title' => 'Datarail',
            'label' => 'SAÉ 303',
            'image' => 'cover-datarail.webp',
            'pinned' => true,
            'date' => '2026-03-02',
            'kind' => 'web',
            'color' => '#33465a',
            'summary' => 'Et pourquoi ne pas prendre le train ? Comparateur de trajets qui met face à face train, voiture et avion : temps, émissions de CO₂ et stress, à partir de l\'Open Data.',
            'description' => '**Datarail** compare le train aux autres moyens de transport à partir de données publiques (data.gouv.fr).

### Fonctionnement
L\'utilisateur saisit une ville de départ et d\'arrivée ; le site calcule et affiche, pour chaque mode de transport :
- le **temps de trajet** ;
- les **émissions de CO₂** par passager-kilomètre ;
- un **niveau de stress** ressenti (attente, conduite, imprévus).

### Ce que j\'ai réalisé
- Récupération et croisement de jeux de données Open Data via des API REST.
- Graphiques interactifs en JavaScript pour rendre les écarts lisibles d\'un coup d\'œil.
- Site disponible en plusieurs langues.',
            'languages' => ['JavaScript'],
            'technologies' => ['JavaScript', 'API REST', 'Dataviz'],
            'demoUrl' => 'https://sae303.mmi24c04.mmi-troyes.fr/',
            'repoUrl' => null,
            'previewNote' => '',
        ],
        [
            'slug' => 'task-simulator',
            'title' => 'Task Simulator',
            'label' => 'Projet',
            'image' => 'cover-task-simulator.webp',
            'pinned' => true,
            'date' => '2026-02-20',
            'kind' => 'mobile',
            'color' => '#3278e2',
            'summary' => 'Application mobile React Native de tâches partagées : la liste se met à jour toute seule toutes les 5 s, en ne récupérant que les nouveautés. API Node.js + MongoDB.',
            'description' => '**Task Simulator** simule une liste de tâches utilisée par plusieurs personnes en même temps.

### Back-end (Node.js + MongoDB)
- Modèle Mongoose (titre, statut, date de création) avec un **index sur la date** pour garder des requêtes rapides.
- `GET /tasks?after=…` ne renvoie que les tâches créées depuis la dernière synchronisation.
- `POST /simulate` génère des tâches en arrière-plan pour imiter l\'activité d\'autres utilisateurs.

### Application (React Native / Expo)
- Synchronisation automatique toutes les 5 secondes, **incrémentale** : seules les nouvelles tâches sont téléchargées puis fusionnées sans doublon.
- Liste performante (`FlatList`), tri mémorisé avec `useMemo`.
- Cartes colorées selon le statut : gris (à faire), bleu (en cours), vert (terminé).

L\'enjeu : limiter le réseau et les rendus inutiles, comme dans une vraie app mobile.',
            'languages' => ['React Native', 'JavaScript'],
            'technologies' => ['React Native', 'MongoDB', 'API REST'],
            'demoUrl' => null,
            'repoUrl' => 'https://github.com/ydeloustal/Task-simulator',
            'previewNote' => '',
        ],
        [
            'slug' => 'recit-interactif',
            'title' => 'Récit interactif',
            'label' => 'SAÉ 402',
            'image' => 'cover-recit-interactif.webp',
            'pinned' => true,
            'date' => '2026-03-20',
            'kind' => 'interactive',
            'color' => '#14776f',
            'summary' => 'Récit interactif dans un faux terminal rétro (AscOS) : on avance avec des commandes, on choisit son chemin et on résout des énigmes. Scénario entièrement décrit en JSON.',
            'description' => 'Une histoire qu\'on lit… en tapant des commandes. Le joueur est face au terminal **AscOS** d\'une mystérieuse « ASC Corporation ».

### Gameplay
- `next` pour avancer, `back` pour revenir au dernier embranchement ;
- `1` ou `2` pour choisir une zone, `hint` pour obtenir un indice sur l\'énigme en cours ;
- illustrations en art ASCII et journal horodaté façon console.

### Technique
- **Moteur en JavaScript** sans framework : lecture des commandes, historique, gestion des branches.
- **Scénario séparé du code**, décrit dans un fichier JSON : on peut écrire ou modifier l\'histoire sans toucher au moteur.',
            'languages' => ['JavaScript', 'HTML'],
            'technologies' => ['HTML/CSS', 'JavaScript', 'JSON'],
            'demoUrl' => 'https://sae402.mmi24c04.mmi-troyes.fr/',
            'repoUrl' => null,
            'previewNote' => 'Cliquez dans le terminal, puis tapez next et Entrée pour commencer.',
        ],
        [
            'slug' => 'nails-pro',
            'title' => 'Nail\'s Pro',
            'label' => 'SAÉ 301',
            'image' => 'cover-nails-pro.webp',
            'pinned' => true,
            'date' => null,
            'kind' => 'web',
            'color' => '#8b5eef',
            'summary' => 'Site vitrine pour une prothésiste ongulaire à domicile (cliente fictive) : présentation, blog et réservation en ligne. Symfony + Twig.',
            'description' => '**Nail\'s Pro** est le site d\'une prothésiste ongulaire qui se déplace à domicile (cliente fictive, projet de cours).

### Pages
- **Accueil** : grande photo, accroche « Expertise à domicile » et bouton de réservation mis en avant.
- **Blog** : articles gérés depuis la base de données.
- **Réservation** : formulaire de prise de rendez-vous.

### Technique
Symfony pour les routes, les formulaires et la base de données, templates Twig, un peu de JavaScript pour l\'interactivité. Identité visuelle douce (lavande et violet) pensée pour la cible.',
            'languages' => ['PHP', 'Twig'],
            'technologies' => ['Symfony', 'Twig', 'JavaScript'],
            'demoUrl' => 'https://sae301.mmi24c04.mmi-troyes.fr/',
            'repoUrl' => null,
            'previewNote' => '',
        ],
        [
            'slug' => 'calculatrice',
            'title' => 'Calculatrice',
            'label' => 'Perso',
            'image' => 'cover-calculatrice.webp',
            'pinned' => false,
            'date' => '2025-11-15',
            'kind' => 'terminal',
            'color' => '#306593',
            'summary' => 'Calculatrice en ligne de commande : les quatre opérations, réutilisation du résultat précédent avec « res » et gestion de la division par zéro.',
            'description' => 'Un de mes premiers programmes en **Python**.

- Saisie de deux nombres puis d\'un opérateur (`+`, `-`, `*`, `/`).
- Le mot-clé `res` réutilise le résultat précédent pour enchaîner les calculs.
- Messages d\'erreur pour la division par zéro et les opérateurs inconnus.

Objectif : prendre en main les boucles, les conditions et une première classe.',
            'languages' => ['Python'],
            'technologies' => ['Python'],
            'demoUrl' => null,
            'repoUrl' => 'https://github.com/ydeloustal/Calculator',
            'previewNote' => 'Mêmes messages et mêmes erreurs que calculator.py, y compris si l’on tape autre chose qu’un nombre.',
        ],
        [
            'slug' => 'guess-the-number',
            'title' => 'Guess the number',
            'label' => 'Perso',
            'image' => 'cover-guess-the-number.webp',
            'pinned' => false,
            'date' => '2025-11-15',
            'kind' => 'terminal',
            'color' => '#e37513',
            'summary' => 'Le jeu « plus ou moins » en terminal : trouver un nombre entre 1 et 100, avec un indice à chaque essai et le compte des tentatives.',
            'description' => 'Petit jeu en **Python** pour s\'entraîner aux bases.

- Le programme tire un nombre au hasard entre 1 et 100.
- À chaque essai, il indique si c\'est plus ou moins.
- Une fois trouvé, il affiche le nombre de tentatives.',
            'languages' => ['Python'],
            'technologies' => ['Python'],
            'demoUrl' => null,
            'repoUrl' => 'https://github.com/ydeloustal/Guess-the-Number',
            'previewNote' => 'Même logique que main.py : un nombre tiré au hasard entre 1 et 100 à chaque lancement.',
        ],
    ],
    'skills' => [
        'Interface web et mobile' => ['html', 'css', 'scss', 'javascript', 'typescript', 'vuejs', 'nuxt', 'react', 'react-native'],
        'Serveur, API et données' => ['php', 'symfony', 'api-platform', 'nodejs', 'python', 'rest-api', 'wordpress', 'sql', 'mongodb'],
        'Outils du quotidien' => ['git', 'github', 'docker', 'linux', 'bash'],
        'Jeu, 3D et design' => ['unity', 'three.js', 'photoshop', 'illustrator'],
    ],
    'timeline' => [
        ['title' => 'Recherche de stage', 'period' => 'Avril 2027', 'description' => 'Stage de 16 semaines à partir du 13 avril 2027 (jusqu\'au 2 août), en développement : web, mobile, back-end, full stack ou jeu vidéo.', 'current' => true],
        ['title' => 'Stage développeur full stack — Heyer et Martin', 'period' => 'Avril → juin 2026', 'description' => '10 semaines : outils internes (BookStack), sites WordPress, hébergement et déploiement en Bash, fiche Google Business Profile. HTML, CSS, JavaScript, PHP.', 'current' => false],
        ['title' => 'BUT MMI — IUT de Troyes', 'period' => '2024 → 2027', 'description' => 'Métiers du multimédia et de l\'internet, parcours développement web. En 3e année ; DUT MMI obtenu en 2026.', 'current' => false],
        ['title' => 'Président du BDE MMI', 'period' => '2025 → 2026', 'description' => 'Encadrement d\'une trentaine de membres et organisation d\'une dizaine d\'événements étudiants.', 'current' => false],
        ['title' => 'Baccalauréat général', 'period' => '2024', 'description' => 'Spécialités mathématiques et NSI (numérique et sciences informatiques), lycée Durzy à Villemandeur.', 'current' => false],
    ],
    'letter_template' => [
        'name' => 'Modèle principal',
        'subject' => 'Candidature — {{type_contrat}} {{poste}}',
        'body' => <<<'HTML'
<p>{{formule}}</p>
<p>Étudiant en deuxième année de BUT MMI à l'IUT de Troyes, parcours développement web, je vous adresse ma candidature pour le poste de <strong>{{poste}}</strong> en {{type_contrat}} au sein de {{entreprise}}.</p>
<p>Je conçois des applications de bout en bout : des API avec Symfony et API Platform, et les interfaces qui les utilisent, en Vue.js ou en React Native. Mes projets universitaires et personnels, visibles sur ydeloustal.fr, m'ont appris à livrer un produit complet, testé et documenté, en équipe comme en autonomie.</p>
<p>Rejoindre {{entreprise}} me permettrait de mettre ces compétences au service de projets concrets tout en continuant à progresser aux côtés de développeurs expérimentés.</p>
<p>Je serais ravi d'échanger avec vous lors d'un entretien. Je vous prie d'agréer, Madame, Monsieur, l'expression de mes salutations distinguées.</p>
HTML,
    ],
];
