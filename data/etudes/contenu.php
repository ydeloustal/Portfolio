<?php

/*
 * Études de cas et captures de décembre 2026, importées une seule fois par « app:import-case-studies ».
 * Ensuite, tout se modifie dans l'admin. Faits et rôles donnés par Yoan ; rien n'est inventé, une partie inconnue reste vide.
 *
 * color : [ancienne, nouvelle], remplacée seulement si l'ancienne est encore en place.
 * shots : la première capture remplace l'image principale, si celle-ci est encore l'ancienne (cover).
 */
return [
    'moni' => [
        'tagline' => 'Combien me reste-t-il vraiment ce mois-ci ? Un budget personnel qui ne quitte jamais l’appareil.',
        'problem' => 'Savoir ce qu’il reste à dépenser jusqu’à la fin du mois, sans confier ses comptes à un service en ligne.',
        'role' => 'J’ai conçu et développé l’application.',
        'choices' => 'React Native et TypeScript, pour une seule base de code sur le web, Android et iOS. Les données restent dans SQLite, sur l’appareil. Une règle du linter refuse tout appel réseau : la promesse ne repose pas sur ma vigilance.',
        'difficulty' => 'Le cadre légal et la sécurité, plus que le code : ce qu’une application de budget peut afficher sans être une banque ni un conseiller financier, et comment protéger des données aussi sensibles. D’où le verrouillage, la sauvegarde chiffrée et les mentions légales.',
        'result' => 'Une version web en ligne, avec le reste à dépenser par jour, la fin de mois prévue et douze mois de prévisions.',
        'demoUrl' => 'https://moni.ydeloustal.fr/',
        // Son serveur envoie X-Frame-Options: DENY : à repasser à vrai une fois l'en-tête changé (voir README).
        'embed' => false,
        'color' => ['#16a34a', '#c4f03c'],
        'cover' => '/uploads/cover-moni-65ddd5df.webp',
        'shots' => ['moni-grand-ecran' => 'Sur ordinateur', 'moni-accueil' => 'L’accueil', 'moni-previsions' => 'Les prévisions'],
    ],
    'hostkeep' => [
        'tagline' => 'Un serveur Linux surveillé et réparé depuis un téléphone, sans jamais exposer un accès root.',
        'problem' => 'Charge, sites, certificats, sauvegardes, mises à jour : tenir un petit serveur oblige à ouvrir un terminal tous les jours. Hostkeep réunit tout cela sur cinq pages, lisibles sur un téléphone.',
        'role' => 'J’ai conçu et développé le panneau, de l’installateur en Bash à l’interface.',
        'choices' => 'PHP natif et JavaScript sans framework, pour s’installer sans étape de build. La page web n’a aucun droit root : chaque action passe par un seul script en liste blanche, qui revalide chaque argument et journalise tout.',
        'difficulty' => 'La sécurité : permettre à une page web de redémarrer un service ou de restaurer une base sans ouvrir de porte. S’y ajoutent quatre rôles vérifiés à chaque requête, la double authentification et des sessions révocables.',
        'result' => 'Une installation en une ligne sur Debian ou Ubuntu, sans toucher aux sites déjà en place. Le code est public, sous licence MIT.',
        'cover' => '/uploads/cover-hostkeep-9821ed47.webp',
        'shots' => ['hostkeep-accueil' => 'L’état du serveur', 'hostkeep-telephone' => 'Sur téléphone', 'hostkeep-telephone-securite' => 'L’audit, sur téléphone', 'hostkeep-sites' => 'Les sites', 'hostkeep-securite' => 'L’audit de sécurité'],
    ],
    'penderie' => [
        'tagline' => 'Une garde-robe partagée en famille ou en colocation, où chacun ne voit que ce qu’il doit voir.',
        'problem' => 'Dans un foyer, les vêtements se partagent, se prêtent et se perdent. Il fallait les ranger par logement, pièce et rangement, sans que chacun voie tout chez les autres.',
        'role' => 'Projet d’études : j’ai développé l’application en suivant un cahier des charges, du modèle de données à l’interface.',
        'choices' => 'Symfony 7.4 et Doctrine côté serveur, React dans les pages. Des rôles par logement, des pièces privées, et une règle simple : une ressource interdite répond 404, jamais 403. On ne peut pas savoir qu’elle existe.',
        'result' => 'Une interface en français, en anglais et en allemand. 438 tests PHPUnit couvrent 100 % des lignes, et chaque livraison repasse par eux.',
        'color' => ['#6d071a', '#c2185b'],
        'cover' => '/uploads/cover-penderie-fa50a425.webp',
        'shots' => ['penderie-maison' => 'Les pièces du logement', 'penderie-aujourdhui' => 'La tenue du jour', 'penderie-collection' => 'La collection', 'penderie-looks' => 'Les looks de la semaine'],
    ],
    'troco' => [
        'tagline' => 'Échanger des services sans argent : on aide quelqu’un, quelqu’un nous aide en retour.',
        'problem' => 'Mettre en relation des personnes qui échangent des cours, du bricolage ou un coup de main, sans paiement.',
        'role' => 'Chef de projet, seul développeur back-end et lead développeur front-end et full stack, dans une équipe de 6 dont 4 développeurs.',
        'choices' => 'L’API d’abord, avec Symfony et API Platform : ressources, filtres, validation, règles d’accès et connexion par JWT. L’interface Vue.js s’est construite dessus, en français et en anglais.',
        'result' => 'Un vrai découpage entre front et back, comme en entreprise.',
        'cover' => '/uploads/cover-troco.webp',
        'shots' => ['troco-accueil' => 'L’accueil', 'troco-telephone' => 'Sur téléphone'],
    ],
    'portfolio' => [
        'tagline' => 'Ce site, et l’outil qui gère ma recherche de stage.',
        'problem' => 'Un portfolio se périme vite, et une recherche de stage se perd dans un tableur. Les deux sont réunis ici.',
        'role' => 'J’ai conçu et développé le site, l’admin et le serveur MCP.',
        'choices' => 'Un champ se décrit une seule fois : l’API, les formulaires React de l’admin et les outils MCP en découlent. Les pages publiques sont rendues par Symfony, sans étape de build JavaScript.',
        'difficulty' => 'Le serveur : 1 Go de mémoire, partagé avec une quinzaine d’autres sites. Donc ni Docker ni service supplémentaire en production, et des images en WebP plutôt qu’en AVIF, trop gourmand à encoder.',
        'result' => 'Un déploiement par releases avec retour arrière, PHPStan au niveau 8 et des tests à chaque push.',
        'cover' => '/uploads/cover-portfolio.webp',
        'shots' => ['portfolio-accueil' => 'L’accueil', 'portfolio-telephone' => 'Sur téléphone', 'portfolio-candidatures' => 'Le suivi des candidatures (données fictives)', 'portfolio-pipeline' => 'Le pipeline (données fictives)'],
    ],
    'meltout' => [
        'tagline' => 'Un jeu à 2 contre 2 où chaque équipe pilote une seule bougie à deux.',
        'problem' => 'Un jeu pour la table cocktail Anatidae : quatre joueurs autour de l’écran, trois boutons chacun, et un PC sans carte graphique.',
        'role' => 'Chef de projet et développeur, dans une équipe de 3.',
        'choices' => 'Unity 6, exporté en WebGL. Tout le jeu est construit par code au lancement, et les réglages de combat sont réunis au même endroit.',
        'difficulty' => 'Tourner dans Firefox sur une puce graphique intégrée : le rendu est allégé, et les manettes sont lues par un plugin JavaScript.',
        'result' => 'Six classes, leurs capacités spéciales et deux cartes : un labyrinthe et une forêt.',
        'cover' => '/uploads/cover-meltout-dd30ff94.webp',
        'shots' => ['meltout-affiche' => 'L’affiche', 'meltout-partie' => 'Une partie', 'meltout-vote' => 'Le vote de la carte'],
    ],
    'datarail' => [
        'tagline' => 'Train, voiture ou avion : temps, CO₂ et stress comparés pour un même trajet.',
        'problem' => 'Et pourquoi ne pas prendre le train ? Répondre avec des données publiques, et rendre les écarts lisibles.',
        'role' => 'Nous étions deux, et nous avons tout partagé.',
        'choices' => 'Des jeux de données Open Data croisés par des API REST, et des graphiques interactifs en JavaScript.',
        'result' => 'Un site disponible en plusieurs langues.',
        'cover' => '/uploads/cover-datarail.webp',
        'shots' => ['datarail-accueil' => 'L’accueil', 'datarail-telephone' => 'Sur téléphone'],
    ],
    'recit-interactif' => [
        'tagline' => 'Une histoire qu’on lit en tapant des commandes dans un vieux terminal.',
        'problem' => 'Raconter une histoire à embranchements avec un clavier pour seule manette : des commandes, des énigmes et de l’art ASCII.',
        'role' => 'Développeur front-end, dans une équipe de 5 dont 4 développeurs.',
        'choices' => 'Un moteur en JavaScript sans framework, et un scénario entièrement décrit en JSON : l’histoire se modifie sans toucher au code.',
        'cover' => '/uploads/cover-recit-interactif.webp',
        'shots' => ['recit-terminal' => 'Le terminal'],
    ],
    'dernier-convoi' => [
        'tagline' => 'Un escape game en réalité virtuelle : l’un conduit, l’autre a la carte, et ils n’ont qu’une radio.',
        'problem' => 'Faire coopérer deux joueurs qui ne se voient pas : le Convoyeur a les choix, l’Opérateur a le manuel.',
        'role' => 'Nous sommes deux développeurs. Le projet est en cours.',
        'choices' => 'Une radio fixe, qui oblige à écouter, à mémoriser, puis à revenir transmettre. On se déplace en marchant, sans locomotion artificielle.',
        'result' => 'Un prototype pour Meta Quest, dont les distances et le rythme ont été réglés avec un playtest papier.',
    ],
];
