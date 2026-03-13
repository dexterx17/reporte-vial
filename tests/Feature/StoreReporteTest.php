<?php

namespace Tests\Feature;

use App\Models\TipoIncidente;
use App\Models\Reporte;
use App\Services\ReporteService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreReporteTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_crear_reporte_exitosamente(): void
    {
        $tipo = TipoIncidente::factory()->create([
            'codigo' => 'bache',
            'sigla' => 'BCH',
        ]);

        $mockReporte = new Reporte([
            'codigo' => '2026-BCH-000001',
            'canal' => 'whatsapp',
            'telefono' => '0987654321',
            'cedula' => '1234567890',
            'nombre' => 'Juan Pérez',
            'tipo_reporte_id' => $tipo->id,
            'descripcion' => 'Hay un bache grande en la vía',
            'fecha_reporte' => Carbon::now(),
            'latitud' => -1.234567,
            'longitud' => -78.123456,
            'estado' => 'pendiente',
            'revisado' => false,
            'requiere_revision' => true,
        ]);
        $mockReporte->id = 1;
        $mockReporte->setRelation('tipoIncidente', $tipo);
        $mockReporte->setRelation('reporteGeografico', null);
        $mockReporte->setRelation('multimedia', collect());
        $mockReporte->setRelation('similares', collect());

        $this->mock(ReporteService::class, function ($mock) use ($mockReporte) {
            $mock->shouldReceive('crearReporte')
                ->once()
                ->andReturn([
                    'reporte' => $mockReporte,
                    'via_info' => [
                        'id_via' => '1',
                        'nombre' => 'Vía Ambato - Baños',
                        'tipo' => 'secundaria',
                        'estado' => 'bueno',
                        'distancia_metros' => 15.5,
                        'relacion' => 'sobre_via',
                        'layer_name' => 'vias_rurales',
                    ],
                    'duplicados' => [
                        'tiene_coincidencias' => false,
                        'clasificacion_general' => 'nuevo',
                        'coincidencias' => [],
                    ],
                ]);
        });

        $response = $this->postJson('/api/incidentes', [
            'canal' => 'whatsapp',
            'telefono' => '0987654321',
            'cedula' => '1234567890',
            'nombre' => 'Juan Pérez',
            'tipo_reporte_id' => $tipo->id,
            'descripcion' => 'Hay un bache grande en la vía',
            'latitud' => -1.234567,
            'longitud' => -78.123456,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.reporte.codigo', '2026-BCH-000001');
    }

    public function test_retorna_error_de_validacion_con_datos_invalidos(): void
    {
        $response = $this->postJson('/api/incidentes', [
            'canal' => 'whatsapp',
            // missing required fields
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
