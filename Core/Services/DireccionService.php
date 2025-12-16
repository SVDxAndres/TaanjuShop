<?php

declare(strict_types=1);

namespace TaanjuShop\Core\Services;

use TaanjuShop\Models\Direccion;
use TaanjuShop\Core\DAOs\DireccionDAO;
use TaanjuShop\Core\DAOs\UsuarioDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\ValidationException;
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\AuthException;

/**
 * DireccionService
 * Se encarga exclusivamente de la lógica de negocio relacionada con las direcciones de envío.
 */
class DireccionService
{
    private DireccionDAO $direccionDAO;
    private UsuarioDAO $usuarioDAO;

    public function __construct(DireccionDAO $direccionDAO, UsuarioDAO $usuarioDAO)
    {
        $this->direccionDAO = $direccionDAO;
        $this->usuarioDAO = $usuarioDAO;
    }

    /**
     * Obtiene todas las direcciones de un usuario.
     */
    public function obtenerTodas(int $idUsuario): array
    {
        return $this->direccionDAO->buscarPorUsuarioId($idUsuario);
    }

    /**
     * Valida y guarda una nueva dirección usando el Patrón Factory del Modelo.
     * @param int $idUsuario
     * @param array $datos
     */
    /**
     * Valida y guarda una nueva dirección alineada con el formulario.
     */
    public function crearDireccion(int $idUsuario, array $datos): void
    {
        // 1. Validaciones (Usamos los names correctos del HTML)
        // Buscamos 'direccion_linea1', no 'direccion'
        if (empty(trim($datos['direccion_linea1'] ?? '')) || empty(trim($datos['ciudad'] ?? ''))) {
            throw new ValidationException("La calle y la ciudad son obligatorias.");
        }
        if (empty(trim($datos['pais'] ?? ''))) {
            throw new ValidationException("Debes seleccionar un país.");
        }

        // 2. Obtener al Usuario dueño
        $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
        if (!$usuario) {
            throw new NotFoundException("Usuario no encontrado.");
        }

        // 3. Crear el Objeto (Mapeando los datos del POST al Factory)
        $direccion = Direccion::createNew(
            $usuario,

            // Dato 1: Calle principal
            trim($datos['direccion_linea1']),

            // Dato 2: Ciudad
            trim($datos['ciudad']),

            // Dato 3: Región (Si no la llenan, usamos la ciudad por defecto)
            trim($datos['region'] ?? $datos['ciudad']),

            // Dato 4: País
            trim($datos['pais']),

            // Dato 5: Detalle/Interior (Puede venir vacío, por eso el operador null coalescing ??)
            !empty($datos['direccion_linea2']) ? trim($datos['direccion_linea2']) : null,

            // Dato 6: Código Postal
            !empty($datos['codigo_postal']) ? trim($datos['codigo_postal']) : null,

            // Dato 7: Es Predeterminada (Checkbox HTML envía '1' si está marcado, o nada si no)
            isset($datos['es_predeterminada'])
        );

        // 4. Persistir
        if (!$this->direccionDAO->guardar($direccion)) {
            throw new DataAccessException("No se pudo guardar la dirección.");
        }
    }

    /**
     * Elimina una dirección verificando permisos.
     */
    public function eliminarDireccion(int $idUsuario, int $idDireccion): void
    {
        // 1. Buscar la dirección para ver si existe
        $direccion = $this->direccionDAO->buscarPorId($idDireccion);
        if (!$direccion) {
            throw new NotFoundException("La dirección no existe.");
        }

        // 2. Verificar Propiedad (Seguridad Crítica)
        // Impedir que el usuario X borre la dirección del usuario Y
        if ($direccion->getUsuario()->getIdUsuario() !== $idUsuario) {
            throw new AuthException("No tienes permiso para eliminar esta dirección.");
        }

        // 3. Eliminar
        if (!$this->direccionDAO->eliminar($idDireccion)) {
            throw new DataAccessException("No se pudo eliminar la dirección.");
        }
    }
}
