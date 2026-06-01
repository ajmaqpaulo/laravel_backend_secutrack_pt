<?php

namespace Tests\Unit\Tracking;

use App\Services\Tracking\AlertaBateriaService;
use App\Services\Tracking\AlertaPersister;
use Illuminate\Support\Facades\DB;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * No tocamos la DB en este test: solo verificamos que el service
 *   (a) NO emita alerta sobre el umbral,
 *   (b) NO emita si hay un evento reciente,
 *   (c) SI emita con persister mockeado cuando corresponde.
 */
class AlertaBateriaServiceTest extends TestCase
{
    #[Test]
    public function no_emite_si_la_bateria_esta_arriba_del_umbral(): void
    {
        $persister = Mockery::mock(AlertaPersister::class);
        $persister->shouldNotReceive('persistir');

        $service = new AlertaBateriaService($persister);
        $result = $service->detectar(oficialId: 1, bateriaPct: 50, now: '2026-05-29 12:00:00');

        $this->assertNull($result);
    }

    #[Test]
    public function no_emite_si_la_bateria_es_null(): void
    {
        $persister = Mockery::mock(AlertaPersister::class);
        $persister->shouldNotReceive('persistir');

        $service = new AlertaBateriaService($persister);
        $result = $service->detectar(oficialId: 1, bateriaPct: null, now: '2026-05-29 12:00:00');

        $this->assertNull($result);
    }

    #[Test]
    public function emite_alerta_con_persister_mockeado_cuando_no_hay_evento_reciente(): void
    {
        // Stub para que el SELECT de "evento reciente" devuelva null.
        DB::shouldReceive('selectOne')->once()->andReturn(null);

        $persister = Mockery::mock(AlertaPersister::class);
        $persister->shouldReceive('persistir')->once()->with(Mockery::on(function ($payload) {
            return $payload['oficial_id'] === 1
                && $payload['tipo'] === 'bateria_baja'
                && $payload['severidad'] === 'warning'
                && str_contains($payload['mensaje'], '8%');
        }));

        $service = new AlertaBateriaService($persister);
        $result = $service->detectar(oficialId: 1, bateriaPct: 8, now: '2026-05-29 12:00:00');

        $this->assertSame(['tipo' => 'bateria_baja', 'bateria' => 8], $result);
    }

    #[Test]
    public function no_emite_si_hay_alerta_reciente_dentro_de_la_ventana(): void
    {
        // El SELECT devuelve un evento existente → dedup.
        DB::shouldReceive('selectOne')->once()->andReturn((object) ['id' => 42]);

        $persister = Mockery::mock(AlertaPersister::class);
        $persister->shouldNotReceive('persistir');

        $service = new AlertaBateriaService($persister);
        $result = $service->detectar(oficialId: 1, bateriaPct: 5, now: '2026-05-29 12:00:00');

        $this->assertNull($result);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
