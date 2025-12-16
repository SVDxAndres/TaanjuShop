<?php

declare(strict_types=1);

namespace TaanjuShop\Core\Services;

use TaanjuShop\Models\Usuario;
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\PedidoDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\DataAccessException;

/**
 * UsuarioService
 * Maneja la lógica de negocio del perfil de usuario y dashboard.
 */
class UsuarioService
{
    private UsuarioDAO $usuarioDAO;
    private PedidoDAO $pedidoDAO;

    public function __construct(UsuarioDAO $usuarioDAO, PedidoDAO $pedidoDAO)
    {
        $this->usuarioDAO = $usuarioDAO;
        $this->pedidoDAO = $pedidoDAO;
    }

    /**
     * Obtiene todos los datos necesarios para el Dashboard del usuario.
     * @param int $idUsuario
     * @return array [usuario, ultimosPedidos, totalPedidos, totalDirecciones]
     * @throws NotFoundException | DataAccessException
     */
    public function obtenerResumenDashboard(int $idUsuario): array
    {
        // 1. Cargar Usuario Completo (con perfil y direcciones)
        $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
        if (!$usuario) {
            throw new NotFoundException("Usuario ID {$idUsuario} no encontrado.");
        }

        // 2. Obtener estadísticas de pedidos
        // Usamos el método optimizado COUNT(*)
        $totalPedidos = $this->pedidoDAO->contarPorUsuarioId($idUsuario);

        // 3. Obtener los 5 últimos pedidos para la lista rápida
        // (Asumimos que buscarPorUsuarioId ya está implementado en el DAO)
        $ultimosPedidos = $this->pedidoDAO->buscarPorUsuarioId($idUsuario, 5, 0);

        // 4. Contar direcciones (ya cargadas en el objeto usuario)
        $totalDirecciones = count($usuario->getDirecciones());

        return [
            'usuario' => $usuario,
            'ultimosPedidos' => $ultimosPedidos,
            'totalPedidos' => $totalPedidos,
            'totalDirecciones' => $totalDirecciones
        ];
    }
    /**
     * Actualiza los datos del perfil del usuario.
     * @param int $idUsuario
     * @param array $datos Datos del formulario (nombre, apellidos, telefono).
     * @return void
     * @throws NotFoundException | ValidationException | DataAccessException
     */
    public function actualizarDatosPerfil(int $idUsuario, array $datos): void
    {
        // 1. Validaciones de Negocio
        if (empty(trim($datos['nombre'] ?? '')) || empty(trim($datos['apellidos'] ?? ''))) {
            throw new \TaanjuShop\Core\Exceptions\ValidationException("Nombre y Apellidos son obligatorios.");
        }

        // 2. Obtener Usuario y Perfil
        $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
        if (!$usuario) {
            throw new NotFoundException("Usuario no encontrado.");
        }
        $perfil = $usuario->getPerfil();

        // 3. Actualizar Objeto Perfil
        $perfil->setNombre(trim($datos['nombre']));
        $perfil->setApellidos(trim($datos['apellidos']));
        $perfil->setTelefono(trim($datos['telefono'] ?? '') ?: null);

        // 4. Persistir (DAO)
        if (!$this->usuarioDAO->actualizarPerfil($perfil)) {
            // Si falla sin lanzar excepción PDO
            throw new DataAccessException("No se pudieron guardar los cambios en el perfil.");
        }
    }
    /**
     * Cambia la contraseña del usuario logueado.
     * @param int $idUsuario
     * @param string $actual Contraseña actual (texto plano).
     * @param string $nueva Nueva contraseña (texto plano).
     * @param string $confirmar Confirmación de nueva contraseña.
     * @throws ValidationException | AuthException | DataAccessException | NotFoundException
     */
    public function cambiarContrasena(int $idUsuario, string $actual, string $nueva, string $confirmar): void
    {
        // 1. Validaciones de formato
        if (empty($actual) || empty($nueva) || empty($confirmar)) {
            throw new \TaanjuShop\Core\Exceptions\ValidationException("Todos los campos son obligatorios.");
        }
        if ($nueva !== $confirmar) {
            throw new \TaanjuShop\Core\Exceptions\ValidationException("La nueva contraseña y la confirmación no coinciden.");
        }
        if (strlen($nueva) < 8) {
            throw new \TaanjuShop\Core\Exceptions\ValidationException("La nueva contraseña debe tener al menos 8 caracteres.");
        }
        if ($actual === $nueva) {
            throw new \TaanjuShop\Core\Exceptions\ValidationException("La nueva contraseña no puede ser igual a la actual.");
        }

        // 2. Obtener Usuario (con su hash actual)
        $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
        if (!$usuario) {
            throw new NotFoundException("Usuario no encontrado.");
        }

        // 3. Verificar contraseña actual
        if (!password_verify($actual, $usuario->getHashContrasena())) {
            throw new \TaanjuShop\Core\Exceptions\AuthException("La contraseña actual es incorrecta.");
        }

        // 4. Hashear nueva y guardar
        $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
        $usuario->setHashContrasena($nuevoHash);

        if (!$this->usuarioDAO->actualizarAutenticacion($usuario)) {
            // Nota: Si por alguna razón falla la actualización
            throw new DataAccessException("No se pudo actualizar la contraseña en la base de datos.");
        }
    }
}
