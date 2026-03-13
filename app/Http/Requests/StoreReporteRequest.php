<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'canal' => ['required', 'string', 'max:50'],
            'telefono' => ['required', 'string', 'max:20'],
            'cedula' => ['nullable', 'digits:10'],
            'nombre' => ['required', 'string', 'max:200'],
            'tipo_reporte_id' => ['required', 'integer', 'exists:tipos_incidente,id'],
            'descripcion' => ['required', 'string'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'precision_ubicacion' => ['nullable', 'numeric', 'min:0'],
            'fuente_mensaje' => ['nullable', 'string'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['integer', 'exists:reportes_multimedia,id'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Error de validación',
            'data' => null,
            'errors' => $validator->errors(),
        ], 422));
    }
}
