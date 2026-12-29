<?php

namespace App\Tests\Functional;

use App\Entity\Project;
use App\Service\CrudService;
use App\Service\TokenService;

final class McpTest extends AppTestCase
{
    /** @return array<string, mixed> */
    private function rpc(string $token, string $method, array $params = []): array
    {
        $this->client->request('POST', '/_mcp', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token],
            content: json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params ?: new \stdClass()], \JSON_THROW_ON_ERROR));

        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }

    public function testRequiresValidToken(): void
    {
        $this->client->request('POST', '/_mcp', content: '{}');
        self::assertResponseStatusCodeSame(401);
        $this->rpc('pf_faux', 'tools/list');
        self::assertResponseStatusCodeSame(401);
    }

    public function testToolsWithWriteAndReadOnlyTokens(): void
    {
        $tokens = static::getContainer()->get(TokenService::class);
        [, $write] = $tokens->create('écriture', 'write');
        [, $read] = $tokens->create('lecture', 'read');

        $init = $this->rpc($write, 'initialize', ['protocolVersion' => '2025-06-18']);
        self::assertSame('2025-06-18', $init['result']['protocolVersion']);
        $names = array_column($this->rpc($write, 'tools/list')['result']['tools'], 'name');
        self::assertContains('create_application', $names);
        self::assertContains('generate_letter', $names);

        $res = $this->rpc($write, 'tools/call', ['name' => 'create_application', 'arguments' => ['fields' => ['jobTitle' => 'Dev', 'type' => 'stage', 'source' => 'other']]]);
        self::assertFalse($res['result']['isError']);

        $res = $this->rpc($read, 'tools/call', ['name' => 'create_application', 'arguments' => ['fields' => ['jobTitle' => 'Dev']]]);
        self::assertTrue($res['result']['isError'], 'Un jeton en lecture seule ne doit pas écrire');

        $res = $this->rpc($read, 'tools/call', ['name' => 'list_applications', 'arguments' => []]);
        self::assertSame(1, json_decode($res['result']['content'][0]['text'], true)['total']);
    }

    public function testProjectLabelAndImageUpload(): void
    {
        [, $write] = static::getContainer()->get(TokenService::class)->create('écriture', 'write');
        $call = fn (string $name, array $args) => $this->rpc($write, 'tools/call', ['name' => $name, 'arguments' => $args])['result'];

        $res = $call('upsert_project', ['fields' => ['title' => 'Test', 'slug' => 'test', 'summary' => 'Résumé', 'label' => 'SAÉ 401']]);
        self::assertFalse($res['isError'], $res['content'][0]['text']);
        $project = json_decode($res['content'][0]['text'], true);
        self::assertSame('SAÉ 401', $project['label']);

        // PNG 1×1 transparent
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        $res = $call('upload_file', ['data' => 'data:image/png;base64,'.$png, 'filename' => 'Cover Test.png', 'attach_to' => 'project_image', 'id' => $project['id']]);
        self::assertFalse($res['isError'], $res['content'][0]['text']);
        $out = json_decode($res['content'][0]['text'], true);
        self::assertMatchesRegularExpression('#^/uploads/cover-test-[0-9a-f]{8}\.png$#', $out['path']);
        self::assertSame($out['path'], $out['projects']['image']);
        $file = static::getContainer()->getParameter('app.upload_dir').'/'.basename($out['path']);
        self::assertFileExists($file);
        unlink($file);

        $res = $call('upload_file', ['data' => base64_encode('<?php echo 1;'), 'filename' => 'x.png']);
        self::assertTrue($res['isError'], 'Un faux fichier image doit être refusé');
    }

    public function testProjectKindAndColor(): void
    {
        [, $write] = static::getContainer()->get(TokenService::class)->create('écriture', 'write');
        $tools = array_column($this->rpc($write, 'tools/list')['result']['tools'], null, 'name');
        $fields = $tools['upsert_project']['inputSchema']['properties']['fields']['properties'];
        self::assertSame(['web', 'mobile', 'interactive', 'terminal'], $fields['kind']['enum']);
        self::assertSame('^(#[0-9a-fA-F]{6})?$', $fields['color']['pattern']);
        self::assertArrayHasKey('previewNote', $fields);
        self::assertArrayHasKey('intro', $tools['update_profile']['inputSchema']['properties']['fields']['properties']);

        $call = fn (array $fields) => $this->rpc($write, 'tools/call', ['name' => 'upsert_project', 'arguments' => ['fields' => $fields]])['result'];
        $res = $call(['title' => 'Calc', 'slug' => 'calc', 'summary' => 'Terminal', 'kind' => 'terminal', 'color' => '#306593', 'previewNote' => 'Tapez un nombre.']);
        self::assertFalse($res['isError'], $res['content'][0]['text']);
        $project = json_decode($res['content'][0]['text'], true);
        self::assertSame(['terminal', '#306593', 'Tapez un nombre.'], [$project['kind'], $project['color'], $project['previewNote']]);

        self::assertTrue($call(['title' => 'X', 'slug' => 'x', 'summary' => 'X', 'color' => 'vert'])['isError'], 'Couleur hors format refusée');
        self::assertTrue($call(['title' => 'Y', 'slug' => 'y', 'summary' => 'Y', 'kind' => 'jeu'])['isError'], 'Type inconnu refusé');
    }

    public function testRejectedChangeIsNotSavedByTheNextCallOfABatch(): void
    {
        [, $write] = static::getContainer()->get(TokenService::class)->create('écriture', 'write');
        $crud = static::getContainer()->get(CrudService::class);
        $project = $crud->create('projects', ['title' => 'Avant', 'slug' => 'avant', 'summary' => 'Résumé']);
        \assert($project instanceof Project);
        $call = static fn (int $id, string $name, array $args) => ['jsonrpc' => '2.0', 'id' => $id, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => $args]];

        $this->client->request('POST', '/_mcp', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$write], content: json_encode([
            $call(1, 'upsert_project', ['id' => $project->id, 'fields' => ['title' => 'Refusé', 'slug' => 'Pas Bon']]),
            $call(2, 'upsert_skill', ['fields' => ['category' => 'Back', 'name' => 'php']]),
        ], \JSON_THROW_ON_ERROR));
        $res = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertSame([true, false], array_map(static fn ($r) => $r['result']['isError'], $res));

        $this->em->clear();
        self::assertSame('Avant', $this->em->getRepository(Project::class)->find($project->id)?->title);
    }
}
