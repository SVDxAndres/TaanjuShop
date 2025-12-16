<?php
// Mi entidad POPO para Métodos de Envío

declare(strict_types=1);

namespace TaanjuShop\Models;

/**
 * Clase MetodoEnvio (POPO)
 * Representa una opción de envío disponible para los pedidos.
 * Mapea la tabla 'metodos_envio'.
 */
class MetodoEnvio
{
    /**
     * @var int $idMetodoEnvio El ID único del método.
     * Mapea la columna 'id_metodo_envio'.
     */
    private int $idMetodoEnvio;

    /**
     * @var string $nombre El nombre descriptivo del método (Ej: "Envío Estándar").
     * Mapea la columna 'nombre'.
     */
    private string $nombre;

    /**
     * @var float $costoBase El costo base del envío.
     * Mapea la columna 'costo_base'.
     */
    private float $costoBase;

    /**
     * @var ?string $tiempoEstimado Una descripción del tiempo (Ej: "3-5 días hábiles").
     * Mapea la columna 'tiempo_estimado'.
     */
    private ?string $tiempoEstimado;

    /**
     * Constructor de la clase MetodoEnvio.
     *
     * @param int $idMetodoEnvio
     * @param string $nombre
     * @param float $costoBase
     * @param ?string $tiempoEstimado
     */
    public function __construct(
        int $idMetodoEnvio,
        string $nombre,
        float $costoBase,
        ?string $tiempoEstimado = null
    ) {
        $this->idMetodoEnvio = $idMetodoEnvio;
        $this->nombre = $nombre;
        $this->costoBase = $costoBase;
        $this->tiempoEstimado = $tiempoEstimado;
    }

    /* --- Getters --- */

    public function getIdMetodoEnvio(): int
    {
        return $this->idMetodoEnvio;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getCostoBase(): float
    {
        return $this->costoBase;
    }

    public function getTiempoEstimado(): ?string
    {
        return $this->tiempoEstimado;
    }

    /* --- Setters --- */

    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function setCostoBase(float $costoBase): void
    {
        $this->costoBase = $costoBase;
    }

    public function setTiempoEstimado(?string $tiempoEstimado): void
    {
        $this->tiempoEstimado = $tiempoEstimado;
    }
}
