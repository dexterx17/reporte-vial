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
            'reporte_id'   => ['required', 'integer', 'exists:reportes,id'],
            'tipo_archivo' => ['nullable', 'string', 'max:50'],

            // uno de estos tres
            'foto'         => ['nullable', 'file', 'image', 'max:5120'],
            'url'          => ['nullable', 'url'],
            'base64'       => ['nullable', 'string'],

            'mime_type'    => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $tieneFoto   = $this->hasFile('foto');
            $tieneUrl    = filled($this->input('url'));
            $tieneBase64 = filled($this->input('base64'));

            $total = ($tieneFoto ? 1 : 0) + ($tieneUrl ? 1 : 0) + ($tieneBase64 ? 1 : 0);

            if ($total === 0) {
                $validator->errors()->add('foto', 'Debe enviar una foto, una URL o un base64 de imagen.');
            }

            if ($total > 1) {
                $validator->errors()->add('foto', 'Envíe solo una foto, una URL o un base64, no múltiples fuentes.');
            }
        });
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Error de validación',
            'data'    => null,
            'errors'  => $validator->errors(),
        ], 422));
    }
}
