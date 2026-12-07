<?php

// Contenu repris du site actuel (ydeloustal.fr) et de la maquette v4.
// Utilisé une seule fois par « bin/console app:import-legacy ».

return [
    'profile' => [
        'name' => 'Yoan Deloustal',
        'handle' => 'ydeloustal',
        'headline' => 'Développeur web Full Stack',
        'bio' => 'Étudiant en BUT MMI à Troyes. Développeur Full Stack : web, mobile et un peu de jeu vidéo.',
        'status' => 'Recherche une alternance',
        'city' => 'Troyes, Aube — France',
        'email' => 'yoandeloustal45@gmail.com',
        'githubUrl' => 'https://github.com/ydeloustal',
        'linkedinUrl' => 'https://www.linkedin.com/in/yoan-deloustal-a10045337',
        'yearsExperience' => 3,
        'technologiesCount' => 15,
        'seoDescription' => 'Portfolio de Yoan Deloustal, étudiant en BUT MMI à Troyes. Développement web et mobile : Symfony, Vue.js, React Native. Recherche une alternance.',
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
        ['slug' => 'troco', 'title' => 'Troco', 'label' => 'SAÉ 401', 'image' => 'sae401.png', 'pinned' => true, 'date' => '2026-04-12',
            'summary' => 'Application de troc. API REST avec API Platform sur Symfony, authentification JWT, front Vue.js multilingue.',
            'languages' => ['Vue', 'PHP'], 'technologies' => ['Vue.js', 'Symfony', 'API Platform', 'JWT', 'i18n'], 'demoUrl' => 'https://sae401.mmi24c04.mmi-troyes.fr/'],
        ['slug' => 'portfolio', 'title' => 'Portfolio', 'label' => 'Perso', 'image' => null, 'pinned' => true, 'date' => '2026-12-07',
            'summary' => 'Ce site : Symfony 7.4, admin React + TypeScript, suivi de candidatures, lettres en PDF et serveur MCP.',
            'languages' => ['PHP', 'TypeScript', 'Twig'], 'technologies' => ['Symfony', 'Doctrine', 'React', 'TypeScript', 'TanStack', 'MCP'], 'repoUrl' => 'https://github.com/ydeloustal/Portfolio'],
        ['slug' => 'datarail', 'title' => 'Datarail', 'label' => 'SAÉ 303', 'image' => 'sae303.jpg', 'pinned' => true, 'date' => '2026-03-02',
            'summary' => 'Dataviz de données data.gouv.fr : temps de trajet et émissions de CO₂, train contre voiture.',
            'languages' => ['JavaScript'], 'technologies' => ['JavaScript', 'API REST', 'Dataviz'], 'demoUrl' => 'https://sae303.mmi24c04.mmi-troyes.fr/'],
        ['slug' => 'task-simulator', 'title' => 'Task Simulator', 'label' => 'Projet', 'image' => 'task-sim.png', 'pinned' => true, 'date' => '2026-02-20',
            'summary' => 'Gestionnaire de tâches multi-utilisateurs en React Native, avec API REST et MongoDB.',
            'languages' => ['React Native', 'JavaScript'], 'technologies' => ['React Native', 'MongoDB', 'API REST'], 'repoUrl' => 'https://github.com/ydeloustal/Task-simulator'],
        ['slug' => 'recit-interactif', 'title' => 'Récit interactif', 'label' => 'SAÉ 402', 'image' => 'sae402.png', 'pinned' => true, 'date' => '2026-03-20',
            'summary' => 'Histoire interactive dans un terminal simulé, illustrée en ASCII, scénario décrit en JSON.',
            'languages' => ['JavaScript', 'HTML'], 'technologies' => ['HTML/CSS', 'JavaScript', 'JSON'], 'demoUrl' => 'https://sae402.mmi24c04.mmi-troyes.fr/'],
        ['slug' => 'nails-pro', 'title' => "Nail's Pro", 'label' => 'SAÉ 301', 'image' => 'sae301.jpg', 'pinned' => true, 'date' => null,
            'summary' => 'Site vitrine pour une prothésiste ongulaire fictive.',
            'languages' => ['PHP', 'Twig'], 'technologies' => ['Symfony', 'Twig', 'JavaScript'], 'demoUrl' => 'https://sae301.mmi24c04.mmi-troyes.fr/'],
        ['slug' => 'calculatrice', 'title' => 'Calculatrice', 'label' => 'Perso', 'image' => 'calc.png', 'pinned' => false, 'date' => '2025-11-15',
            'summary' => 'Calculatrice fonctionnelle en terminal.',
            'languages' => ['Python'], 'technologies' => ['Python'], 'repoUrl' => 'https://github.com/ydeloustal/Calculator'],
        ['slug' => 'guess-the-number', 'title' => 'Guess the number', 'label' => 'Perso', 'image' => 'gtn.png', 'pinned' => false, 'date' => '2025-11-15',
            'summary' => 'Jeu « devine le nombre » en terminal.',
            'languages' => ['Python'], 'technologies' => ['Python'], 'repoUrl' => 'https://github.com/ydeloustal/Guess-the-Number'],
    ],
    'skills' => [
        'Front-end' => ['html', 'css', 'scss', 'javascript', 'typescript', 'vuejs', 'react'],
        'Back-end' => ['php', 'symfony', 'api-platform', 'nodejs', 'python', 'rest-api'],
        'Mobile' => ['react-native'],
        'Données' => ['sql', 'mongodb'],
        'Outils' => ['git', 'github', 'docker', 'unity'],
    ],
    'timeline' => [
        ['title' => "Recherche d'alternance", 'period' => '2026', 'description' => 'Développement web Full Stack, mobile ou jeu vidéo.', 'current' => true],
        ['title' => 'BUT MMI — IUT de Troyes', 'period' => "2024 → aujourd'hui", 'description' => "Métiers du multimédia et de l'internet, parcours développement web, UI et UX.", 'current' => false],
        ['title' => 'Baccalauréat général', 'period' => '2024', 'description' => 'Spécialités mathématiques et informatique.', 'current' => false],
    ],
    'letter_template' => [
        'name' => 'Modèle principal',
        'subject' => 'Candidature — {{type_contrat}} {{poste}}',
        'body' => <<<'HTML'
<p>{{formule}}</p>
<p>Étudiant en deuxième année de BUT MMI à l'IUT de Troyes, parcours développement web, je vous adresse ma candidature pour le poste de <strong>{{poste}}</strong> en {{type_contrat}} au sein de {{entreprise}}.</p>
<p>Je conçois des applications de bout en bout : des API avec Symfony et API Platform, et les interfaces qui les utilisent, en Vue.js ou en React Native. Mes projets universitaires et personnels, visibles sur ydeloustal.fr, m'ont appris à livrer un produit complet, testé et documenté, en équipe comme en autonomie.</p>
<p>Rejoindre {{entreprise}} me permettrait de mettre ces compétences au service de projets concrets tout en continuant à progresser aux côtés de développeurs expérimentés. {{rythme}}</p>
<p>Je serais ravi d'échanger avec vous lors d'un entretien. Je vous prie d'agréer, Madame, Monsieur, l'expression de mes salutations distinguées.</p>
HTML,
    ],
];
