<?php
class AuthController
{
    private Usuario $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
    }

    public function login(): void
    {
        if (!empty($_SESSION['usuario_id'])) {
            header('Location: ' . url('dashboard'));
            exit;
        }

        $error     = null;
        $csrfToken = generateCsrfToken();
        $timeout   = !empty($_GET['timeout']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido. Recargue la página.';
            } else {
                $correo   = strtolower(trim($_POST['correo']   ?? ''));
                $password = $_POST['password'] ?? '';
                $_SESSION['login_attempts'] ??= 0;

                if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                    $error = 'Demasiados intentos fallidos. Espere unos minutos.';
                } elseif ($correo === '' || $password === '') {
                    $error = 'Correo y contraseña son requeridos.';
                } else {
                    $usuario = $this->usuarioModel->findByEmail($correo);

                    if ($usuario && password_verify($password, $usuario['password_hash'])) {
                        session_regenerate_id(true);
                        $roles = $this->usuarioModel->getRoles($usuario['id_usuario']);

                        $_SESSION['usuario_id']      = $usuario['id_usuario'];
                        $_SESSION['nombre']          = $usuario['nombre'];
                        $_SESSION['apellido']        = $usuario['apellido'];
                        $_SESSION['correo']          = $usuario['correo'];
                        $_SESSION['roles']           = $roles;
                        $_SESSION['login_time']      = time();
                        $_SESSION['id_sucursal']     = in_array('ADMIN', $roles, true) ? null : ($usuario['id_sucursal'] ?? null);
                        $_SESSION['sucursal_nombre'] = in_array('ADMIN', $roles, true) ? null : ($usuario['sucursal_nombre'] ?? null);

                        unset($_SESSION['login_attempts'], $_SESSION['csrf_token']);
                        appLog('info', 'Login exitoso');

                        header('Location: ' . url('dashboard'));
                        exit;
                    } else {
                        $_SESSION['login_attempts']++;
                        $restantes = MAX_LOGIN_ATTEMPTS - $_SESSION['login_attempts'];
                        $error     = 'Credenciales incorrectas.';
                        if ($restantes > 0) $error .= " Intentos restantes: {$restantes}.";
                        appLog('warning', "Login fallido: {$correo}");
                    }
                }
            }
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function logout(): void
    {
        appLog('info', 'Logout: ' . ($_SESSION['correo'] ?? '?'));
        session_unset();
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
        header('Location: ' . url('login'));
        exit;
    }
}
