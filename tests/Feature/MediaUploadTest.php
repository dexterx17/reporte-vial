<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_subir_imagen_exitosamente(): void
    {
        Storage::fake('public');

        $response = $this->postJson('/api/media', [
            'foto' => UploadedFile::fake()->image('test.jpg', 100, 100),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['id', 'url', 'hash', 'tipo_archivo'],
                'errors',
            ]);
    }

    public function test_retorna_error_si_no_es_imagen(): void
    {
        Storage::fake('public');

        $response = $this->postJson('/api/media', [
            'foto' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
