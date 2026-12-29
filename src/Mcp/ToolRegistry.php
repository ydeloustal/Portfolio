<?php

namespace App\Mcp;

use App\Entity\Application;
use App\Entity\Letter;
use App\Entity\LetterTemplate;
use App\Entity\Message;
use App\Exception\ValidationFailed;
use App\Resource\ResourceRegistry;
use App\Service\ApplicationService;
use App\Service\CrudService;
use App\Service\LetterService;
use App\Service\MessageService;
use App\Service\UploadService;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Outils MCP : de fines couches au-dessus des services, comme l'admin.
 *
 * @phpstan-type Tool array{description: string, input: array<string, mixed>, required?: list<string>, write: bool, run: \Closure(array<string, mixed>): mixed}
 */
final class ToolRegistry
{
    public function __construct(
        private readonly CrudService $crud,
        private readonly ApplicationService $applications,
        private readonly LetterService $letters,
        private readonly MessageService $messages,
        private readonly UploadService $uploads,
        private readonly UrlGeneratorInterface $urls,
        private readonly UriSigner $signer,
    ) {
    }

    /** @return array<string, Tool> */
    public function all(): array
    {
        $c = $this->crud;
        $id = ['id' => ['type' => 'integer', 'description' => 'Identifiant']];
        $upsert = fn (string $res) => function (array $a) use ($c, $res) {
            $fields = (array) ($a['fields'] ?? []);
            $o = empty($a['id']) ? $c->create($res, $fields) : $c->update($res, $c->find($res, (int) $a['id']), $fields);

            return $c->normalize($res, $o);
        };

        $list = fn (string $res) => fn () => $c->list($res)['items'];
        $delete = fn (string $res) => function (array $a) use ($c, $res) {
            $c->delete($res, $c->find($res, (int) $a['id']));

            return ['ok' => true];
        };
        $reorder = fn (string $res) => function (array $a) use ($c, $res) {
            $c->reorder($res, array_map('intval', (array) $a['ids']));

            return ['ok' => true];
        };
        $ids = ['ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Liste complète des identifiants dans le nouvel ordre']];

