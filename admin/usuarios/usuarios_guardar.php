<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Verificar rol
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Obtener datos del formulario
 $id = $_POST['id'] ?? null;
 $nombre = $_POST['nombre'] ?? '';
 $apellido = $_POST['apellido'] ?? '';
 $usuario = $_POST['usuario'] ?? '';
 $email = $_POST['email'] ?? '';
 $password = $_POST['password'] ?? null; // Puede ser nulo si no se quiere cambiar
 $rol_id = $_POST['rol_id'] ?? 2;
 $celular = $_POST['celular'] ?? '';
 $status = $_POST['status'] ?? 'Inactivo';

try {
    // Si se proporciona una contraseña, hashearla
    $hashed_password = null;
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    }

    if ($id) {
        // Actualizar usuario existente
        $sql = "UPDATE usuarios SET nombre = :nombre, apellido = :apellido, usuario = :usuario, email = :email, rol_id = :rol_id, celular = :celular, status = :status";
        $params = [
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':usuario' => $usuario,
            ':email' => $email,
            ':rol_id' => $rol_id,
            ':celular' => $celular,
            ':status' => $status,
            ':id' => $id
        ];

        // Agregar contraseña a la consulta si se proporcionó
        if ($hashed_password) {
            $sql .= ", password = :password";
            $params[':password'] = $hashed_password;
        }
        
        $sql .= " WHERE id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        $message = "Usuario actualizado correctamente";
    } else {
        // Crear nuevo usuario
        if (empty($password)) {
            echo json_encode(['success' => false, 'message' => 'La contraseña es obligatoria para nuevos usuarios']);
            exit();
        }
        
        $sql = "INSERT INTO usuarios (nombre, apellido, usuario, password, rol_id, email, celular, status) 
                VALUES (:nombre, :apellido, :usuario, :password, :rol_id, :email, :celular, :status)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':usuario' => $usuario,
            ':password' => $hashed_password,
            ':rol_id' => $rol_id,
            ':email' => $email,
            ':celular' => $celular,
            ':status' => $status
        ]);
        
        $message = "Usuario creado correctamente";
    }

    echo json_encode(['success' => true, 'message' => $message]);
} catch (PDOException $e) {
    // Verificar si es un error de duplicación (usuario o email único)
    if ($e->getCode() == 23000) {
        $message = "Error: El usuario o el email ya existen.";
    } else {
        $message = "Error en la base de datos: " . $e->getMessage();
    }
    echo json_encode(['success' => false, 'message' => $message]);
}
?>