<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Configuración de la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$database = "sistema_usuarios";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de conexión: ' . $conn->connect_error]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// **SOLUCIÓN SIMPLE: Usar parámetro GET para el ID**
$id = null;
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
}

// Si no hay parámetro GET, intentar obtener de la ruta
if (!$id) {
    $path = $_SERVER['REQUEST_URI'];
    $base_path = dirname($_SERVER['SCRIPT_NAME']);
    $relative_path = str_replace($base_path, '', $path);
    $path_parts = explode('/', trim($relative_path, '/'));
    
    if (count($path_parts) >= 2 && is_numeric($path_parts[1])) {
        $id = intval($path_parts[1]);
    }
}

switch ($method) {
    case 'GET':
        if ($id) {
            // Obtener usuario específico
            $stmt = $conn->prepare("SELECT id, nombre, email, telefono, fecha_creacion FROM usuarios WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $usuario = $result->fetch_assoc();
                echo json_encode(['success' => true, 'data' => $usuario]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
            }
            $stmt->close();
        } else {
            // Obtener todos los usuarios
            $result = $conn->query("SELECT id, nombre, email, telefono, fecha_creacion FROM usuarios ORDER BY id DESC");
            $usuarios = [];
            
            while ($row = $result->fetch_assoc()) {
                $usuarios[] = $row;
            }
            
            echo json_encode(['success' => true, 'data' => $usuarios]);
        }
        break;
        
    case 'POST':
        // POST /api/usuarios - Crear usuario
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['nombre']) || !isset($input['email'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nombre y email son requeridos']);
            break;
        }
        
        $nombre = $conn->real_escape_string($input['nombre']);
        $email = $conn->real_escape_string($input['email']);
        $telefono = isset($input['telefono']) ? $conn->real_escape_string($input['telefono']) : '';
        
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, telefono) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nombre, $email, $telefono);
        
        if ($stmt->execute()) {
            $nuevo_id = $conn->insert_id;
            http_response_code(201);
            echo json_encode([
                'success' => true, 
                'message' => 'Usuario creado exitosamente',
                'id' => $nuevo_id
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Error al crear usuario: ' . $stmt->error]);
        }
        $stmt->close();
        break;
        
    case 'PUT':
        // PUT /api/usuarios/1 - Actualizar usuario
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de usuario requerido']);
            break;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $updates = [];
        $params = [];
        $types = '';
        
        if (isset($input['nombre'])) {
            $updates[] = "nombre = ?";
            $params[] = $conn->real_escape_string($input['nombre']);
            $types .= 's';
        }
        
        if (isset($input['email'])) {
            $updates[] = "email = ?";
            $params[] = $conn->real_escape_string($input['email']);
            $types .= 's';
        }
        
        if (isset($input['telefono'])) {
            $updates[] = "telefono = ?";
            $params[] = $conn->real_escape_string($input['telefono']);
            $types .= 's';
        }
        
        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No hay campos para actualizar']);
            break;
        }
        
        $params[] = $id;
        $types .= 'i';
        
        $sql = "UPDATE usuarios SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Usuario actualizado exitosamente']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Usuario no encontrado o sin cambios']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $stmt->error]);
        }
        $stmt->close();
        break;
        
    case 'DELETE':
        // DELETE /api/usuarios/1 - Eliminar usuario
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de usuario requerido']);
            break;
        }
        
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Usuario eliminado exitosamente']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Error al eliminar usuario']);
        }
        $stmt->close();
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        break;
}

$conn->close();
?>