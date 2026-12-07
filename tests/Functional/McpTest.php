<?php

namespace App\Tests\Functional;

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
}
