<?php
// Core/Services/AuthService.php

declare(strict_types=1);

namespace TaanjuShop\Core\Services;

// Modelos y DAOs
use TaanjuShop\Models\Usuario;
use TaanjuShop\Models\PerfilUsuario;
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\RolDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\AuthException;
use TaanjuShop\Core\Exceptions\ValidationException;
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\EmailDuplicadoException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
// Librerías Externas
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use TaanjuShop\Core\Exceptions\EmailException;
use PHPMailer\PHPMailer\SMTP;
// Nativas
use DateTime;
use DateInterval;
use Exception;

/**
 * AuthService
 * Maneja la lógica de negocio para autenticación, registro y recuperación de cuentas.
 */
class AuthService
{
    private UsuarioDAO $usuarioDAO;
    private RolDAO $rolDAO;

    // Configuración SMTP (Idealmente vendría de un archivo de configuración/ENV)
    private const SMTP_HOST = 'smtp.gmail.com';
    private const SMTP_USER = 'andresjosuecruzmecola@gmail.com';
    private const SMTP_PASS = 'ppoh ruga ihfj armj'; // Tu contraseña de aplicación
    private const SMTP_PORT = 465;
    private const EMAIL_FROM = 'no-reply@taanjushop.com';
    private const EMAIL_NAME = 'TaanjuShop';

    public function __construct(UsuarioDAO $usuarioDAO, RolDAO $rolDAO)
    {
        $this->usuarioDAO = $usuarioDAO;
        $this->rolDAO = $rolDAO;
    }

    /**
     * Registra un nuevo usuario en el sistema.
     * * @param array $datos Datos validados del formulario (email, pass, nombre, etc.)
     * @return Usuario El usuario creado.
     * @throws ValidationException Si las contraseñas no coinciden o son débiles.
     * @throws DataAccessException | EmailDuplicadoException Si falla la persistencia.
     */
    public function registrarUsuario(array $datos): Usuario
    {
        // 1. Validaciones de Negocio
        if ($datos['contrasena'] !== $datos['confirmar_contrasena']) {
            throw new ValidationException("Las contraseñas no coinciden.");
        }
        if (strlen($datos['contrasena']) < 8) {
            throw new ValidationException("La contraseña debe tener al menos 8 caracteres.");
        }

        // 2. Obtener Rol por defecto
        $rolCliente = $this->rolDAO->buscarPorNombre('cliente');
        if (!$rolCliente) {
            throw new DataAccessException("Error crítico: El rol 'cliente' no existe en la base de datos.");
        }

        // 3. Hashear contraseña
        $hashContrasena = password_hash($datos['contrasena'], PASSWORD_DEFAULT);

        // 4. Crear Modelos
        $nuevoUsuario = Usuario::createNew(
            $datos['email'],
            $hashContrasena,
            $rolCliente
        );

        $nuevoPerfil = new PerfilUsuario(
            $nuevoUsuario,
            $datos['nombre'],
            $datos['apellidos'],
            $datos['telefono'] ?? null
        );

        // 5. Persistir (DAO maneja la transacción)
        // Lanza EmailDuplicadoException o DataAccessException
        $this->usuarioDAO->guardar($nuevoUsuario, $nuevoPerfil);

        return $nuevoUsuario;
    }

    /**
     * Verifica credenciales y retorna el usuario si son válidas.
     * * @param string $email
     * @param string $contrasena
     * @return Usuario
     * @throws AuthException Si las credenciales son inválidas.
     */
    public function autenticarUsuario(string $email, string $contrasena): Usuario
    {
        $usuario = $this->usuarioDAO->buscarPorEmail($email);

        if (!$usuario || !password_verify($contrasena, $usuario->getHashContrasena())) {
            throw new AuthException("Email o contraseña incorrectos.");
        }

        if (!$usuario->estaActivo()) {
            throw new AuthException("Tu cuenta está desactivada. Contacta al soporte.");
        }

        return $usuario;
    }

