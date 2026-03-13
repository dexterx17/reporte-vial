<?php

namespace Tests\Feature;

use App\Models\TipoIncidente;
use App\Services\DeduplicacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckDuplicatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_revisar_duplicados_sin_coincidencias(): void
    {
        $tipo = TipoIncidente::factory()->create();

        $this->mock(DeduplicacionService::class, function ($mock) {
            $mock->shouldReceive('verificarDuplicados')
                ->once()
                ->andReturn([
                    'tiene_coincidencias' => false,
                    'clasificacion_general' => 'nuevo',
                    'coincidencias' => [],
                ]);
        });

        $response = $this->postJson('/api/incidentes/check-duplicates', [
            'latitud' => -1.234567,
            'longitud' => -78.123456,
            'tipo_reporte_id' => $tipo->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.clasificacion_general', 'nuevo')
            ->assertJsonPath('data.tiene_coincidencias', false);
    }

    public function test_puede_revisar_duplicados_con_coincidencias(): void
    {
        $tipo = TipoIncidente::factory()->create();

        $this->mock(DeduplicacionService::class, function ($mock) {
            $mock->shouldReceive('verificarDuplicados')
                ->once()
                ->andReturn([
                    'tiene_coincidencias' => true,
                    'clasificacion_general' => 'duplicado_fuerte',
                    'coincidencias' => [
                        [
                            'reporte_id' => 1,
                            'codigo' => '2026-BCH-000001',
                            'nombre' => 'Juan Pérez',
                            'descripcion' => 'Bache grande',
                            'estado' => 'pendiente',
                            'fecha_reporte' => now()->toDateTimeString(),
                            'distancia_metros' => 25.0,
                            'decision' => 'duplicado_fuerte',
                        ],
                    ],
                ]);
        });

        $response = $this->postJson('/api/incidentes/check-duplicates', [
            'latitud' => -1.234567,
            'longitud' => -78.123456,
            'tipo_reporte_id' => $tipo->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.clasificacion_general', 'duplicado_fuerte')
            ->assertJsonPath('data.tiene_coincidencias', true);
    }
}
