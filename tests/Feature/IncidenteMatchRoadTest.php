<?php

namespace Tests\Feature;

use App\Services\GeoespacialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidenteMatchRoadTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_encontrar_via_mas_cercana_con_coordenadas_validas(): void
    {
        $mockVia = [
            'id_via' => '1',
            'nombre' => 'Vía Ambato - Baños',
            'tipo' => 'secundaria',
            'estado' => 'bueno',
            'distancia_metros' => 15.5,
            'relacion' => 'sobre_via',
            'layer_name' => 'vias_rurales',
        ];

        $this->mock(GeoespacialService::class, function ($mock) use ($mockVia) {
            $mock->shouldReceive('encontrarViaMasCercana')
                ->once()
                ->with(-1.234567, -78.123456)
                ->andReturn($mockVia);
        });

        $response = $this->postJson('/api/incidentes/match-road', [
            'latitud' => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.relacion', 'sobre_via')
            ->assertJsonPath('data.nombre', 'Vía Ambato - Baños');
    }

    public function test_retorna_error_con_coordenadas_invalidas(): void
    {
        $response = $this->postJson('/api/incidentes/match-road', [
            'latitud' => 999,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_retorna_404_cuando_no_hay_via_cercana(): void
    {
        $this->mock(GeoespacialService::class, function ($mock) {
            $mock->shouldReceive('encontrarViaMasCercana')
                ->once()
                ->andReturn(null);
        });

        $response = $this->postJson('/api/incidentes/match-road', [
            'latitud' => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }
}
