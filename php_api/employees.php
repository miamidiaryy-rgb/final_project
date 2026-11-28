<?php
require_once "condb.php";

$uploadDir = __DIR__ . "/uploads/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

function handleImageUpload($fileKey, $uploadDir) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $originalName = basename($_FILES[$fileKey]['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException("รองรับเฉพาะไฟล์รูปภาพ (jpg, jpeg, png, gif, webp)");
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $newFileName = time() . "_" . $safeBase . "." . $ext;
    $targetPath = $uploadDir . $newFileName;

    if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $targetPath)) {
        throw new RuntimeException("ไม่สามารถอัปโหลดรูปภาพได้");
    }

    return $newFileName;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $stmt = $conn->prepare("SELECT emp_id, first_name, last_name, address, phone, image, username FROM employees ORDER BY emp_id ASC");
        $stmt->execute();
        $employees = $stmt->fetchAll();

        echo json_encode([
            "success" => true,
            "data" => $employees
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($method === 'POST') {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $data = strpos($contentType, 'application/json') !== false
            ? (json_decode(file_get_contents("php://input"), true) ?: [])
            : $_POST;

        $action = $data['action'] ?? 'create';

        if ($action === 'create') {
            $firstName = trim($data['first_name'] ?? '');
            $lastName  = trim($data['last_name'] ?? '');
            $address   = trim($data['address'] ?? '');
            $phone     = trim($data['phone'] ?? '');
            $username  = trim($data['username'] ?? '');
            $password  = trim($data['password'] ?? '');

            if ($firstName === '' || $lastName === '' || $address === '' || $phone === '') {
                http_response_code(400);
                echo json_encode([
                    "success" => false,
                    "message" => "กรุณากรอกข้อมูลให้ครบถ้วน (ชื่อ, นามสกุล, ที่อยู่, เบอร์โทรศัพท์)"
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            if ($username === '') {
                $username = 'emp_' . time();
            }
            if ($password === '') {
                $password = '1234';
            }

            $imageName = handleImageUpload('image', $uploadDir);

            $stmt = $conn->prepare(
                "INSERT INTO employees (first_name, last_name, address, phone, image, username, password)
                 VALUES (:first_name, :last_name, :address, :phone, :image, :username, :password)"
            );
            $stmt->execute([
                ':first_name' => $firstName,
                ':last_name'  => $lastName,
                ':address'    => $address,
                ':phone'      => $phone,
                ':image'      => $imageName,
                ':username'   => $username,
                ':password'   => $password,
            ]);

            echo json_encode([
                "success" => true,
                "message" => "เพิ่มข้อมูลพนักงานสำเร็จ",
                "emp_id"  => $conn->lastInsertId()
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if ($action === 'update') {
            $empId     = $data['emp_id'] ?? '';
            $firstName = trim($data['first_name'] ?? '');
            $lastName  = trim($data['last_name'] ?? '');
            $address   = trim($data['address'] ?? '');
            $phone     = trim($data['phone'] ?? '');
            $username  = trim($data['username'] ?? '');
            $password  = trim($data['password'] ?? '');

            if ($empId === '' || $firstName === '' || $lastName === '' || $address === '' || $phone === '') {
                http_response_code(400);
                echo json_encode([
                    "success" => false,
                    "message" => "กรุณากรอกข้อมูลให้ครบถ้วน"
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            $stmtCheck = $conn->prepare("SELECT image, username, password FROM employees WHERE emp_id = :emp_id");
            $stmtCheck->execute([':emp_id' => $empId]);
            $existing = $stmtCheck->fetch();

            if (!$existing) {
                http_response_code(404);
                echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลพนักงาน"], JSON_UNESCAPED_UNICODE);
                exit();
            }

            $newImage = handleImageUpload('image', $uploadDir);
            $finalImage = $newImage !== null ? $newImage : $existing['image'];
            $finalUsername = $username !== '' ? $username : $existing['username'];
            $finalPassword = $password !== '' ? $password : $existing['password'];

            $stmt = $conn->prepare(
                "UPDATE employees
                 SET first_name = :first_name,
                     last_name  = :last_name,
                     address    = :address,
                     phone      = :phone,
                     image      = :image,
                     username   = :username,
                     password   = :password
                 WHERE emp_id = :emp_id"
            );
            $stmt->execute([
                ':first_name' => $firstName,
                ':last_name'  => $lastName,
                ':address'    => $address,
                ':phone'      => $phone,
                ':image'      => $finalImage,
                ':username'   => $finalUsername,
                ':password'   => $finalPassword,
                ':emp_id'     => $empId,
            ]);

            echo json_encode([
                "success" => true,
                "message" => "แก้ไขข้อมูลพนักงานสำเร็จ"
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if ($action === 'delete') {
            $empId = $data['emp_id'] ?? '';
            if ($empId === '') {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "ไม่พบรหัสพนักงาน"], JSON_UNESCAPED_UNICODE);
                exit();
            }

            $stmt = $conn->prepare("DELETE FROM employees WHERE emp_id = :emp_id");
            $stmt->execute([':emp_id' => $empId]);

            echo json_encode([
                "success" => true,
                "message" => "ลบข้อมูลพนักงานสำเร็จ"
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid action"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
