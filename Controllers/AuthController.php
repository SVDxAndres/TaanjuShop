<?php
// Controllers/AuthController.php

declare(strict_types=1);

namespace TaanjuShop\Controllers;

use TaanjuShop\Core\AbstractController;
use TaanjuShop\Core\Services\AuthService;
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\RolDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\AuthException;
use TaanjuShop\Core\Exceptions\ValidationException;
use TaanjuShop\Core\Exceptions\EmailDuplicadoException;
use Exception;

/**
 * AuthController
 * Gestiona el flujo HTTP de autenticación delegando la lógica a AuthService.
 */
class AuthController extends AbstractController
{
    private AuthService $authService;

    public function __construct()
    {
        parent::__construct();

        // Inyección de Dependencias manual
        // (En un framework real, esto vendría del contenedor)
        $this->authService = new AuthService(new UsuarioDAO(), new RolDAO());

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // --- REGISTRO ---

    public function mostrarRegistro(): void
    {
        if (isset($_SESSION['usuario_id'])) {
            $this->redirect('/usuario/panel');
        }

        // Inyección de Assets Modular
        $this->addStyle('sections/auth/registro.css');

        $this->addScript('effects/auth-particles.js'); // Reusamos las partículas
        $this->addScript('sections/auth/registro.js'); // Lógica específica

        $this->render('auth/registro', ['titulo' => 'Crear Cuenta'], 'auth');
    }

    public function procesarRegistro(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/registro');
        }

        // Sanitización básica de entrada (el Servicio valida reglas de negocio)
        $datos = [
            'email' => filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL),
            'nombre' => trim($_POST['nombre'] ?? ''),
            'apellidos' => trim($_POST['apellidos'] ?? ''),
            'telefono' => trim($_POST['telefono'] ?? '') ?: null,
            'contrasena' => $_POST['contrasena'] ?? '',
            'confirmar_contrasena' => $_POST['confirmar_contrasena'] ?? ''
        ];

        // Validación básica de campos requeridos antes de llamar al servicio
        if (!$datos['email'] || empty($datos['nombre']) || empty($datos['apellidos'])) {
            $this->render('auth/registro', [
                'titulo' => 'Crear Cuenta',
                'errores' => ['general' => 'Por favor completa todos los campos obligatorios.'],
                'datosEnviados' => $_POST
            ]);
            return;
        }

