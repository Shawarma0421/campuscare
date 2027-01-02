<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    public function test_api_docs_page_loads(): void
    {
        $this->get('/docs/api')->assertOk();
    }

    public function test_openapi_document_lists_the_real_endpoints(): void
    {
        $this->getJson('/docs/api.json')
            ->assertOk()
            // Any OpenAPI 3.1.x version, so a Scramble update does not break the test
            ->assertJsonPath('openapi', fn (string $version) => str_starts_with($version, '3.1'))
            ->assertJsonStructure([
                'paths' => [
                    '/v1/login',
                    '/v1/issues',
                    '/v1/admin/analytics',
                ],
            ]);
    }
}
