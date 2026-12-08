<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Refonte du site public : type d'aperçu, couleur et note des projets, accroche et recherche de stage du profil.
 * Les mises à jour de contenu ne touchent que les valeurs encore vides ou d'origine, pour ne rien écraser.
 */
final class Version20261208165157 extends AbstractMigration
{
    /** slug => [type, couleur, aide sous l'aperçu] */
    private const PROJECTS = [
        'troco' => ['web', '#2fb55a', ''],
        'portfolio' => ['web', '#ef7a2c', 'C’est ce site : l’aperçu le charge dans sa propre fenêtre.'],
        'datarail' => ['web', '#33465a', ''],
        'task-simulator' => ['mobile', '#3278e2', ''],
        'recit-interactif' => ['interactive', '#14776f', 'Cliquez dans le terminal, puis tapez next et Entrée pour commencer.'],
        'nails-pro' => ['web', '#8b5eef', ''],
        'calculatrice' => ['terminal', '#306593', 'Mêmes messages et mêmes erreurs que calculator.py, y compris si l’on tape autre chose qu’un nombre.'],
        'guess-the-number' => ['terminal', '#e37513', 'Même logique que main.py : un nombre tiré au hasard entre 1 et 100 à chaque lancement.'],
    ];

    /** Catégorie => compétences, dans l'ordre d'affichage. */
    private const SKILLS = [
        'Interface web et mobile' => ['html', 'css', 'scss', 'javascript', 'typescript', 'vuejs', 'nuxt', 'react', 'react-native'],
        'Serveur, API et données' => ['php', 'symfony', 'api-platform', 'nodejs', 'python', 'rest-api', 'wordpress', 'sql', 'mongodb'],
        'Outils du quotidien' => ['git', 'github', 'docker', 'linux', 'bash'],
        'Jeu, 3D et design' => ['unity', 'three.js', 'photoshop', 'illustrator'],
    ];

    private const OLD_BIO = 'Étudiant en 3e année de BUT MMI à Troyes. Développeur Full Stack : web, mobile et un peu de jeu vidéo.';
    private const BIO = 'Je suis en troisième année de BUT MMI à l’IUT de Troyes, en parcours développement web. En 2026, j’ai fait un premier stage de 10 semaines chez Heyer et Martin : outils internes, sites WordPress et déploiement.';

    public function getDescription(): string
    {
        return 'Projets : type, couleur et note d’aperçu. Profil : accroche, période et domaine de stage. Compétences regroupées en quatre familles.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE profile ADD intro VARCHAR(200) DEFAULT \'\' NOT NULL, ADD search_period VARCHAR(120) DEFAULT \'\' NOT NULL, ADD search_field VARCHAR(160) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE project ADD kind VARCHAR(20) DEFAULT \'web\' NOT NULL, ADD color VARCHAR(7) DEFAULT \'\' NOT NULL, ADD preview_note VARCHAR(200) DEFAULT \'\' NOT NULL');

        foreach (self::PROJECTS as $slug => [$kind, $color, $note]) {
            $this->addSql('UPDATE project SET kind = ?, color = ?, preview_note = ? WHERE slug = ?', [$kind, $color, $note, $slug]);
        }
        // Le portfolio s'affiche lui-même dans la fenêtre d'aperçu.
        $this->addSql("UPDATE project SET demo_url = 'https://ydeloustal.fr/' WHERE slug = 'portfolio' AND (demo_url IS NULL OR demo_url = '')");

        $nb = "\u{00A0}";
        $this->addSql("UPDATE profile SET intro = ?, search_period = ?, search_field = ? WHERE intro = ''", [
            "Salut, moi c’est Yoan. Je développe des applications web et mobiles, de{$nb}l’API à{$nb}l’interface.",
            "13{$nb}avril → 2{$nb}août 2027, 16{$nb}semaines",
            'Web, mobile, back-end, full stack ou jeu vidéo',
        ]);
        $this->addSql('UPDATE profile SET bio = ? WHERE bio = ?', [self::BIO, self::OLD_BIO]);

        $position = 0;
        foreach (self::SKILLS as $category => $names) {
            foreach ($names as $name) {
                $this->addSql('UPDATE skill SET category = ?, position = ? WHERE LOWER(name) = ?', [$category, ++$position, $name]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE profile DROP intro, DROP search_period, DROP search_field');
        $this->addSql('ALTER TABLE project DROP kind, DROP color, DROP preview_note');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