        try {
            // Delegar al Servicio
            $this->authService->registrarUsuario($datos);

            $this->addFlashMessage('success', '¡Cuenta creada con éxito! Inicia sesión.');
            $this->redirect('/login');
        } catch (ValidationException | EmailDuplicadoException $e) {
            // Errores de usuario (contraseñas, email duplicado)
            $this->render('auth/registro', [
                'titulo' => 'Crear Cuenta',
                'errores' => ['general' => $e->getMessage()],
                'datosEnviados' => $_POST
            ]);
        } catch (Exception $e) {
            // Errores de sistema
            error_log("Error registro: " . $e->getMessage());
            $this->render('auth/registro', [
                'titulo' => 'Crear Cuenta',
                'errores' => ['general' => 'Error del sistema. Intenta más tarde.'],
                'datosEnviados' => $_POST
            ]);
        }
    }

    // --- LOGIN ---

    public function mostrarLogin(): void
    {
        if (isset($_SESSION['usuario_id'])) {
            $this->redirect('/usuario/panel');
        }

        // Inyectar el CSS específico de esta sección
        // CSS
        $this->addStyle('sections/auth/login.css');

        // JS
        $this->addScript('effects/auth-particles.js'); // El fondo bonito
        $this->addScript('sections/auth/login.js');    // La lógica de validación

        // Renderizar usando el layout 'auth' (no 'main')
        $this->render('auth/login', ['titulo' => 'Iniciar Sesión'], 'auth');
    }

    public function procesarLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/login');
        }

        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $contrasena = $_POST['contrasena'] ?? '';

        if (!$email || empty($contrasena)) {
            $this->render('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error' => 'Introduce email y contraseña.',
                'emailEnviado' => $_POST['email'] ?? ''
            ]);
            return;
        }

        try {
            // Delegar al Servicio
            $usuario = $this->authService->autenticarUsuario($email, $contrasena);

            // Gestión de Sesión (Responsabilidad del Controlador)
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $usuario->getIdUsuario();
            $_SESSION['usuario_email'] = $usuario->getEmail();
            $_SESSION['usuario_rol'] = $usuario->getRol()->getNombreRol();
            if ($usuario->getPerfil()) {
                $_SESSION['usuario_nombre'] = $usuario->getPerfil()->getNombre();
            }

            // Redirección inteligente (si intentó entrar a una URL protegida)
            $redirect = $_SESSION['redirect_url'] ?? '/usuario/panel';
            unset($_SESSION['redirect_url']);

            $this->redirect($redirect);
        } catch (AuthException $e) {
            // Fallo de autenticación (credenciales o inactivo)
            $this->render('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error' => $e->getMessage(),
                'emailEnviado' => $email
            ]);
        } catch (Exception $e) {
            error_log("Error login: " . $e->getMessage());
            $this->render('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error' => 'Error temporal del sistema.',
                'emailEnviado' => $email
            ]);
        }
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
        $this->redirect('/login');
    }

    // --- RECUPERACIÓN DE CONTRASEÑA ---

    public function mostrarOlvideContrasena(): void
    {
        // CSS compartido
        $this->addStyle('sections/auth/recuperar.css');

        // JS específico
        $this->addScript('effects/auth-particles.js');
        $this->addScript('sections/auth/olvide.js');

        $this->render('auth/olvide_contrasena', ['titulo' => 'Recuperar Contraseña'], 'auth');
    }

    public function procesarSolicitudReseteo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

        if ($email) {
            try {
                // El servicio maneja la lógica "silenciosa"
                $this->authService->iniciarSolicitudReseteo($email);
            } catch (Exception $e) {
                error_log("Error envío reseteo: " . $e->getMessage());
                // No mostramos el error al usuario, seguimos al mensaje de éxito
            }
        }

        // Siempre mostramos éxito por seguridad
        $this->addFlashMessage('success', 'Si el correo existe, recibirás las instrucciones.');
        $this->redirect('/auth/olvide-contrasena');
    }

    public function mostrarReseteoContrasena(): void
    {
        $token = $_GET['token'] ?? '';

        try {
            $this->authService->validarTokenReseteo($token);

            // CSS compartido
            $this->addStyle('sections/auth/recuperar.css');

            // JS específico (con validación de pass)
            $this->addScript('effects/auth-particles.js');
            $this->addScript('sections/auth/resetear.js');

            $this->render('auth/resetear_contrasena', [
                'titulo' => 'Nueva Contraseña',
                'token' => $token
            ], 'auth');
        } catch (AuthException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/login'); // Ajuste URL relativa
        }
    }

    public function procesarActualizacionContrasena(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/auth/login');
        }

        $token = $_POST['token'] ?? '';
        $pass = $_POST['contrasena'] ?? '';
        $confirm = $_POST['confirmar_contrasena'] ?? '';

        try {
            $this->authService->finalizarReseteoPassword($token, $pass, $confirm);

            $this->addFlashMessage('success', 'Contraseña actualizada. Inicia sesión.');
            $this->addFlashMessage('confeti', '¡Sí!', 'lanzar');
            $this->redirect('/login');
        } catch (ValidationException | AuthException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            // Volver al formulario con el token
            $this->redirect('/auth/resetear-contrasena?token=' . urlencode($token));
        } catch (Exception $e) {
            error_log("Error reset password: " . $e->getMessage());
            $this->addFlashMessage('error', 'Error del sistema.');
            $this->redirect('/auth/login');
        }
    }
}