    /**
     * Inicia el proceso de recuperación de contraseña (Token + Email).
     * * @param string $email
     * @return void
     * @throws Exception Si falla el envío de correo (pero se maneja para no revelar usuarios).
     */
    public function iniciarSolicitudReseteo(string $email): void
    {
        $usuario = $this->usuarioDAO->buscarPorEmail($email);

        // Seguridad por oscuridad: Si el usuario no existe, no hacemos nada pero no lanzamos error
        // para no revelar qué correos están registrados.
        if ($usuario) {
            // 1. Generar Token seguro
            $token = bin2hex(random_bytes(32));

            // 2. Calcular expiración (1 hora)
            $expira = (new DateTime())->add(new DateInterval('PT1H'))->format('Y-m-d H:i:s');

            // 3. Guardar en BD
            $this->usuarioDAO->guardarTokenReseteo($usuario->getIdUsuario(), $token, $expira);

            // 4. Enviar Correo
            $this->enviarEmailReseteo($usuario->getEmail(), $token);
        }
    }

    /**
     * Valida si un token de reseteo es válido y no ha expirado.
     * * @param string $token
     * @return Usuario
     * @throws AuthException Si el token es inválido o expiró.
     */
    public function validarTokenReseteo(string $token): Usuario
    {
        if (empty($token)) {
            throw new AuthException("Token no proporcionado.");
        }

        $usuario = $this->usuarioDAO->buscarPorTokenReseteo($token);

        if (!$usuario) {
            throw new AuthException("El enlace de recuperación es inválido o ha expirado.");
        }

        return $usuario;
    }

    /**
     * Finaliza el reseteo actualizando la contraseña.
     * * @param string $token
     * @param string $contrasena
     * @param string $confirmacion
     * @return void
     * @throws ValidationException | AuthException
     */
    public function finalizarReseteoPassword(string $token, string $contrasena, string $confirmacion): void
    {
        // 1. Validar Inputs
        if ($contrasena !== $confirmacion) {
            throw new ValidationException("Las contraseñas no coinciden.");
        }
        if (strlen($contrasena) < 8) {
            throw new ValidationException("La contraseña debe tener al menos 8 caracteres.");
        }

        // 2. Validar Token y obtener Usuario
        $usuario = $this->validarTokenReseteo($token);

        // 3. Generar nuevo Hash
        $nuevoHash = password_hash($contrasena, PASSWORD_DEFAULT);

        // 4. Actualizar BD y limpiar token
        $exito = $this->usuarioDAO->actualizarContrasenaYLimpiarToken($usuario->getIdUsuario(), $nuevoHash);

        if (!$exito) {
            throw new AuthException("No se pudo actualizar la contraseña. Inténtalo de nuevo.");
        }
    }

    /**
     * Método privado para enviar correos (encapsula PHPMailer).
     */
    private function enviarEmailReseteo(string $emailDestino, string $token): void
    {
        $mail = new PHPMailer(true);

        try {
            // Configuración del Servidor
            $mail->isSMTP();
            $mail->Host       = self::SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = self::SMTP_USER;
            $mail->Password   = self::SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = self::SMTP_PORT;

            // Destinatarios
            $mail->setFrom(self::EMAIL_FROM, self::EMAIL_NAME);
            $mail->addAddress($emailDestino);

            // Contenido
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = 'Recupera tu contraseña de TaanjuShop';

            // Construir enlace (Usar constante de URL base si existe en config global)
            // Asumimos que BASE_URL está definida en index.php o config
            $baseUrl = defined('BASE_URL') ? BASE_URL : 'http://localhost/TaanjuShop/';
            $enlace = $baseUrl . 'auth/resetear-contrasena?token=' . $token;

            $mail->Body    = "
                <div style='font-family: sans-serif; color: #333;'>
                    <h1>¡Hola!</h1>
                    <p>Recibimos una solicitud para resetear tu contraseña en TaanjuShop.</p>
                    <p>Haz clic en el siguiente botón para continuar:</p>
                    <a href='{$enlace}' style='background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Resetear mi Contraseña</a>
                    <p><small>Si el botón no funciona, copia este enlace: {$enlace}</small></p>
                    <p>Si no solicitaste esto, puedes ignorar este correo.</p>
                </div>
            ";
            $mail->AltBody = "Para resetear tu contraseña, visita: {$enlace}";

            $mail->send();
        } catch (PHPMailerException $e) {
            // Logueamos el error pero no rompemos el flujo del usuario
            error_log("Error enviando email a {$emailDestino}: " . $mail->ErrorInfo);
            throw new EmailException("Error en el servicio de correo.");
        }
    }
}
