<?php

namespace App\Services\Tracking;

use Illuminate\Support\Facades\DB;

class AlertaBateriaService
{
    private const UMBRAL_PCT = 15;
    private const VENTANA_DEDUP_HOURS = 1;

    public function __construct(
        private readonly AlertaPersister $persister,
    ) {}

    /**
     * Emite un evento `bateria_baja` si el porcentaje cae bajo UMBRAL_PCT.
     * Dedup por ventana de 1 hora para no spammear.
     *
     * @return array{tipo: 'bateria_baja', bateria: int}|null
     */
    public function detectar(int $oficialId, ?int $bateriaPct, string $now): ?array
    {
        if ($bateriaPct === null || $bateriaPct >= self::UMBRAL_PCT) {
            return null;
        }

        $reciente = DB::selectOne("
            SELECT TOP 1 id FROM eventos
            WHERE oficial_id = ? AND tipo = 'bateria_baja'
              AND created_at > DATEADD(HOUR, ?, GETDATE())
        ", [$oficialId, -self::VENTANA_DEDUP_HOURS]);

        if ($reciente !== null) {
            return null;
        }

        $this->persister->persistir([
            'oficial_id' => $oficialId,
            'tipo'       => 'bateria_baja',
            'severidad'  => 'warning',
            'mensaje'    => "Bateria al {$bateriaPct}%",
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['tipo' => 'bateria_baja', 'bateria' => $bateriaPct];
    }
}
