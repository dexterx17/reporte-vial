<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reporte_id' => ['required', 'integer', 'exists:reportes,id'],
            'tipo_archivo' => ['nullable', 'string', 'max:50'],

            // uno u otro
            'foto' => ['nullable', 'file', 'image', 'max:5120'],
            'url' => ['nullable', 'url'],

            'mime_type' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $tieneFoto = $this->hasFile('foto');
            $tieneUrl = filled($this->input('url'));

            if (! $tieneFoto && ! $tieneUrl) {
                $validator->errors()->add('foto', 'Debe enviar una foto o una URL de imagen.');
            }

            if ($tieneFoto && $tieneUrl) {
                $validator->errors()->add('foto', 'Envíe solo una foto o una URL, no ambos.');
            }
        });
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
