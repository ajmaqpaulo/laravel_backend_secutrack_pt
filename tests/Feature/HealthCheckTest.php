<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Live probe nunca toca la DB — debe ser barata y siempre 200.
 * Ready probe toca SQL Server — en test usamos la DB de fixtures (sqlite
 * en testing.env) y debe responder 200 o, si la DB esta caida, 503.
 */
class HealthCheckTest extends TestCase
{
    #[Test]
    public function live_endpoint_responde_ok(): void
    {
        $response = $this->getJson('/api/health/live');

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok']);
    }

    #[Test]
    public function live_endpoint_emite_x_request_id(): void
    {
        $response = $this->getJson('/api/health/live', ['X-Request-Id' => 'trace-test-01']);

        $response->assertHeader('X-Request-Id', 'trace-test-01');
    }

    #[Test]
    public function ready_endpoint_responde_con_checks(): void
    {
        $response = $this->getJson('/api/health/ready');

        // Status puede ser 200 (DB OK) o 503 (DB caida). En CI con sqlite es 200.
        $response->assertJsonStructure([
            'status',
            'checks' => ['sqlserver'],
        ]);
    }
}
