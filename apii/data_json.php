<?php
// data_json.php - REST API lengkap untuk data users dengan phone

// ===== KONFIGURASI DATABASE =====
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'data_api';

// Koneksi ke database
$conn = new mysqli($host, $username, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(['error' => 'Koneksi database gagal: ' . $conn->connect_error]));
}

// ===== SET HEADER =====
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// ===== AMBIL METHOD DAN ID =====
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

// ===== ROUTING =====
switch($method) {
    // ===== GET DATA =====
    case 'GET':
        if ($id) {
            // Ambil data berdasarkan ID
            $sql = "SELECT * FROM users WHERE id = $id";
            $result = $conn->query($sql);
            
            if ($result && $result->num_rows > 0) {
                $data = $result->fetch_assoc();
                $data['address'] = json_decode($data['address'], true);
                echo json_encode($data);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Data tidak ditemukan']);
            }
        } else {
            // ===== PERBAIKAN: TAMBAHKAN 'phone' DI SELECT =====
            $sql = "SELECT id, name, username, email, phone, address FROM users ORDER BY id";
            $result = $conn->query($sql);
            
            if (!$result) {
                http_response_code(500);
                echo json_encode(['error' => 'Query error: ' . $conn->error]);
                exit;
            }
            
            $users = [];
            while ($row = $result->fetch_assoc()) {
                $row['address'] = json_decode($row['address'], true);
                $users[] = $row;
            }
            
            echo json_encode($users);
        }
        break;

    // ===== CREATE DATA =====
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if ($input && isset($input['name']) && isset($input['username']) && isset($input['email']) && isset($input['address'])) {
            
            $name = $conn->real_escape_string($input['name']);
            $username = $conn->real_escape_string($input['username']);
            $email = $conn->real_escape_string($input['email']);
            // ===== PERBAIKAN: TAMBAHKAN PHONE =====
            $phone = isset($input['phone']) ? $conn->real_escape_string($input['phone']) : '';
            $address = json_encode($input['address']);
            
            // ===== PERBAIKAN: TAMBAHKAN PHONE DI INSERT =====
            $sql = "INSERT INTO users (name, username, email, phone, address) VALUES ('$name', '$username', '$email', '$phone', '$address')";
            
            if ($conn->query($sql)) {
                $newId = $conn->insert_id;
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'message' => 'Data berhasil ditambahkan',
                    'id' => $newId
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'error' => 'Gagal menambahkan data: ' . $conn->error
                ]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Data tidak lengkap']);
        }
        break;

    // ===== UPDATE DATA =====
    case 'PUT':
        if ($id) {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if ($input && isset($input['name']) && isset($input['username']) && isset($input['email']) && isset($input['address'])) {
                
                $name = $conn->real_escape_string($input['name']);
                $username = $conn->real_escape_string($input['username']);
                $email = $conn->real_escape_string($input['email']);
                // ===== PERBAIKAN: TAMBAHKAN PHONE =====
                $phone = isset($input['phone']) ? $conn->real_escape_string($input['phone']) : '';
                $address = json_encode($input['address']);
                
                // ===== PERBAIKAN: TAMBAHKAN PHONE DI UPDATE =====
                $sql = "UPDATE users SET 
                        name = '$name',
                        username = '$username',
                        email = '$email',
                        phone = '$phone',
                        address = '$address'
                        WHERE id = $id";
                
                if ($conn->query($sql)) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Data berhasil diupdate'
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode([
                        'success' => false,
                        'error' => 'Gagal update data: ' . $conn->error
                    ]);
                }
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Data tidak lengkap']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID tidak ditemukan']);
        }
        break;

    // ===== DELETE DATA =====
    case 'DELETE':
        if ($id) {
            $sql = "DELETE FROM users WHERE id = $id";
            
            if ($conn->query($sql)) {
                if ($conn->affected_rows > 0) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Data berhasil dihapus'
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'error' => 'Data dengan ID tersebut tidak ditemukan'
                    ]);
                }
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'error' => 'Gagal hapus data: ' . $conn->error
                ]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID tidak ditemukan']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method tidak diizinkan']);
        break;
}

$conn->close();
?>