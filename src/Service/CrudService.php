<?php

namespace App\Service;

use App\Entity\Application;
use App\Exception\Forbidden;
use App\Exception\NotFound;
use App\Exception\ValidationFailed;
use App\Resource\ResourceRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Lecture et écriture génériques des ressources décrites dans ResourceRegistry.
 * Utilisé par l'API de l'admin et par les outils MCP : mêmes règles, même journal.
 */
final class CrudService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly AuditLogger $audit,
        private readonly ApplicationService $applications,
    ) {
    }

    /**
     * @param array<string, scalar|null> $filters champ => valeur exacte ; « q » = recherche texte
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function list(string $resource, array $filters = [], int $limit = 200, int $offset = 0): array
    {
        $def = ResourceRegistry::get($resource);
        $qb = $this->em->createQueryBuilder()->select('e')->from($def['class'], 'e');
        foreach ($filters as $field => $value) {
            if ('q' === $field && null !== $value && '' !== $value) {
                $or = [];
                foreach ($def['fields'] as $name => $f) {
                    if (\in_array($f['type'], ['string', 'text', 'email', 'url'], true)) {
                        $or[] = "e.$name LIKE :q";
                    }
                }
                if ($or) {
                    $qb->andWhere(implode(' OR ', $or))->setParameter('q', '%'.$value.'%');
                }
            } elseif (isset($def['fields'][$field]) && null !== $value && '' !== $value) {
                $type = $def['fields'][$field]['type'];
                if ('relation' === $type) {
                    $qb->andWhere("IDENTITY(e.$field) = :f_$field")->setParameter("f_$field", (int) $value);
                } else {
                    $qb->andWhere("e.$field = :f_$field")->setParameter("f_$field", 'bool' === $type ? filter_var($value, \FILTER_VALIDATE_BOOL) : $value);
                }
            }
        }
        $total = (int) (clone $qb)->select('COUNT(e.id)')->getQuery()->getSingleScalarResult();
        foreach ($def['order'] as $field => $dir) {
            $qb->addOrderBy("e.$field", $dir);
        }
        $rows = $qb->setMaxResults(max(1, min($limit, 500)))->setFirstResult(max(0, $offset))->getQuery()->getResult();

        return ['items' => array_values(array_map(fn (object $o) => $this->normalize($resource, $o), $rows)), 'total' => $total];
    }

    public function find(string $resource, int $id): object
    {
        $def = ResourceRegistry::get($resource);

        return $this->em->find($def['class'], $id) ?? throw new NotFound(ucfirst($def['singular']).' introuvable.');
    }

    /** Pour les ressources à ligne unique (profil) : la crée au besoin. */
    public function singleton(string $resource): object
    {
        $def = ResourceRegistry::get($resource);
        $o = $this->em->getRepository($def['class'])->findOneBy([], ['id' => 'ASC']);
        if (!$o) {
            $o = new $def['class']();
            $this->em->persist($o);
        }

        return $o;
    }

    /** @param array<string, mixed> $data */
    public function create(string $resource, array $data): object
    {
        $def = ResourceRegistry::get($resource);
        if (($def['readonly'] ?? false) || false === ($def['creatable'] ?? true) || ($def['singleton'] ?? false)) {
            throw new Forbidden('Création impossible pour cette ressource.');
        }
        $o = new $def['class']();
        $this->apply($resource, $o, $data);
        $this->em->persist($o);
        $this->em->flush();
        $this->audit->log('create', $resource, $o->id, $this->normalize($resource, $o));
        $this->em->flush();

        return $o;
    }

    /** @param array<string, mixed> $data */
    public function update(string $resource, object $o, array $data): object
    {
        $def = ResourceRegistry::get($resource);
        if ($def['readonly'] ?? false) {
            throw new Forbidden('Ressource en lecture seule.');
        }
        $before = $this->normalize($resource, $o);
        try {
            $this->apply($resource, $o, $data);
        } catch (ValidationFailed $e) {
            // Une modification refusée ne doit pas partir avec le prochain enregistrement de la même requête (lot MCP).
            if ($this->em->contains($o) && null !== $o->id) {
                $this->em->refresh($o);
            }
            throw $e;
        }
        $this->em->persist($o);
        $after = $this->normalize($resource, $o);
        $diff = [];
        foreach ($after as $k => $v) {
            if (($before[$k] ?? null) !== $v) {
                $diff[$k] = ['avant' => $before[$k] ?? null, 'après' => $v];
            }
        }
        $this->em->flush();
        if ($diff) {
            $this->audit->log('update', $resource, $o->id, $diff);
            $this->em->flush();
        }

        return $o;
    }

    public function delete(string $resource, object $o): void
    {
        $def = ResourceRegistry::get($resource);
        if (($def['readonly'] ?? false) || false === ($def['deletable'] ?? true)) {
            throw new Forbidden('Suppression impossible pour cette ressource.');
        }
        $id = $o->id;
        // Un message supprimé l'est vraiment : le journal n'en garde ni le nom, ni l'adresse, ni le texte.
        $snapshot = 'messages' === $resource ? [] : $this->normalize($resource, $o);
        $this->em->remove($o);
        $this->audit->log('delete', $resource, $id, $snapshot);
        $this->em->flush();
    }

    /**
     * Réordonne selon la liste d'identifiants fournie.
     *
     * @param array<int> $ids
     */
    public function reorder(string $resource, array $ids): void
    {
        $def = ResourceRegistry::get($resource);
        if (!($def['sortable'] ?? false)) {
            throw new Forbidden('Cette ressource ne se réordonne pas.');
        }
        foreach (array_values($ids) as $i => $id) {
            $o = $this->find($resource, (int) $id);
            $o->position = $i + 1;
        }
        $this->audit->log('reorder', $resource, null, ['ordre' => array_map('intval', $ids)]);
        $this->em->flush();
    }

    /** @return array<string, mixed> */
    public function normalize(string $resource, object $o): array
    {
        $def = ResourceRegistry::get($resource);
        $out = ['id' => $o->id];
        foreach ($def['fields'] as $name => $f) {
            $v = $o->$name;
            $out[$name] = match (true) {
                $v instanceof \DateTimeInterface => 'date' === $f['type'] ? $v->format('Y-m-d') : $v->format(\DATE_ATOM),
                'relation' === $f['type'] => null === $v ? null : ['id' => $v->id, 'label' => $this->label($f['resource'], $v)],
                default => $v,
            };
        }
        if ($o instanceof Application) {
            $out['statusLabel'] = Application::STATUSES[$o->status] ?? $o->status;
            $out['label'] = $o->label();
        }

        return $out;
    }

    public function label(string $resource, object $o): string
    {
        if ($o instanceof Application) {
            return $o->label();
        }

        return (string) $o->{ResourceRegistry::get($resource)['title']};
    }

    /**
     * Applique les données reçues sur l'objet, puis le valide.
     *
     * @param array<string, mixed> $data
     */
    public function apply(string $resource, object $o, array $data): void
    {
        $def = ResourceRegistry::get($resource);
        $errors = [];
        $previousStatus = $o instanceof Application ? $o->status : null;
        foreach ($data as $name => $value) {
            // « statusLabel » et « label » sont calculés pour les candidatures : on les ignore
            // seulement s'ils ne sont pas de vrais champs (le projet a une vraie étiquette « label »).
            if ('id' === $name || (!isset($def['fields'][$name]) && \in_array($name, ['statusLabel', 'label'], true))) {
                continue;
            }
            $f = $def['fields'][$name] ?? null;
            if (null === $f) {
                $errors[$name] = 'Champ inconnu.';
                continue;
            }
            if ($f['readonly'] ?? false) {
                continue;
            }
            try {
                $o->$name = $this->cast($f, $value, $o->$name ?? null);
            } catch (\InvalidArgumentException $e) {
                $errors[$name] = $e->getMessage();
            } catch (\TypeError) {
                $errors[$name] = 'Valeur obligatoire.';
            }
        }
        if ($o instanceof Application) {
            $this->applications->onStatusChange($o, $previousStatus);
        }
        foreach ($this->validator->validate($o) as $v) {
            $errors[$v->getPropertyPath() ?: '_'] ??= $v->getMessage();
        }
        if ($errors) {
            throw new ValidationFailed($errors);
        }
    }

    /** @param array<string, mixed> $f */
    private function cast(array $f, mixed $value, mixed $current): mixed
    {
        if (\is_string($value)) {
            $value = trim($value);
        }
        $empty = null === $value || '' === $value;

        return match ($f['type']) {
            'int' => $empty ? 0 : (is_numeric($value) ? (int) $value : throw new \InvalidArgumentException('Nombre attendu.')),
            'bool' => (bool) filter_var($value, \FILTER_VALIDATE_BOOL),
            'date', 'datetime' => $empty ? null : $this->date((string) $value),
            'tags' => $this->tags($value),
            'choice' => $empty ? throw new \InvalidArgumentException('Choix obligatoire.') : (\array_key_exists((string) $value, $f['choices']) ? (($f['cast'] ?? null) === 'int' ? (int) $value : (string) $value) : throw new \InvalidArgumentException('Choix invalide.')),
            'relation' => $empty ? null : $this->find($f['resource'], (int) (\is_array($value) ? ($value['id'] ?? 0) : $value)),
            'json' => \is_array($value) ? $value : $current,
            'html' => $empty ? '' : Html::clean((string) $value),
            'file' => $empty ? null : $this->upload($value),
            'images' => $empty ? [] : $this->images($value),
            default => $empty ? (\is_string($current) ? '' : null) : (\is_scalar($value) ? (string) $value : throw new \InvalidArgumentException('Texte attendu.')),
        };
    }

    private function date(string $value): \DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw new \InvalidArgumentException('Date invalide (format AAAA-MM-JJ).');
        }
    }

    /** Un fichier est toujours un envoi du site : ni adresse externe, ni « javascript: ». */
    private function upload(mixed $value): string
    {
        if (!\is_string($value) || !preg_match('#^/uploads/[A-Za-z0-9][A-Za-z0-9._-]*$#', $value)) {
            throw new \InvalidArgumentException('Fichier attendu : envoyez-le depuis ce formulaire.');
        }

        return $value;
    }

    /** @return list<array{src: string, label: string}> */
    private function images(mixed $value): array
    {
        if (!\is_array($value) || !array_is_list($value) || \count($value) > 12) {
            throw new \InvalidArgumentException('Liste de 12 captures au plus attendue.');
        }

        return array_map(function (mixed $v): array {
            $v = \is_array($v) ? $v : [];
            $label = \is_string($v['label'] ?? null) ? trim($v['label']) : '';
            if ('' === $label || mb_strlen($label) > 80) {
                throw new \InvalidArgumentException('Chaque capture a besoin d\'un libellé de 80 caractères au plus.');
            }

            return ['src' => $this->upload($v['src'] ?? null), 'label' => $label];
        }, $value);
    }

    /** @return list<string> */
    private function tags(mixed $value): array
    {
        if (\is_string($value)) {
            $value = explode(',', $value);
        }
        if (!\is_array($value)) {
            throw new \InvalidArgumentException('Liste attendue.');
        }

        return array_values(array_filter(array_map(fn ($t) => trim((string) $t), $value), fn ($t) => '' !== $t));
    }
}
