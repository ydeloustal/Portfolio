<?php

namespace App\Resource;

use App\Entity;

/**
 * Description unique des ressources éditables.
 *
 * Sert à la fois à l'API (/api), à l'admin React (formulaires générés depuis /api/_schema)
 * et aux outils MCP : un champ est décrit une fois, au même endroit.
 *
 * Types : string, text, markdown, html, email, url, int, bool, date, tags, choice, relation, file, images, color.
 */
final class ResourceRegistry
{
    /** @return array<string, array{class: class-string, label: string, singular: string, order: array<string,string>, title: string, fields: array<string, array<string, mixed>>, singleton?: bool, readonly?: bool, deletable?: bool}> */
    public static function all(): array
    {
        return [
            'profile' => [
                'class' => Entity\Profile::class, 'label' => 'Profil', 'singular' => 'profil', 'singleton' => true, 'deletable' => false,
                'order' => ['id' => 'ASC'], 'title' => 'name',
                'fields' => [
                    'name' => ['type' => 'string', 'label' => 'Nom', 'required' => true],
                    'handle' => ['type' => 'string', 'label' => 'Pseudo', 'required' => true],
                    'headline' => ['type' => 'string', 'label' => 'Titre (SEO)'],
                    'intro' => ['type' => 'string', 'label' => 'Accroche', 'help' => "Grand titre de l'accueil."],
                    'bio' => ['type' => 'text', 'label' => 'Présentation', 'help' => "La première phrase suit le titre de l'accueil, la suite ouvre le parcours."],
                    'status' => ['type' => 'string', 'label' => 'Statut', 'help' => 'Ex. « Recherche un stage ». Vide = masqué.'],
                    'searchPeriod' => ['type' => 'string', 'label' => 'Période recherchée', 'help' => 'Sous le statut, ex. « 12 avril → 2 août 2027, 16 semaines ». Les deux dates dessinent aussi le calendrier du bloc Contact.'],
                    'searchField' => ['type' => 'string', 'label' => 'Domaine recherché', 'help' => 'Ex. « Web, mobile, back-end, full stack ou jeu vidéo ».'],
                    'city' => ['type' => 'string', 'label' => 'Ville'],
                    'email' => ['type' => 'email', 'label' => 'Email public'],
                    'phone' => ['type' => 'string', 'label' => 'Téléphone (lettres uniquement)'],
                    'githubUrl' => ['type' => 'url', 'label' => 'GitHub'],
                    'linkedinUrl' => ['type' => 'url', 'label' => 'LinkedIn'],
                    'readme' => ['type' => 'markdown', 'label' => 'README', 'help' => "N'est plus affiché sur le site public (l'accueil utilise l'accroche et la présentation)."],
                    'photoPath' => ['type' => 'file', 'label' => 'Photo', 'accept' => 'image'],
                    'cvPath' => ['type' => 'file', 'label' => 'CV (PDF)', 'accept' => 'pdf'],
                    'yearsExperience' => ['type' => 'int', 'label' => "Années d'expérience"],
                    'technologiesCount' => ['type' => 'int', 'label' => 'Nombre de technos'],
                    'seoDescription' => ['type' => 'text', 'label' => 'Description SEO'],
                ],
            ],
            'projects' => [
                'class' => Entity\Project::class, 'label' => 'Projets', 'singular' => 'projet',
                'order' => ['position' => 'ASC', 'id' => 'ASC'], 'title' => 'title', 'sortable' => true,
                'fields' => [
                    'title' => ['type' => 'string', 'label' => 'Titre', 'required' => true, 'list' => true],
                    'slug' => ['type' => 'string', 'label' => 'Slug', 'required' => true, 'help' => 'Nom affiché façon dépôt : minuscules et tirets.', 'list' => true],
                    'label' => ['type' => 'string', 'label' => 'Étiquette', 'help' => 'SAÉ 401, Perso…', 'list' => true],
                    'kind' => ['type' => 'choice', 'label' => 'Type', 'choices' => Entity\Project::KINDS, 'list' => true, 'help' => "Choisit l'aperçu de la fenêtre : site dans un cadre, téléphone ou terminal."],
                    'color' => ['type' => 'color', 'label' => 'Couleur', 'help' => 'Teinte de la vignette, de la fenêtre et de la page du projet.'],
                    'tagline' => ['type' => 'string', 'label' => 'Phrase d\'accroche', 'help' => '160 caractères au plus. Accueil, liste des projets et moteurs de recherche. Vide : première phrase de la description courte.'],
                    'summary' => ['type' => 'text', 'label' => 'Description courte', 'required' => true],
                    'problem' => ['type' => 'text', 'label' => 'Étude de cas : le problème'],
                    'role' => ['type' => 'text', 'label' => 'Étude de cas : mon rôle', 'help' => 'Ce que vous avez fait, et la taille de l\'équipe.'],
                    'choices' => ['type' => 'text', 'label' => 'Étude de cas : mes choix'],
                    'difficulty' => ['type' => 'text', 'label' => 'Étude de cas : la difficulté'],
                    'result' => ['type' => 'text', 'label' => 'Étude de cas : le résultat', 'help' => 'Les parties vides ne s\'affichent pas.'],
                    'description' => ['type' => 'markdown', 'label' => 'Description longue', 'help' => 'Affichée sous l\'étude de cas, dans « En détail ».'],
                    'image' => ['type' => 'file', 'label' => 'Capture principale', 'accept' => 'image', 'help' => 'Le site tel quel, sans cadre ni fond, en largeur (1280 × 800 au moins).'],
                    'screens' => ['type' => 'images', 'label' => 'Autres captures', 'help' => 'Dans l\'ordre d\'affichage. La première en hauteur sert d\'écran de téléphone sur l\'accueil.'],
                    'languages' => ['type' => 'tags', 'label' => 'Langages', 'help' => 'Vue, PHP, JavaScript, Python, React Native, HTML, Twig…'],
                    'technologies' => ['type' => 'tags', 'label' => 'Technologies'],
                    'date' => ['type' => 'date', 'label' => 'Date', 'list' => true],
                    'demoUrl' => ['type' => 'url', 'label' => 'URL de démo', 'help' => "Pour un site web ou une expérience interactive, chargée dans l'aperçu."],
                    'embed' => ['type' => 'bool', 'label' => 'S\'affiche dans un cadre', 'default' => true, 'help' => 'À décocher si le site l\'interdit : la fenêtre montre alors les captures et un lien.'],
                    'previewNote' => ['type' => 'string', 'label' => "Aide sous l'aperçu", 'help' => 'Ex. « Tapez next puis Entrée pour commencer. »'],
                    'repoUrl' => ['type' => 'url', 'label' => 'URL du dépôt'],
                    'pinned' => ['type' => 'bool', 'label' => 'Épinglé', 'list' => true, 'help' => 'Les trois premiers projets épinglés ouvrent l\'accueil, les autres suivent dans la liste.'],
                    'published' => ['type' => 'bool', 'label' => 'Publié', 'list' => true],
                    'position' => ['type' => 'int', 'label' => 'Ordre'],
                ],
            ],
            'skills' => [
                'class' => Entity\Skill::class, 'label' => 'Compétences', 'singular' => 'compétence',
                'order' => ['position' => 'ASC', 'id' => 'ASC'], 'title' => 'name', 'sortable' => true,
                'fields' => [
                    'category' => ['type' => 'string', 'label' => 'Catégorie', 'required' => true, 'list' => true, 'help' => "Les compétences d'une même catégorie forment un groupe, dans l'ordre de la liste."],
                    'name' => ['type' => 'string', 'label' => 'Nom', 'required' => true, 'list' => true],
                    'position' => ['type' => 'int', 'label' => 'Ordre'],
                ],
            ],
            'timeline' => [
                'class' => Entity\TimelineItem::class, 'label' => 'Parcours', 'singular' => 'étape',
                'order' => ['position' => 'ASC', 'id' => 'ASC'], 'title' => 'title', 'sortable' => true,
                'fields' => [
                    'title' => ['type' => 'string', 'label' => 'Titre', 'required' => true, 'list' => true],
                    'period' => ['type' => 'string', 'label' => 'Période', 'list' => true],
                    'description' => ['type' => 'text', 'label' => 'Description'],
                    'current' => ['type' => 'bool', 'label' => 'En cours', 'list' => true],
                    'position' => ['type' => 'int', 'label' => 'Ordre'],
                ],
            ],
            'messages' => [
                'class' => Entity\Message::class, 'label' => 'Messages', 'singular' => 'message',
                'order' => ['createdAt' => 'DESC'], 'title' => 'name', 'creatable' => false,
                'fields' => [
                    'name' => ['type' => 'string', 'label' => 'Nom', 'readonly' => true, 'list' => true],
                    'email' => ['type' => 'email', 'label' => 'Email', 'readonly' => true, 'list' => true],
                    'body' => ['type' => 'text', 'label' => 'Message', 'readonly' => true],
                    'createdAt' => ['type' => 'datetime', 'label' => 'Reçu le', 'readonly' => true, 'list' => true],
                    'readAt' => ['type' => 'datetime', 'label' => 'Lu le', 'list' => true],
                    'archived' => ['type' => 'bool', 'label' => 'Archivé', 'list' => true],
                ],
            ],
            'companies' => [
                'class' => Entity\Company::class, 'label' => 'Entreprises', 'singular' => 'entreprise',
                'order' => ['name' => 'ASC'], 'title' => 'name',
                'fields' => [
                    'name' => ['type' => 'string', 'label' => 'Nom', 'required' => true, 'list' => true],
                    'address' => ['type' => 'text', 'label' => 'Adresse'],
                    'city' => ['type' => 'string', 'label' => 'Ville', 'list' => true],
                    'website' => ['type' => 'url', 'label' => 'Site web', 'list' => true],
                    'notes' => ['type' => 'text', 'label' => 'Notes'],
                ],
            ],
            'contacts' => [
                'class' => Entity\Contact::class, 'label' => 'Contacts', 'singular' => 'contact',
                'order' => ['name' => 'ASC'], 'title' => 'name',
                'fields' => [
                    'name' => ['type' => 'string', 'label' => 'Nom', 'required' => true, 'list' => true],
                    'company' => ['type' => 'relation', 'label' => 'Entreprise', 'resource' => 'companies', 'list' => true],
                    'role' => ['type' => 'string', 'label' => 'Rôle', 'list' => true],
                    'email' => ['type' => 'email', 'label' => 'Email', 'list' => true],
                    'phone' => ['type' => 'string', 'label' => 'Téléphone'],
                    'linkedinUrl' => ['type' => 'url', 'label' => 'LinkedIn'],
                ],
            ],
            'applications' => [
                'class' => Entity\Application::class, 'label' => 'Candidatures', 'singular' => 'candidature',
                'order' => ['updatedAt' => 'DESC'], 'title' => 'jobTitle',
                'fields' => [
                    'company' => ['type' => 'relation', 'label' => 'Entreprise', 'resource' => 'companies', 'list' => true],
                    'jobTitle' => ['type' => 'string', 'label' => 'Poste', 'required' => true, 'list' => true],
                    'type' => ['type' => 'choice', 'label' => 'Type', 'choices' => Entity\Application::TYPES, 'list' => true],
                    'status' => ['type' => 'choice', 'label' => 'Statut', 'choices' => Entity\Application::STATUSES, 'list' => true],
                    'priority' => ['type' => 'choice', 'label' => 'Priorité', 'choices' => ['1' => 'Haute', '2' => 'Normale', '3' => 'Basse'], 'cast' => 'int'],
                    'source' => ['type' => 'choice', 'label' => 'Source', 'choices' => Entity\Application::SOURCES, 'list' => true],
                    'offerUrl' => ['type' => 'url', 'label' => "Lien de l'offre"],
                    'contact' => ['type' => 'relation', 'label' => 'Contact', 'resource' => 'contacts'],
                    'location' => ['type' => 'string', 'label' => 'Lieu'],
                    'remote' => ['type' => 'string', 'label' => 'Télétravail'],
                    'rhythm' => ['type' => 'string', 'label' => 'Rythme'],
                    'contractStart' => ['type' => 'date', 'label' => 'Début du contrat'],
                    'contractEnd' => ['type' => 'date', 'label' => 'Fin du contrat'],
                    'salary' => ['type' => 'string', 'label' => 'Rémunération'],
                    'sentAt' => ['type' => 'date', 'label' => "Date d'envoi", 'list' => true],
                    'responseAt' => ['type' => 'date', 'label' => 'Date de réponse'],
                    'responseSummary' => ['type' => 'text', 'label' => 'Résumé de la réponse'],
                    'nextFollowUpAt' => ['type' => 'date', 'label' => 'Prochaine relance', 'list' => true, 'help' => 'Calculée automatiquement (J+7 puis J+14), modifiable.'],
                    'followUpCount' => ['type' => 'int', 'label' => 'Relances faites', 'readonly' => true],
                    'cvVersion' => ['type' => 'string', 'label' => 'Version du CV'],
                    'notes' => ['type' => 'text', 'label' => 'Notes'],
                    'updatedAt' => ['type' => 'datetime', 'label' => 'Modifiée le', 'readonly' => true],
                ],
            ],
            'letter_templates' => [
                'class' => Entity\LetterTemplate::class, 'label' => 'Modèles de lettre', 'singular' => 'modèle',
                'order' => ['isDefault' => 'DESC', 'name' => 'ASC'], 'title' => 'name',
                'fields' => [
                    'name' => ['type' => 'string', 'label' => 'Nom', 'required' => true, 'list' => true],
                    'subject' => ['type' => 'string', 'label' => 'Objet', 'list' => true],
                    'body' => ['type' => 'html', 'label' => 'Corps', 'required' => true],
                    'isDefault' => ['type' => 'bool', 'label' => 'Modèle principal', 'list' => true],
                ],
            ],
            'letters' => [
                'class' => Entity\Letter::class, 'label' => 'Lettres', 'singular' => 'lettre', 'creatable' => false,
                'order' => ['updatedAt' => 'DESC'], 'title' => 'subject',
                'fields' => [
                    'application' => ['type' => 'relation', 'label' => 'Candidature', 'resource' => 'applications', 'readonly' => true, 'list' => true],
                    'subject' => ['type' => 'string', 'label' => 'Objet', 'list' => true],
                    'body' => ['type' => 'html', 'label' => 'Texte final'],
                    'variables' => ['type' => 'json', 'label' => 'Variables', 'readonly' => true],
                    'updatedAt' => ['type' => 'datetime', 'label' => 'Modifiée le', 'readonly' => true, 'list' => true],
                ],
            ],
            'tokens' => [
                'class' => Entity\ApiToken::class, 'label' => 'Jetons MCP', 'singular' => 'jeton', 'creatable' => false,
                'order' => ['createdAt' => 'DESC'], 'title' => 'name',
                'fields' => [
                    'name' => ['type' => 'string', 'label' => 'Nom', 'readonly' => true, 'list' => true],
                    'scope' => ['type' => 'choice', 'label' => 'Droits', 'choices' => ['read' => 'Lecture', 'write' => 'Lecture + écriture'], 'readonly' => true, 'list' => true],
                    'createdAt' => ['type' => 'datetime', 'label' => 'Créé le', 'readonly' => true, 'list' => true],
                    'expiresAt' => ['type' => 'datetime', 'label' => 'Expire le', 'readonly' => true, 'list' => true],
                    'lastUsedAt' => ['type' => 'datetime', 'label' => 'Dernière utilisation', 'readonly' => true, 'list' => true],
                    'revokedAt' => ['type' => 'datetime', 'label' => 'Révoqué le', 'readonly' => true, 'list' => true],
                ],
            ],
            'audit' => [
                'class' => Entity\AuditLog::class, 'label' => 'Journal', 'singular' => 'entrée', 'readonly' => true,
                'order' => ['createdAt' => 'DESC'], 'title' => 'action',
                'fields' => [
                    'createdAt' => ['type' => 'datetime', 'label' => 'Date', 'list' => true],
                    'actor' => ['type' => 'string', 'label' => 'Auteur', 'list' => true],
                    'action' => ['type' => 'string', 'label' => 'Action', 'list' => true],
                    'resource' => ['type' => 'string', 'label' => 'Ressource', 'list' => true],
                    'resourceId' => ['type' => 'int', 'label' => 'N°', 'list' => true],
                    'changes' => ['type' => 'json', 'label' => 'Modifications'],
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function get(string $name): array
    {
        return self::all()[$name] ?? throw new \App\Exception\NotFound("Ressource inconnue : $name");
    }
}