        return [
            'get_profile' => ['description' => 'Lit le profil public : accroche (intro, grand titre de l\'accueil), présentation (bio), statut, période et domaine de stage recherchés (searchPeriod, searchField), liens, CV…', 'input' => [], 'write' => false,
                'run' => fn () => $c->normalize('profile', $c->singleton('profile'))],
            'update_profile' => ['description' => 'Modifie des champs du profil public. intro : une ou deux phrases, la première (jusqu\'au premier point) s\'affiche en noir, la suite en gris.', 'input' => ['fields' => $this->fieldsSchema('profile')], 'required' => ['fields'], 'write' => true,
                'run' => fn (array $a) => $c->normalize('profile', $c->update('profile', $c->singleton('profile'), (array) $a['fields']))],
            'update_readme' => ['description' => 'Remplace le README (markdown) du profil. Il n\'est plus affiché sur le site public : l\'accueil utilise intro et bio.', 'input' => ['readme' => ['type' => 'string']], 'required' => ['readme'], 'write' => true,
                'run' => fn (array $a) => $c->normalize('profile', $c->update('profile', $c->singleton('profile'), ['readme' => (string) $a['readme']]))],

            'list_projects' => ['description' => 'Liste les projets du portfolio (publiés ou non), dans l\'ordre d\'affichage.', 'input' => [], 'write' => false,
                'run' => fn () => $c->list('projects')['items']],
            'upsert_project' => ['description' => 'Crée un projet (sans id) ou modifie un projet existant (avec id). kind choisit le repère et l\'aperçu de la fenêtre du projet (le site demoUrl dans un cadre si embed est vrai, un émulateur s\'il existe pour ce slug, sinon les captures image et screens) ; problem, role, choices, difficulty et result forment l\'étude de cas ; color teinte la vignette, la fenêtre et la page du projet ; previewNote est une phrase d\'aide sous l\'aperçu. Les trois premiers projets épinglés (pinned) ouvrent l\'accueil, les autres suivent en liste.', 'input' => $id + ['fields' => $this->fieldsSchema('projects')], 'required' => ['fields'], 'write' => true,
                'run' => $upsert('projects')],
            'delete_project' => ['description' => 'Supprime un projet.', 'input' => $id, 'required' => ['id'], 'write' => true, 'run' => $delete('projects')],
            'reorder_projects' => ['description' => 'Réordonne les projets.', 'input' => $ids, 'required' => ['ids'], 'write' => true, 'run' => $reorder('projects')],
            'upload_file' => ['description' => 'Envoie une image (jpg, png, webp, gif) ou un PDF de 2 Mo max, encodé en base64, et renvoie son chemin public (/uploads/…). Avec attach_to, le fichier est aussi posé directement : project_image (avec id du projet), profile_photo ou profile_cv.', 'input' => [
                'data' => ['type' => 'string', 'description' => 'Contenu du fichier en base64 (préfixe data:…;base64, accepté)'],
                'filename' => ['type' => 'string', 'description' => 'Nom d\'origine, ex. cover-troco.webp (sert à nommer le fichier)'],
                'attach_to' => ['type' => 'string', 'enum' => ['project_image', 'profile_photo', 'profile_cv']],
                'id' => ['type' => 'integer', 'description' => 'Id du projet, pour attach_to = project_image']], 'required' => ['data', 'filename'], 'write' => true,
                'run' => fn (array $a) => $this->upload($a)],
            'list_skills' => ['description' => 'Liste les compétences.', 'input' => [], 'write' => false, 'run' => $list('skills')],
            'upsert_skill' => ['description' => 'Crée ou modifie une compétence (catégorie + nom). Le site regroupe les compétences par catégorie, dans l\'ordre des positions ; catégories actuelles : « Interface web et mobile », « Serveur, API et données », « Outils du quotidien », « Jeu, 3D et design ». name est un identifiant en minuscules (vuejs, api-platform…), affiché sous son nom usuel.', 'input' => $id + ['fields' => $this->fieldsSchema('skills')], 'required' => ['fields'], 'write' => true,
                'run' => $upsert('skills')],
            'delete_skill' => ['description' => 'Supprime une compétence.', 'input' => $id, 'required' => ['id'], 'write' => true, 'run' => $delete('skills')],
            'reorder_skills' => ['description' => 'Réordonne les compétences.', 'input' => $ids, 'required' => ['ids'], 'write' => true, 'run' => $reorder('skills')],
            'list_timeline' => ['description' => 'Liste les étapes du parcours.', 'input' => [], 'write' => false, 'run' => $list('timeline')],
            'upsert_timeline_item' => ['description' => 'Crée ou modifie une étape du parcours. current = true met l\'étape en avant (point orange, mention « En cours »).', 'input' => $id + ['fields' => $this->fieldsSchema('timeline')], 'required' => ['fields'], 'write' => true,
                'run' => $upsert('timeline')],
            'delete_timeline_item' => ['description' => 'Supprime une étape du parcours.', 'input' => $id, 'required' => ['id'], 'write' => true, 'run' => $delete('timeline')],
            'reorder_timeline' => ['description' => 'Réordonne les étapes du parcours.', 'input' => $ids, 'required' => ['ids'], 'write' => true, 'run' => $reorder('timeline')],

            'list_applications' => ['description' => 'Liste les candidatures (filtre optionnel par statut, type ou texte).', 'input' => [
                'status' => ['type' => 'string', 'enum' => array_keys(Application::STATUSES)], 'type' => ['type' => 'string', 'enum' => array_keys(Application::TYPES)], 'q' => ['type' => 'string', 'description' => 'Recherche texte']], 'write' => false,
                'run' => fn (array $a) => $c->list('applications', array_intersect_key($a, array_flip(['status', 'type', 'q'])))],
            'get_application' => ['description' => 'Détail d\'une candidature avec son historique et sa lettre.', 'input' => $id, 'required' => ['id'], 'write' => false,
                'run' => function (array $a) use ($c) {
                    $app = $c->find('applications', (int) $a['id']);
                    \assert($app instanceof Application);
                    $letter = $this->letters->forApplication($app);

                    return $c->normalize('applications', $app) + [
                        'events' => array_map(fn ($e) => ['type' => $e->type, 'at' => $e->occurredAt->format(\DATE_ATOM), 'note' => $e->note], $this->applications->events($app)),
                        'letter' => $letter ? $this->letterOut($letter) : null,
                    ];
                }],
            'create_application' => ['description' => 'Crée une candidature. Pour lier une entreprise, créez-la d\'abord avec upsert_company et passez son id dans fields.company.', 'input' => ['fields' => $this->fieldsSchema('applications')], 'required' => ['fields'], 'write' => true,
                'run' => fn (array $a) => $c->normalize('applications', $c->create('applications', (array) $a['fields']))],
            'update_application' => ['description' => 'Modifie une candidature.', 'input' => $id + ['fields' => $this->fieldsSchema('applications')], 'required' => ['id', 'fields'], 'write' => true,
                'run' => fn (array $a) => $c->normalize('applications', $c->update('applications', $c->find('applications', (int) $a['id']), (array) $a['fields']))],
            'log_event' => ['description' => 'Ajoute un événement daté (sent = envoyée, followup = relance, response = réponse reçue, interview, note). Met à jour statut et prochaine relance automatiquement.', 'input' => $id + [
                'type' => ['type' => 'string', 'enum' => ['sent', 'followup', 'response', 'interview', 'note']],
                'note' => ['type' => 'string'], 'at' => ['type' => 'string', 'description' => 'Date ISO 8601, aujourd\'hui par défaut'],
                'status' => ['type' => 'string', 'enum' => array_keys(Application::STATUSES), 'description' => 'Nouveau statut (optionnel)']], 'required' => ['id', 'type'], 'write' => true,
                'run' => function (array $a) use ($c) {
                    $app = $c->find('applications', (int) $a['id']);
                    \assert($app instanceof Application);
                    $this->applications->logEvent($app, (string) $a['type'], $a['note'] ?? null, empty($a['at']) ? null : new \DateTimeImmutable((string) $a['at']), $a['status'] ?? null);

                    return $c->normalize('applications', $app);
                }],
            'due_followups' => ['description' => 'Candidatures à relancer aujourd\'hui ou en retard.', 'input' => [], 'write' => false,
                'run' => fn () => array_map(fn ($x) => $c->normalize('applications', $x), $this->applications->dueFollowUps())],
            'application_stats' => ['description' => 'Statistiques : envoyées, taux de réponse, en attente, relances dues, entretiens à venir.', 'input' => [], 'write' => false,
                'run' => fn () => $this->applications->stats()],

            'delete_application' => ['description' => 'Supprime une candidature.', 'input' => $id, 'required' => ['id'], 'write' => true, 'run' => $delete('applications')],

            'list_companies' => ['description' => 'Liste les entreprises.', 'input' => [], 'write' => false, 'run' => $list('companies')],
            'upsert_company' => ['description' => 'Crée ou modifie une entreprise (nom, adresse, ville, site).', 'input' => $id + ['fields' => $this->fieldsSchema('companies')], 'required' => ['fields'], 'write' => true,
                'run' => $upsert('companies')],
            'upsert_contact' => ['description' => 'Crée ou modifie un contact (fields.company = id de l\'entreprise).', 'input' => $id + ['fields' => $this->fieldsSchema('contacts')], 'required' => ['fields'], 'write' => true,
                'run' => $upsert('contacts')],
            'list_contacts' => ['description' => 'Liste les contacts.', 'input' => [], 'write' => false, 'run' => $list('contacts')],
            'delete_company' => ['description' => 'Supprime une entreprise.', 'input' => $id, 'required' => ['id'], 'write' => true, 'run' => $delete('companies')],
            'delete_contact' => ['description' => 'Supprime un contact.', 'input' => $id, 'required' => ['id'], 'write' => true, 'run' => $delete('contacts')],

            'list_letter_templates' => ['description' => 'Liste les modèles de lettre de motivation.', 'input' => [], 'write' => false,
                'run' => fn () => $c->list('letter_templates')['items']],
            'get_letter_template' => ['description' => 'Lit un modèle de lettre et la liste des variables disponibles.', 'input' => $id, 'required' => ['id'], 'write' => false,
                'run' => fn (array $a) => $c->normalize('letter_templates', $c->find('letter_templates', (int) $a['id'])) + ['availableVariables' => LetterService::VARIABLES]],
            'update_letter_template' => ['description' => 'Crée (sans id) ou modifie un modèle. Corps en HTML simple (<p>, <strong>, <ul>…) avec variables {{entreprise}}, {{poste}}, {{date}}…', 'input' => $id + ['fields' => $this->fieldsSchema('letter_templates')], 'required' => ['fields'], 'write' => true,
                'run' => $upsert('letter_templates')],
            'generate_letter' => ['description' => 'Génère la lettre d\'une candidature depuis un modèle (le principal par défaut). Renvoie le texte final et un lien PDF valable 7 jours.', 'input' => [
                'application_id' => ['type' => 'integer'], 'template_id' => ['type' => 'integer'], 'regenerate' => ['type' => 'boolean', 'description' => 'Écrase la lettre existante']], 'required' => ['application_id'], 'write' => true,
                'run' => function (array $a) use ($c) {
                    $app = $c->find('applications', (int) $a['application_id']);
                    \assert($app instanceof Application);
                    $tpl = empty($a['template_id']) ? null : $c->find('letter_templates', (int) $a['template_id']);
                    \assert(null === $tpl || $tpl instanceof LetterTemplate);

                    return $this->letterOut($this->letters->generate($app, $tpl, (bool) ($a['regenerate'] ?? false)));
                }],
            'update_letter' => ['description' => 'Retouche le texte final (HTML simple) ou l\'objet d\'une lettre.', 'input' => $id + ['fields' => $this->fieldsSchema('letters')], 'required' => ['id', 'fields'], 'write' => true,
                'run' => function (array $a) use ($c) {
                    $l = $c->find('letters', (int) $a['id']);
                    \assert($l instanceof Letter);
                    $fields = (array) $a['fields'];
                    if (isset($fields['body'])) {
                        $fields['body'] = $this->letters->sanitize((string) $fields['body']);
                    }
                    $c->update('letters', $l, $fields);

                    return $this->letterOut($l);
                }],

            'list_messages' => ['description' => 'Messages reçus via le formulaire de contact.', 'input' => ['unread_only' => ['type' => 'boolean']], 'write' => false,
                'run' => function (array $a) use ($c) {
                    $items = $c->list('messages', ['archived' => false], 100)['items'];

                    return empty($a['unread_only']) ? $items : array_values(array_filter($items, fn ($m) => null === $m['readAt']));
                }],
            'mark_message_read' => ['description' => 'Marque un message comme lu (ou non lu avec read=false).', 'input' => $id + ['read' => ['type' => 'boolean']], 'required' => ['id'], 'write' => true,
                'run' => function (array $a) use ($c) {
                    $m = $c->find('messages', (int) $a['id']);
                    \assert($m instanceof Message);
                    $this->messages->markRead($m, (bool) ($a['read'] ?? true));

                    return $c->normalize('messages', $m);
                }],
            'archive_message' => ['description' => 'Archive un message (ou le désarchive avec archived=false).', 'input' => $id + ['archived' => ['type' => 'boolean']], 'required' => ['id'], 'write' => true,
                'run' => fn (array $a) => $c->normalize('messages', $c->update('messages', $c->find('messages', (int) $a['id']), ['archived' => (bool) ($a['archived'] ?? true)]))],
        ];
    }

    /**
     * @param array<string, mixed> $a
     *
     * @return array<string, mixed>
     */
    private function upload(array $a): array
    {
        $attach = (string) ($a['attach_to'] ?? '');
        $data = (string) $a['data'];
        if (str_starts_with($data, 'data:') && false !== $comma = strpos($data, ',')) {
            $data = substr($data, $comma + 1);
        }
        $bytes = base64_decode(preg_replace('/\s+/', '', $data) ?? '', true);
        if (false === $bytes || '' === $bytes) {
            throw new ValidationFailed(['data' => 'Base64 invalide.']);
        }
        if ('project_image' === $attach && empty($a['id'])) {
            throw new ValidationFailed(['id' => 'Id du projet obligatoire avec project_image.']);
        }
        [$resource, $field, $kind] = match ($attach) {
            'project_image' => ['projects', 'image', 'image'],
            'profile_photo' => ['profile', 'photoPath', 'image'],
            'profile_cv' => ['profile', 'cvPath', 'pdf'],
            '' => [null, null, str_starts_with($bytes, '%PDF') ? 'pdf' : 'image'],
            default => throw new ValidationFailed(['attach_to' => 'Cible inconnue.']),
        };
        // Vérifie le projet avant d'écrire le fichier, pour ne pas laisser d'orphelin.
        $target = match ($resource) {
            'projects' => $this->crud->find('projects', (int) $a['id']),
            'profile' => $this->crud->singleton('profile'),
            default => null,
        };
        $path = $this->uploads->storeBytes($bytes, (string) $a['filename'], $kind);
        $out = ['path' => $path];
        if (null !== $target) {
            $out[$resource] = $this->crud->normalize($resource, $this->crud->update($resource, $target, [$field => $path]));
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function letterOut(Letter $l): array
    {
        $url = $this->urls->generate('letter_shared_pdf', ['id' => $l->id], UrlGeneratorInterface::ABSOLUTE_URL);

        return $this->crud->normalize('letters', $l) + [
            'text' => trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], "\n", $l->body)))),
            'pdfUrl' => $this->signer->sign($url, new \DateTimeImmutable('+7 days')),
            'filename' => $this->letters->filename($l),
        ];
    }

    /**
     * Schéma JSON des champs modifiables d'une ressource.
     *
     * @return array<string, mixed>
     */
    public function fieldsSchema(string $resource): array
    {
        $props = [];
        foreach (ResourceRegistry::get($resource)['fields'] as $name => $f) {
            if ($f['readonly'] ?? false) {
                continue;
            }
            $s = match ($f['type']) {
                'int' => ['type' => 'integer'],
                'bool' => ['type' => 'boolean'],
                'date' => ['type' => ['string', 'null'], 'format' => 'date'],
                'datetime' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                'tags' => ['type' => 'array', 'items' => ['type' => 'string']],
                'choice' => ['type' => 'string', 'enum' => array_map('strval', array_keys($f['choices']))],
                'relation' => ['type' => ['integer', 'null'], 'description' => 'id ('.$f['resource'].')'],
                'json' => ['type' => 'object'],
                'images' => ['type' => 'array', 'maxItems' => 12, 'items' => ['type' => 'object', 'required' => ['src', 'label'], 'properties' => ['src' => ['type' => 'string', 'description' => 'Chemin renvoyé par upload_file (/uploads/…)'], 'label' => ['type' => 'string', 'maxLength' => 80]]]],
                'color' => ['type' => 'string', 'pattern' => '^(#[0-9a-fA-F]{6})?$', 'description' => '#rrggbb, vide = gris neutre.'],
                default => ['type' => ['string', 'null']],
            };
            $s['description'] = trim(($s['description'] ?? '').' '.$f['label'].(isset($f['help']) ? ' — '.$f['help'] : ''));
            $props[$name] = $s;
        }

        return ['type' => 'object', 'properties' => $props, 'additionalProperties' => false];
    }

    /** @param array<string, mixed> $args */
    public function call(string $name, array $args, bool $canWrite): mixed
    {
        $tool = $this->all()[$name] ?? throw new \InvalidArgumentException("Outil inconnu : $name");
        if ($tool['write'] && !$canWrite) {
            throw new \App\Exception\Forbidden('Ce jeton est en lecture seule.');
        }
        foreach ($tool['required'] ?? [] as $r) {
            if (!\array_key_exists($r, $args)) {
                throw new ValidationFailed([$r => 'Paramètre obligatoire.']);
            }
        }

        return ($tool['run'])($args);
    }
}
