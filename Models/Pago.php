<?php
// Mi entidad POPO para Pagos (Transacciones)

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Pedido;
use TaanjuShop\Models\MetodoPago;
use \DateTime;

/**
 * Clase Pago (POPO)
 * Representa una transacción de pago asociada a un Pedido.
 * Mapea la tabla 'pagos'.
 */
class Pago
{
    private int $idPago;
    private float $monto;
    private string $estadoPago; // Para ENUM
    private ?string $idTransaccionExterna;
    private DateTime $fechaPago;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Pedido $pedido El pedido asociado a este pago.
     */
    private Pedido $pedido;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var MetodoPago $metodoPago El método de pago utilizado.
     */
    private MetodoPago $metodoPago;

    /**
     * Constructor PRIVADO (Patrón de Fábrica).
     */
    private function __construct() {}

    /**
     * Método de Fábrica: Para crear un NUEVO registro de pago.
     *
     * @param Pedido $pedido El pedido que se está pagando.
     * @param MetodoPago $metodoPago El método usado.
     * @param float $monto El monto pagado.
     * @param string $estadoPago Estado inicial (normalmente 'pendiente' o 'completado').
     * @param ?string $idTransaccionExterna ID de la pasarela (opcional).
     * @return self
     */
    public static function createNew(
        Pedido $pedido,
        MetodoPago $metodoPago,
        float $monto,
        string $estadoPago = 'pendiente',
        ?string $idTransaccionExterna = null
    ): self {
        $pago = new self();
        // $idPago será asignado por la BD
        $pago->pedido = $pedido;
        $pago->metodoPago = $metodoPago;
        $pago->monto = $monto;
        $pago->estadoPago = $estadoPago;
        $pago->idTransaccionExterna = $idTransaccionExterna;
        $pago->fechaPago = new DateTime();

        // Añadir este pago al pedido
        $pedido->addPago($pago);

        return $pago;
    }

    /**
     * Método de Fábrica: Para "Hidratar" un objeto desde la BD.
     * Usado exclusivamente por el DAO.
     *
     * @param array $dbRow Fila de 'pagos'.
     * @param Pedido $pedido Objeto ya hidratado.
     * @param MetodoPago $metodoPago Objeto ya hidratado.
     * @return self
     */
    public static function hydrate(
        array $dbRow,
        Pedido $pedido,
        MetodoPago $metodoPago
    ): self {
        $pago = new self();

        // Mapeamos snake_case (BD) a lowerCamelCase (PHP)
        $pago->idPago = (int)$dbRow['id_pago'];
        $pago->monto = (float)$dbRow['monto'];
        $pago->estadoPago = $dbRow['estado_pago'];
        $pago->idTransaccionExterna = $dbRow['id_transaccion_externa'];
        $pago->fechaPago = new DateTime($dbRow['fecha_pago']);
        $pago->pedido = $pedido;
        $pago->metodoPago = $metodoPago;

        return $pago;
    }

    /* --- Getters --- */

    public function getIdPago(): int
    {
        return $this->idPago;
    }

    public function getMonto(): float
    {
        return $this->monto;
    }

    public function getEstadoPago(): string
    {
        return $this->estadoPago;
    }

    public function getIdTransaccionExterna(): ?string
    {
        return $this->idTransaccionExterna;
    }

    public function getFechaPago(): DateTime
    {
        return $this->fechaPago;
    }

    public function getPedido(): Pedido
    {
        return $this->pedido;
    }

    public function getMetodoPago(): MetodoPago
    {
        return $this->metodoPago;
    }

    /* --- Setters y Métodos de Lógica --- */

    public function setIdPago(int $idPago): void
    {
        $this->idPago = $idPago;
    }

    public function setEstadoPago(string $estadoPago): void
    {
        // Validar contra ENUM permitido
        $this->estadoPago = $estadoPago;
    }

    public function setIdTransaccionExterna(?string $idTransaccionExterna): void
    {
        $this->idTransaccionExterna = $idTransaccionExterna;
    }

    public function setPedido(Pedido $pedido): void
    {
        $this->pedido = $pedido;
    }

    public function setMetodoPago(MetodoPago $metodoPago): void
    {
        $this->metodoPago = $metodoPago;
    }
}
