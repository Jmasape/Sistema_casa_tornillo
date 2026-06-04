<?php
/**
 * Controlador de Perfil de Usuario
 * Todos los roles pueden acceder a su propio perfil.
 */
class PerfilController
{
    private Usuario $model;

    public function __construct()
    {
        $this->model = new Usuario();
    }

    public function index(): void
    {
        $usuario   = $this->model->findById((int)$_SESSION['usuario_id']);
        $errorDatos = null;
        $errorPass  = null;
        $flash      = getFlash();
        $csrfToken  = generateCsrfToken();
        require_once __DIR__ . '/../views/perfil/index.php';
    }

    public function actualizarDatos(): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            header('Location: ' . url('perfil'));
        }

        $id     = (int)$_SESSION['usuario_id'];
        $nombre  = trim($_POST['nombre']   ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $correo  = strtolower(trim($_POST['correo'] ?? ''));

        if ($nombre === '' || $apellido === '' || $correo === '') {
            flash('error', 'Nombre, apellido y correo son requeridos.');
            header('Location: ' . url('perfil'));
        }

        if ($this->model->emailExists($correo, $id)) {
            flash('error', 'El correo ya está registrado por otro usuario.');
            header('Location: ' . url('perfil'));
        }

        $this->model->update($id, [
            'nombre'   => $nombre,
            'apellido' => $apellido,
            'correo'   => $correo,
        ]);

        // Actualizar datos en sesión
        $_SESSION['nombre']   = $nombre;
        $_SESSION['apellido'] = $apellido;
        $_SESSION['correo']   = $correo;

        auditar('ACTUALIZAR_PERFIL', 'perfil', "Usuario #{$id}");
        flash('success', 'Datos actualizados correctamente.');
        header('Location: ' . url('perfil'));
    }

    public function cambiarPassword(): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            header('Location: ' . url('perfil'));
        }

        $id          = (int)$_SESSION['usuario_id'];
        $passActual  = $_POST['password_actual']   ?? '';
        $passNueva   = $_POST['password_nueva']    ?? '';
        $passConfirm = $_POST['password_confirmar'] ?? '';

        $usuario = $this->model->findById($id);

        if (!$usuario || !password_verify($passActual, $usuario['password_hash'])) {
            flash('error', 'La contraseña actual es incorrecta.');
            header('Location: ' . url('perfil'));
        }
        if (strlen($passNueva) < 8) {
            flash('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
            header('Location: ' . url('perfil'));
        }
        if ($passNueva !== $passConfirm) {
            flash('error', 'Las nuevas contraseñas no coinciden.');
            header('Location: ' . url('perfil'));
        }

        $hash = password_hash($passNueva, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->model->update($id, [
            'nombre'   => $usuario['nombre'],
            'apellido' => $usuario['apellido'],
            'correo'   => $usuario['correo'],
            'password' => $passNueva,
        ]);

        auditar('CAMBIAR_PASSWORD', 'perfil', "Usuario #{$id}");
        flash('success', 'Contraseña actualizada correctamente. Por seguridad, vuelva a iniciar sesión.');
        header('Location: ' . url('perfil'));
    }
}
