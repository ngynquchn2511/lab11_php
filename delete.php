<?php
// delete.php
require_once 'config/db.php';
require_once 'helpers/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setFlash('error', 'ID không hợp lệ!');
    redirect('index.php');
}

try {
    // Kiểm tra xem category có tồn tại không
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $category = $stmt->fetch();

    if (!$category) {
        setFlash('error', 'Không tìm thấy danh mục cần xóa!');
        redirect('index.php');
    }

    // Xóa category
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
    $stmt->execute([':id' => $id]);

    setFlash('success', "Đã xóa danh mục \"{$category['name']}\" thành công!");
} catch (PDOException $e) {
    setFlash('error', 'Lỗi khi xóa: ' . $e->getMessage());
}

redirect('index.php');