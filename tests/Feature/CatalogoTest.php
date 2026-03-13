<?php

namespace Tests\Feature;

use App\Models\TipoIncidente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_obtener_catalogo_tipos_incidente(): void
    {
        TipoIncidente::factory()->count(3)->create(['activo' => true]);
        TipoIncidente::factory()->create(['activo' => false]);

        $response = $this->getJson('/api/catalogos/tipos-incidente');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => ['id', 'codigo', 'sigla', 'nombre', 'activo'],
                ],
                'errors',
            ])
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data');
    }
}
