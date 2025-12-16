<?php
// Mi entidad POPO para Pedidos (Cabecera)

declare(strict_types=1);

namespace TaanjuShop\Models;

// Importamos las clases necesarias para las relaciones
use TaanjuShop\Models\Usuario;
use TaanjuShop\Models\Direccion;
use TaanjuShop\Models\MetodoEnvio;
use TaanjuShop\Models\DetallePedido;
use TaanjuShop\Models\Pago;
use \DateTime;

/**
 * Clase Pedido (POPO)
 * Representa la cabecera de una orden de compra.
 * Mapea la tabla 'pedidos'.
 */
class Pedido
{
    private int $idPedido;
    private DateTime $fechaPedido;
    private string $estadoPedido; // Usamos string para ENUM
    private float $subtotal;
    private float $costoEnvio;
    private float $impuestos;
    private float $totalPedido;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Usuario $usuario El usuario que realizó el pedido.
     */
    private Usuario $usuario;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Direccion $direccionEnvio La dirección de envío seleccionada.
     */
    private Direccion $direccionEnvio;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var MetodoEnvio $metodoEnvio El método de envío seleccionado.
     */
    private MetodoEnvio $metodoEnvio;

    /**
     * --- RELACIÓN POR OBJETO (1:N) ---
     * @var DetallePedido[] $detalles Lista de items (líneas) del pedido.
     */
    private array $detalles = [];

    /**
     * --- RELACIÓN POR OBJETO (1:N) ---
     * @var Pago[] $pagos Lista de transacciones de pago asociadas.
     */
    private array $pagos = [];


    /**
     * Constructor PRIVADO (Patrón de Fábrica).
     */
    private function __construct() {}

    /**
     * Método de Fábrica: Para crear un NUEVO pedido (al finalizar el carrito).
     *
     * @param Usuario $usuario
     * @param Direccion $direccionEnvio
     * @param MetodoEnvio $metodoEnvio
     * @param float $subtotal Calculado del carrito.
     * @param float $costoEnvio Costo del método de envío.
     * @param float $impuestos Calculados.
     * @param float $totalPedido Suma de los anteriores.
     * @return self
     */
    public static function createNew(
        Usuario $usuario,
        Direccion $direccionEnvio,
        MetodoEnvio $metodoEnvio,
        float $subtotal,
        float $costoEnvio,
        float $impuestos,
        float $totalPedido
    ): self {
        $pedido = new self();
        // $idPedido será asignado por la BD
        $pedido->usuario = $usuario;
        $pedido->direccionEnvio = $direccionEnvio;
        $pedido->metodoEnvio = $metodoEnvio;
        $pedido->fechaPedido = new DateTime();
        $pedido->estadoPedido = 'pendiente'; // Estado inicial
        $pedido->subtotal = $subtotal;
        $pedido->costoEnvio = $costoEnvio;
        $pedido->impuestos = $impuestos;
        $pedido->totalPedido = $totalPedido;

        return $pedido;
    }

    /**
     * Método de Fábrica: Para "Hidratar" un objeto desde la BD.
     * Usado exclusivamente por el DAO.
     *
     * @param array $dbRow Fila de la tabla 'pedidos'.
     * @param Usuario $usuario Objeto ya hidratado.
     * @param Direccion $direccionEnvio Objeto ya hidratado.
     * @param MetodoEnvio $metodoEnvio Objeto ya hidratado.
     * @return self
     */
    public static function hydrate(
        array $dbRow,
        Usuario $usuario,
        Direccion $direccionEnvio,
        MetodoEnvio $metodoEnvio
    ): self {
        $pedido = new self();

        // Mapeamos snake_case (BD) a lowerCamelCase (PHP)
        $pedido->idPedido = (int)$dbRow['id_pedido'];
        $pedido->fechaPedido = new DateTime($dbRow['fecha_pedido']);
        $pedido->estadoPedido = $dbRow['estado_pedido'];
        $pedido->subtotal = (float)$dbRow['subtotal'];
        $pedido->costoEnvio = (float)$dbRow['costo_envio'];
        $pedido->impuestos = (float)$dbRow['impuestos'];
        $pedido->totalPedido = (float)$dbRow['total_pedido'];
        $pedido->usuario = $usuario;
        $pedido->direccionEnvio = $direccionEnvio;
        $pedido->metodoEnvio = $metodoEnvio;

        // $detalles y $pagos se cargarán después por el DAO

        return $pedido;
    }

    /* --- Getters --- */

    public function getIdPedido(): int
    {
        return $this->idPedido;
    }

    public function getFechaPedido(): DateTime
    {
        return $this->fechaPedido;
    }

    public function getEstadoPedido(): string
    {
        return $this->estadoPedido;
    }

    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    public function getCostoEnvio(): float
    {
        return $this->costoEnvio;
    }

    public function getImpuestos(): float
    {
        return $this->impuestos;
    }

    public function getTotalPedido(): float
    {
        return $this->totalPedido;
    }

    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }

    public function getDireccionEnvio(): Direccion
    {
        return $this->direccionEnvio;
    }

    public function getMetodoEnvio(): MetodoEnvio
    {
        return $this->metodoEnvio;
    }

    /**
     * @return DetallePedido[]
     */
    public function getDetalles(): array
    {
        return $this->detalles;
    }

    /**
     * @return Pago[]
     */
    public function getPagos(): array
    {
        return $this->pagos;
    }

    /* --- Setters y Métodos de Lógica --- */

    public function setIdPedido(int $idPedido): void
    {
        $this->idPedido = $idPedido;
    }

    public function setEstadoPedido(string $estadoPedido): void
    {
        // Podríamos validar que el estado sea uno de los permitidos por el ENUM
        $this->estadoPedido = $estadoPedido;
    }

    // Es raro necesitar setters para Usuario, Direccion o MetodoEnvio una vez creado

    /**
     * Asigna la lista completa de detalles. Usado por el DAO.
     * @param DetallePedido[] $detalles
     */
    public function setDetalles(array $detalles): void
    {
        $this->detalles = $detalles;
    }

    /**
     * Añade un detalle (línea de producto) al pedido.
     */
    public function addDetalle(DetallePedido $detalle): void
    {
        $this->detalles[] = $detalle;
        $detalle->setPedido($this); // Relación bidireccional
    }

    /**
     * Asigna la lista completa de pagos. Usado por el DAO.
     * @param Pago[] $pagos
     */
    public function setPagos(array $pagos): void
    {
        $this->pagos = $pagos;
    }

    /**
     * Añade una transacción de pago al pedido.
     */
    public function addPago(Pago $pago): void
    {
        $this->pagos[] = $pago;
        $pago->setPedido($this); // Relación bidireccional
    }
}
