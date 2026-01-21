<?php
// index.php
require_once 'config/db.php';
require_once 'helpers/functions.php';

// Lấy từ khóa tìm kiếm
$keyword = trim($_GET['keyword'] ?? '');

// Query với search
if ($keyword === '') {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY id DESC");
} else {
    $stmt = $pdo->prepare(
        "SELECT * FROM categories 
         WHERE name LIKE :kw1 OR slug LIKE :kw2 
         ORDER BY id DESC"
    );
    $searchTerm = "%{$keyword}%";
    $stmt->execute([
        ':kw1' => $searchTerm,
        ':kw2' => $searchTerm
    ]);
}

$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Danh mục</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-folder"></i> Quản lý Danh mục</h2>
            <a href="create.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Thêm mới
            </a>
        </div>

        <?php displayFlash(); ?>

        <!-- Form tìm kiếm -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="index.php" class="row g-3">
                    <div class="col-md-10">
                        <input type="text" 
                               name="keyword" 
                               class="form-control" 
                               placeholder="Tìm kiếm theo tên hoặc slug..."
                               value="<?= e($keyword) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-search"></i> Tìm kiếm
                        </button>
                    </div>
                </form>
                <?php if ($keyword): ?>
                    <div class="mt-2">
                        <a href="index.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle"></i> Xóa bộ lọc
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bảng dữ liệu -->
        <div class="card">
            <div class="card-body">
                <?php if (count($categories) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="5%">ID</th>
                                    <th width="20%">Tên danh mục</th>
                                    <th width="20%">Slug</th>
                                    <th width="30%">Mô tả</th>
                                    <th width="10%">Trạng thái</th>
                                    <th width="15%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td><?= e($cat['id']) ?></td>
                                        <td><?= e($cat['name']) ?></td>
                                        <td><code><?= e($cat['slug']) ?></code></td>
                                        <td><?= e(mb_substr($cat['description'] ?? '', 0, 50)) ?>
                                            <?= mb_strlen($cat['description'] ?? '') > 50 ? '...' : '' ?>
                                        </td>
                                        <td>
                                            <?php if ($cat['status'] == 1): ?>
                                                <span class="badge bg-success">Hoạt động</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Tạm dừng</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="edit.php?id=<?= $cat['id'] ?>" 
                                               class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil"></i> Sửa
                                            </a>
                                            <a href="delete.php?id=<?= $cat['id'] ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?')">
                                                <i class="bi bi-trash"></i> Xóa
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted mt-2">Tổng số: <strong><?= count($categories) ?></strong> danh mục</p>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        <?= $keyword ? 'Không tìm thấy kết quả nào!' : 'Chưa có danh mục nào.' ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>