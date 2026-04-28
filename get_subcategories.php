<?php
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$categoryId = (int) ($_GET['category_id'] ?? 0);
if ($categoryId <= 0) {
    echo json_encode(['success' => false, 'data' => []]);
    exit;
}

$subcategories = getSubcategoriesByCategory($conn, $categoryId);
echo json_encode(['success' => true, 'data' => $subcategories]);
