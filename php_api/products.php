<?php
require_once "condb.php";

try {
    $stmt = $conn->prepare("SELECT product_id, product_name, description, price, image, stock, created_at FROM products ORDER BY product_id ASC");
    $stmt->execute();
    $products = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "data" => $products
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to fetch products: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
