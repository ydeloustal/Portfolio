<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\Letter;
use App\Entity\LetterTemplate;
use App\Entity\Profile;
use App\Exception\NotFound;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Twig\Environment;

/** Lettres de motivation : variables, génération depuis une candidature, rendu PDF. */
final class LetterService
{
    public const VARIABLES = [
        'entreprise' => "Nom de l'entreprise",
        'poste' => 'Intitulé du poste',
        'type_contrat' => 'alternance / stage',
        'rythme' => "Rythme de l'alternance",
        'date' => 'Date du jour (en toutes lettres)',
        'adresse_entreprise' => "Adresse de l'entreprise",
        'ville' => "Ville de l'entreprise",
        'contact' => 'Nom du contact',
        'formule' => 'Formule d’appel (« Madame, Monsieur, » ou « Bonjour X, »)',
        'debut_contrat' => 'Date de début du contrat',
        'source' => "Où l'offre a été vue",
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Environment $twig,
        private readonly AuditLogger $audit,
        private readonly string $projectDir,
    ) {
    }

    /** @return array<string, string> */
    public function variablesFor(Application $app): array
    {
        $fmt = new \IntlDateFormatter('fr_FR', \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, 'Europe/Paris');
        $contact = $app->contact?->name;

        return [
            'entreprise' => $app->company?->name ?? '',
            'poste' => $app->jobTitle,
            'type_contrat' => Application::TYPES[$app->type] ?? $app->type,
            'rythme' => $app->rhythm ?? '',
            'date' => (string) $fmt->format(new \DateTimeImmutable()),
            'adresse_entreprise' => $app->company?->address ?? '',
            'ville' => $app->company?->city ?? ($app->location ?? ''),
            'contact' => $contact ?? '',
            'formule' => $contact ? "Bonjour $contact," : 'Madame, Monsieur,',
            'debut_contrat' => $app->contractStart ? (string) $fmt->format($app->contractStart) : '',
            'source' => Application::SOURCES[$app->source] ?? '',
        ];
    }

    /** Remplace les {{variables}} ; les valeurs sont échappées pour le HTML. @param array<string, string> $vars */
    public function render(string $body, array $vars): string
    {
        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => \array_key_exists($m[1], $vars) ? htmlspecialchars($vars[$m[1]], \ENT_QUOTES) : $m[0], $body);
    }

    public function defaultTemplate(): ?LetterTemplate
    {
        return $this->em->getRepository(LetterTemplate::class)->findOneBy([], ['isDefault' => 'DESC', 'id' => 'ASC']);
    }

    /** Crée (ou régénère) la lettre d'une candidature à partir d'un modèle. */
    public function generate(Application $app, ?LetterTemplate $template = null, bool $regenerate = false): Letter
    {
        $template ??= $this->defaultTemplate() ?? throw new NotFound('Aucun modèle de lettre : créez-en un dans /admin.');
        $letter = $this->forApplication($app);
        $isNew = null === $letter;
        if ($isNew || $regenerate) {
            $letter ??= new Letter($app);
            $vars = $this->variablesFor($app);
            $letter->template = $template;
            $letter->variables = $vars;
            $letter->subject = strip_tags($this->render($template->subject, $vars));
            $letter->body = $this->sanitize($this->render($template->body, $vars));
            $this->em->persist($letter);
            $this->em->flush();
            $this->audit->log($isNew ? 'create' : 'regenerate', 'letters', $letter->id, ['candidature' => $app->id, 'modèle' => $template->name]);
            $this->em->flush();
        }

        return $letter;
    }

    public function forApplication(Application $app): ?Letter
    {
        return $this->em->getRepository(Letter::class)->findOneBy(['application' => $app], ['id' => 'DESC']);
    }

    public function sanitize(string $html): string
    {
        $config = (new HtmlSanitizerConfig())
            ->allowElement('p')->allowElement('br')->allowElement('strong')->allowElement('em')->allowElement('u')
            ->allowElement('ul')->allowElement('ol')->allowElement('li')->allowElement('span', ['data-variable']);

        return (new HtmlSanitizer($config))->sanitize($html);
    }

    public function pdf(Letter $letter): string
    {
        $profile = $this->em->getRepository(Profile::class)->findOneBy([]);
        $html = $this->twig->render('letter/pdf.html.twig', ['letter' => $letter, 'application' => $letter->application, 'profile' => $profile]);
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setChroot($this->projectDir.'/public');
        $options->setDefaultFont('Helvetica');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function filename(Letter $letter): string
    {
        $company = (new AsciiSlugger())->slug($letter->application->company?->name ?? 'Entreprise')->toString();

        return \sprintf('LM_Deloustal_%s_%s.pdf', $company, $letter->updatedAt->format('Y-m-d'));
    }
}
