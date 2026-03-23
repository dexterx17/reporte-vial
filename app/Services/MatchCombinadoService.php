<?php

namespace App\Services;

/**
 * Combina las capas rural (vias_rurales) y urbana (vias_ambato) para determinar:
 *   1. La vía más cercana de cada capa.
 *   2. La vía "seleccionada" según prioridad (rural > urbana).
 *   3. La jurisdicción del punto: HGPT (rural) | Municipio de Ambato (urbano) | Sin determinar.
 *
 * Umbrales configurables vía config/geodata.php:
 *   umbral_jurisdiccion_rural  (default 200 m)
 *   umbral_jurisdiccion_urbano (default  75 m)
 */
class MatchCombinadoService
{
    protected float $umbralRural;
    protected float $umbralUrbano;

    public function __construct(
        protected GeoespacialService $servicioRural,
        protected GeoespacialUrbanoService $servicioUrbano
    ) {
        $this->umbralRural  = (float) config('geodata.umbral_jurisdiccion_rural', 200);
        $this->umbralUrbano = (float) config('geodata.umbral_jurisdiccion_urbano', 75);
    }

    /**
     * Consulta ambas capas y devuelve un resultado combinado con prioridad rural.
     *
     * @return array{
     *   via_rural: array|null,
     *   via_urbana: array|null,
     *   via_seleccionada: array|null,
     *   criterio: string,
     *   jurisdiccion: string,
     *   responsable: string,
     *   dentro_cobertura_hgpt: bool,
     * }
     */
    public function matchSmart(float $latitud, float $longitud): array
    {
        $viaRural  = $this->servicioRural->encontrarViaMasCercana($latitud, $longitud);
        $viaUrbana = $this->servicioUrbano->encontrarViaMasCercana($latitud, $longitud);

        return $this->construirResultado($viaRural, $viaUrbana);
    }

    /**
     * Devuelve solo la información de jurisdicción sin el detalle completo de vías,
     * útil para el endpoint /jurisdiccion.
     */
    public function verificarJurisdiccion(float $latitud, float $longitud): array
    {
        $viaRural  = $this->servicioRural->encontrarViaMasCercana($latitud, $longitud);
        $viaUrbana = $this->servicioUrbano->encontrarViaMasCercana($latitud, $longitud);

        $resultado = $this->construirResultado($viaRural, $viaUrbana);

        return [
            'jurisdiccion'          => $resultado['jurisdiccion'],
            'responsable'           => $resultado['responsable'],
            'dentro_cobertura_hgpt' => $resultado['dentro_cobertura_hgpt'],
            'criterio'              => $resultado['criterio'],
            'distancia_via_rural'   => $viaRural  ? $viaRural['distancia_metros']  : null,
            'distancia_via_urbana'  => $viaUrbana ? $viaUrbana['distancia_metros'] : null,
        ];
    }

    // -------------------------------------------------------------------------

    protected function construirResultado(?array $viaRural, ?array $viaUrbana): array
    {
        $distanciaRural  = $viaRural  ? (float) $viaRural['distancia_metros']  : PHP_FLOAT_MAX;
        $distanciaUrbana = $viaUrbana ? (float) $viaUrbana['distancia_metros'] : PHP_FLOAT_MAX;

        // Prioridad 1: punto dentro del umbral rural → HGPT
        if ($distanciaRural <= $this->umbralRural) {
            return [
                'via_rural'             => $viaRural,
                'via_urbana'            => $viaUrbana,
                'via_seleccionada'      => $viaRural,
                'criterio'              => 'rural_prioritario',
                'jurisdiccion'          => 'rural',
                'responsable'           => 'HGPT',
                'dentro_cobertura_hgpt' => true,
            ];
        }

        // Prioridad 2: lejos de rural pero dentro del umbral urbano → Municipio
        if ($distanciaUrbana <= $this->umbralUrbano) {
            return [
                'via_rural'             => $viaRural,
                'via_urbana'            => $viaUrbana,
                'via_seleccionada'      => $viaUrbana,
                'criterio'              => 'fallback_urbano',
                'jurisdiccion'          => 'urbano',
                'responsable'           => 'Municipio de Ambato',
                'dentro_cobertura_hgpt' => false,
            ];
        }

        // Sin jurisdicción determinada — devolvemos la más cercana como referencia
        $viaReferencia = ($distanciaRural <= $distanciaUrbana) ? $viaRural : $viaUrbana;

        return [
            'via_rural'             => $viaRural,
            'via_urbana'            => $viaUrbana,
            'via_seleccionada'      => $viaReferencia,
            'criterio'              => 'sin_via_cercana',
            'jurisdiccion'          => 'sin_determinar',
            'responsable'           => 'Sin determinar',
            'dentro_cobertura_hgpt' => false,
        ];
    }
}
