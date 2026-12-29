<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\Company;
use App\Exception\ValidationFailed;
use Doctrine\ORM\EntityManagerInterface;

/** Import / export CSV des candidatures (séparateur « ; », UTF-8 avec BOM pour Excel). */
final class CsvService
{
    private const COLUMNS = ['entreprise', 'poste', 'type', 'statut', 'source', 'lien', 'lieu', 'date_envoi', 'date_reponse', 'prochaine_relance', 'priorite', 'notes'];

    public function __construct(private readonly EntityManagerInterface $em, private readonly CrudService $crud)
    {
    }

    public function export(): string
    {
        $out = fopen('php://temp', 'r+');
        \assert(false !== $out);
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::COLUMNS, ';', '"', '');
        foreach ($this->em->getRepository(Application::class)->findBy([], ['id' => 'ASC']) as $a) {
            fputcsv($out, array_map(self::neutral(...), [
                $a->company?->name, $a->jobTitle, $a->type, $a->status, $a->source, $a->offerUrl, $a->location,
                $a->sentAt?->format('Y-m-d'), $a->responseAt?->format('Y-m-d'), $a->nextFollowUpAt?->format('Y-m-d'), $a->priority, $a->notes,
            ]), ';', '"', '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** @return array{created: int, errors: array<int, string>} */
    public function import(string $csv): array
    {
        $csv = trim(preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? '');
        if ('' === $csv) {
            throw new ValidationFailed(['file' => 'Fichier vide.']);
        }
        $first = (string) strtok($csv, "\r\n");
        $sep = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $rows = $this->rows($csv, $sep);
        $head = array_map(fn ($h) => mb_strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $created = 0;
        $errors = [];
        foreach ($rows as $i => $cells) {
            $row = array_combine($head, \array_slice(array_pad($cells, \count($head), null), 0, \count($head)));
            try {
                $data = array_filter([
                    'jobTitle' => $row['poste'] ?? null,
                    'type' => $row['type'] ?? null,
                    'status' => $row['statut'] ?? null,
                    'source' => $row['source'] ?? null,
                    'offerUrl' => $row['lien'] ?? null,
                    'location' => $row['lieu'] ?? null,
                    'sentAt' => $row['date_envoi'] ?? null,
                    'responseAt' => $row['date_reponse'] ?? null,
                    'nextFollowUpAt' => $row['prochaine_relance'] ?? null,
                    'priority' => $row['priorite'] ?? null,
                    'notes' => $row['notes'] ?? null,
                ], fn ($v) => null !== $v && '' !== $v);
                if (!empty($row['entreprise'])) {
                    $company = $this->em->getRepository(Company::class)->findOneBy(['name' => trim((string) $row['entreprise'])]);
                    if (!$company) {
                        $company = $this->crud->create('companies', ['name' => $row['entreprise']]);
                    }
                    $data['company'] = $company->id;
                }
                $this->crud->create('applications', $data);
                ++$created;
            } catch (ValidationFailed $e) {
                $errors[$i + 2] = implode(' ; ', array_map(fn ($k, $v) => "$k : $v", array_keys($e->errors), $e->errors));
            }
        }

        return ['created' => $created, 'errors' => $errors];
    }

    /**
     * Lignes du fichier ; une note entre guillemets peut contenir des retours à la ligne.
     *
     * @return list<list<string|null>>
     */
    private function rows(string $csv, string $sep): array
    {
        $in = fopen('php://temp', 'r+');
        \assert(false !== $in);
        fwrite($in, $csv);
        rewind($in);
        $rows = [];
        while (false !== ($cells = fgetcsv($in, null, $sep, '"', ''))) {
            if ([null] !== $cells) {
                $rows[] = array_map(static fn (?string $c) => null === $c ? null : preg_replace("/^'(?=[=+@\\-])/", '', $c), $cells);
            }
        }

        return $rows;
    }

    /** Une cellule qui commence comme une formule est précédée d'une apostrophe : Excel l'affiche au lieu de l'exécuter. */
    private static function neutral(string|int|null $cell): string|int|null
    {
        return \is_string($cell) && preg_match('/^[=+@\-]/', $cell) ? "'".$cell : $cell;
    }
}
