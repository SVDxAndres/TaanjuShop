<?php
// Mi entidad POPO para Valores de Atributo

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Atributo;

/**
 * Clase ValorAtributo (POPO)
 * Representa un valor específico para un Atributo (Ej: "S", "Rojo").
 * Mapea la tabla 'valores_atributo'.
 */
class ValorAtributo
{
    /**
     * @var int $idValor El ID único del valor.
     * Mapea la columna 'id_valor'.
     */
    private int $idValor;

    /**
     * @var string $valor El valor en sí (Ej: "S", "Rojo").
     * Mapea la columna 'valor'.
     */
    private string $valor;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Atributo $atributo El tipo de atributo al que pertenece este valor.
     */
    private Atributo $atributo;

    /**
     * Constructor de la clase ValorAtributo.
     *
     * @param int $idValor
     * @param string $valor
     * @param Atributo $atributo El objeto Atributo (dueño).
     */
    public function __construct(int $idValor, string $valor, Atributo $atributo)
    {
        $this->idValor = $idValor;
        $this->valor = $valor;
        $this->atributo = $atributo;
    }

    /* --- Getters --- */

    public function getIdValor(): int
    {
        return $this->idValor;
    }

    public function getValor(): string
    {
        return $this->valor;
    }

    public function getAtributo(): Atributo
    {
        return $this->atributo;
    }

    /* --- Setters --- */

    public function setValor(string $valor): void
    {
        $this->valor = $valor;
    }

    public function setAtributo(Atributo $atributo): void
    {
        $this->atributo = $atributo;
    }
}
