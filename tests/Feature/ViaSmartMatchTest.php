<?php

namespace Tests\Feature;

use App\Services\GeoespacialService;
use App\Services\GeoespacialUrbanoService;
use App\Services\MatchCombinadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViaSmartMatchTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // POST /api/vias/match-urbano
    // -------------------------------------------------------------------------

    public function test_match_urbano_retorna_via_cuando_existe(): void
    {
        $mockVia = [
            'id_via'          => 42,
            'nombre'          => 'Av. Los Shyris',
            'detalle'         => 'Sector norte',
            'distancia_metros' => 28.5,
            'layer_name'      => 'vias_ambato',
        ];

        $this->mock(GeoespacialUrbanoService::class, function ($mock) use ($mockVia) {
            $mock->shouldReceive('encontrarViaMasCercana')
                ->once()
                ->with(-1.234567, -78.123456)
                ->andReturn($mockVia);
        });

        $response = $this->postJson('/api/vias/match-urbano', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.layer_name', 'vias_ambato')
            ->assertJsonPath('data.nombre', 'Av. Los Shyris');
    }

    public function test_match_urbano_retorna_404_cuando_no_hay_via(): void
    {
        $this->mock(GeoespacialUrbanoService::class, function ($mock) {
            $mock->shouldReceive('encontrarViaMasCercana')
                ->once()
                ->andReturn(null);
        });

        $response = $this->postJson('/api/vias/match-urbano', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_match_urbano_rechaza_coordenadas_invalidas(): void
    {
        $response = $this->postJson('/api/vias/match-urbano', [
            'latitud'  => 999,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // POST /api/vias/match-smart
    // -------------------------------------------------------------------------

    public function test_match_smart_prioriza_via_rural_cuando_esta_cerca(): void
    {
        $resultadoCombinado = [
            'via_rural'             => ['id_via' => '1', 'nombre' => 'Vía Pelileo', 'distancia_metros' => 45.0, 'layer_name' => 'vias_rurales'],
            'via_urbana'            => ['id_via' => 42, 'nombre' => 'Av. Los Shyris', 'distancia_metros' => 120.0, 'layer_name' => 'vias_ambato'],
            'via_seleccionada'      => ['id_via' => '1', 'nombre' => 'Vía Pelileo', 'distancia_metros' => 45.0, 'layer_name' => 'vias_rurales'],
            'criterio'              => 'rural_prioritario',
            'jurisdiccion'          => 'rural',
            'responsable'           => 'HGPT',
            'dentro_cobertura_hgpt' => true,
        ];

        $this->mock(MatchCombinadoService::class, function ($mock) use ($resultadoCombinado) {
            $mock->shouldReceive('matchSmart')
                ->once()
                ->with(-1.234567, -78.123456)
                ->andReturn($resultadoCombinado);
        });

        $response = $this->postJson('/api/vias/match-smart', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.criterio', 'rural_prioritario')
            ->assertJsonPath('data.jurisdiccion', 'rural')
            ->assertJsonPath('data.responsable', 'HGPT')
            ->assertJsonPath('data.dentro_cobertura_hgpt', true)
            ->assertJsonPath('data.via_seleccionada.layer_name', 'vias_rurales');
    }

    public function test_match_smart_usa_via_urbana_como_fallback(): void
    {
        $resultadoCombinado = [
            'via_rural'             => ['id_via' => '1', 'nombre' => 'Vía Pelileo', 'distancia_metros' => 350.0, 'layer_name' => 'vias_rurales'],
            'via_urbana'            => ['id_via' => 42, 'nombre' => 'Av. Los Shyris', 'distancia_metros' => 30.0, 'layer_name' => 'vias_ambato'],
            'via_seleccionada'      => ['id_via' => 42, 'nombre' => 'Av. Los Shyris', 'distancia_metros' => 30.0, 'layer_name' => 'vias_ambato'],
            'criterio'              => 'fallback_urbano',
            'jurisdiccion'          => 'urbano',
            'responsable'           => 'Municipio de Ambato',
            'dentro_cobertura_hgpt' => false,
        ];

        $this->mock(MatchCombinadoService::class, function ($mock) use ($resultadoCombinado) {
            $mock->shouldReceive('matchSmart')
                ->once()
                ->andReturn($resultadoCombinado);
        });

        $response = $this->postJson('/api/vias/match-smart', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.criterio', 'fallback_urbano')
            ->assertJsonPath('data.jurisdiccion', 'urbano')
            ->assertJsonPath('data.responsable', 'Municipio de Ambato')
            ->assertJsonPath('data.dentro_cobertura_hgpt', false)
            ->assertJsonPath('data.via_seleccionada.layer_name', 'vias_ambato');
    }

    public function test_match_smart_retorna_404_cuando_no_hay_vias(): void
    {
        $resultadoCombinado = [
            'via_rural'             => null,
            'via_urbana'            => null,
            'via_seleccionada'      => null,
            'criterio'              => 'sin_via_cercana',
            'jurisdiccion'          => 'sin_determinar',
            'responsable'           => 'Sin determinar',
            'dentro_cobertura_hgpt' => false,
        ];

        $this->mock(MatchCombinadoService::class, function ($mock) use ($resultadoCombinado) {
            $mock->shouldReceive('matchSmart')
                ->once()
                ->andReturn($resultadoCombinado);
        });

        $response = $this->postJson('/api/vias/match-smart', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // POST /api/vias/jurisdiccion
    // -------------------------------------------------------------------------

    public function test_jurisdiccion_retorna_hgpt_para_zona_rural(): void
    {
        $resultadoJurisdiccion = [
            'jurisdiccion'          => 'rural',
            'responsable'           => 'HGPT',
            'dentro_cobertura_hgpt' => true,
            'criterio'              => 'rural_prioritario',
            'distancia_via_rural'   => 45.0,
            'distancia_via_urbana'  => 210.0,
        ];

        $this->mock(MatchCombinadoService::class, function ($mock) use ($resultadoJurisdiccion) {
            $mock->shouldReceive('verificarJurisdiccion')
                ->once()
                ->with(-1.234567, -78.123456)
                ->andReturn($resultadoJurisdiccion);
        });

        $response = $this->postJson('/api/vias/jurisdiccion', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jurisdiccion', 'rural')
            ->assertJsonPath('data.responsable', 'HGPT')
            ->assertJsonPath('data.dentro_cobertura_hgpt', true);
    }

    public function test_jurisdiccion_retorna_municipio_para_zona_urbana(): void
    {
        $resultadoJurisdiccion = [
            'jurisdiccion'          => 'urbano',
            'responsable'           => 'Municipio de Ambato',
            'dentro_cobertura_hgpt' => false,
            'criterio'              => 'fallback_urbano',
            'distancia_via_rural'   => 350.0,
            'distancia_via_urbana'  => 25.0,
        ];

        $this->mock(MatchCombinadoService::class, function ($mock) use ($resultadoJurisdiccion) {
            $mock->shouldReceive('verificarJurisdiccion')
                ->once()
                ->andReturn($resultadoJurisdiccion);
        });

        $response = $this->postJson('/api/vias/jurisdiccion', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jurisdiccion', 'urbano')
            ->assertJsonPath('data.responsable', 'Municipio de Ambato')
            ->assertJsonPath('data.dentro_cobertura_hgpt', false);
    }

    public function test_jurisdiccion_rechaza_coordenadas_invalidas(): void
    {
        $response = $this->postJson('/api/vias/jurisdiccion', [
            'latitud'  => -1.234567,
            'longitud' => 999,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // Regresión: endpoints originales siguen funcionando
    // -------------------------------------------------------------------------

    public function test_endpoint_original_match_road_sigue_funcionando(): void
    {
        $mockVia = [
            'id_via'          => '1',
            'nombre'          => 'Vía Ambato - Baños',
            'estado'          => 'bueno',
            'distancia_metros' => 15.5,
            'relacion'        => 'sobre_via',
            'layer_name'      => 'vias_rurales',
        ];

        $this->mock(GeoespacialService::class, function ($mock) use ($mockVia) {
            $mock->shouldReceive('encontrarViaMasCercana')
                ->once()
                ->andReturn($mockVia);
        });

        $response = $this->postJson('/api/incidentes/match-road', [
            'latitud'  => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.layer_name', 'vias_rurales');
    }
}
