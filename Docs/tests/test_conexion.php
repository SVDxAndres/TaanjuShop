<?php
// Mi script de prueba para la conexión

// 1. Es vital para el desarrollo: mostrar TODOS los errores
ini_set('display_errors', 1);
error_reporting(E_ALL);

/* 2. Carga manual de clases (Temporal)
 * Como aún no tenemos un 'autoloader' (que es lo moderno en MVC),
 * debemos incluir manualmente los archivos que vamos a usar.
 * El orden importa: primero las Excepciones, luego la Conexión.
 */
// Cambia esto en test_conexion.php si está en Docs/tests/

// Sube dos niveles (desde tests -> Docs -> TaanjuShop) y luego entra a Core
require_once __DIR__ . '/../../Core/Exceptions/DatabaseConnectionException.php';
require_once __DIR__ . '/../../Core/Conexion.php';

// El resto del script sigue igual...

// 3. Importamos las clases que usaremos (usando 'use')
use TaanjuShop\Core\Conexion;
use TaanjuShop\Core\Exceptions\DatabaseConnectionException;

echo "<h1>Prueba de Conexión TaanjuShop 🛍️</h1>";

try {
    echo "<p>Intentando obtener la instancia de la conexión...</p>";

    // 4. Primer intento de conexión (aquí se crea la instancia)
    $pdo = Conexion::getInstancia();

    echo "<p style='color:green; font-weight:bold;'>✅ ¡Conexión Exitosa!</p>";

    // 5. Prueba del Singleton:
    //    Volvemos a pedir la instancia.
    echo "<p>Intentando obtener la instancia por segunda vez...</p>";
    $pdo2 = Conexion::getInstancia();

    if ($pdo === $pdo2) {
        echo "<p style='color:green; font-weight:bold;'>✅ ¡Singleton confirmado!</p>";
        echo "<small>(Ambas variables apuntan a la misma conexión)</small>";
    } else {
        echo "<p style'color:red; font-weight:bold;'>❌ ¡Error de Singleton!</p>";
        echo "<small>(Se crearon dos conexiones diferentes)</small>";
    }

    // 6. Prueba de consulta simple
    $stmt = $pdo->query("SELECT 1 + 1 AS resultado");
    $resultado = $stmt->fetch();
    echo "<p>Resultado de 'SELECT 1+1': " . $resultado['resultado'] . "</p>";
} catch (DatabaseConnectionException $e) {
    // 7. Capturamos NUESTRA excepción específica
    echo "<h2 style='color:red;'>❌ ERROR DE CONEXIÓN CAPTURADO</h2>";
    echo "<p><strong>Mensaje:</strong> " . $e->getMessage() . "</p>";

    // Mostramos el error original de PDO, si existe
    if ($e->getPrevious()) {
        echo "<hr>";
        echo "<p><strong>Error Original (PDO):</strong> " . $e->getPrevious()->getMessage() . "</p>";
        echo "<p><strong>Código de Error (PDO):</strong> " . $e->getPrevious()->getCode() . "</p>";
    }
} catch (Exception $e) {
    // Capturamos cualquier otro error inesperado
    echo "<h2 style='color:orange;'>❌ ERROR INESPERADO</h2>";
    echo "<p><strong>Mensaje:</strong> " . $e->getMessage() . "</p>";
}
