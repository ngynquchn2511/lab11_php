<?php
// create.php
require_once 'config/db.php';
require_once 'helpers/functions.php';

$errors = [];
$old = [
    'name' => '',
    'slug' => '',
    'description' => '',
    'status' => 1
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy dữ liệu
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 0;

    // Lưu lại dữ liệu để hiển thị khi lỗi
    $old = compact('name', 'slug', 'description', 'status');

    // Validate name
    if ($name === '') {
        $errors['name'] = 'Tên danh mục là bắt buộc.';
    } elseif (mb_strlen($name) < 3) {
        $errors['name'] = 'Tên danh mục phải có ít nhất 3 ký tự.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Tên danh mục không được vượt quá 100 ký tự.';
    }

    // Validate slug
    if ($slug === '') {
        $errors['slug'] = 'Slug là bắt buộc.';
    } elseif (!isValidSlug($slug)) {
        $errors['slug'] = 'Slug chỉ được chứa chữ thường (a-z), số (0-9) và dấu gạch ngang (-).';
    } elseif (isSlugExists($pdo, $slug)) {
        $errors['slug'] = 'Slug này đã tồn tại, vui lòng chọn slug khác.';
    }

    // Validate status
    if (!in_array($status, [0, 1])) {
        $errors['status'] = 'Trạng thái không hợp lệ.';
    }

    // Nếu không có lỗi -> Insert
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO categories (name, slug, description, status, created_at, updated_at) 
                 VALUES (:name, :slug, :description, :status, NOW(), NOW())"
            );
            
            $stmt->execute([
                ':name' => $name,
                ':slug' => $slug,
                ':description' => $description,
                ':status' => $status
            ]);

            setFlash('success', 'Thêm danh mục thành công!');
            redirect('index.php');
        } catch (PDOException $e) {
            $errors['general'] = 'Lỗi khi thêm danh mục: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm Danh mục</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-plus-circle"></i> Thêm Danh mục mới</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($errors['general'])): ?>
                            <div class="alert alert-danger">
                                <?= e($errors['general']) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="create.php">
                            <!-- Tên danh mục -->
                            <div class="mb-3">
                                <label for="name" class="form-label">
                                    Tên danh mục <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                       id="name" 
                                       name="name" 
                                       value="<?= e($old['name']) ?>"
                                       placeholder="Nhập tên danh mục">
                                <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback d-block">
                                        <?= e($errors['name']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Slug -->
                            <div class="mb-3">
                                <label for="slug" class="form-label">
                                    Slug <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control <?= isset($errors['slug']) ? 'is-invalid' : '' ?>" 
                                       id="slug" 
                                       name="slug" 
                                       value="<?= e($old['slug']) ?>"
                                       placeholder="vd: dien-thoai-di-dong">
                                <small class="text-muted">
                                    Chỉ sử dụng chữ thường (a-z), số (0-9) và dấu gạch ngang (-)
                                </small>
                                <?php if (isset($errors['slug'])): ?>
                                    <div class="invalid-feedback d-block">
                                        <?= e($errors['slug']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Mô tả -->
                            <div class="mb-3">
                                <label for="description" class="form-label">Mô tả</label>
                                <textarea class="form-control" 
                                          id="description" 
                                          name="description" 
                                          rows="3" 
                                          placeholder="Nhập mô tả về danh mục"><?= e($old['description']) ?></textarea>
                            </div>

                            <!-- Trạng thái -->
                            <div class="mb-3">
                                <label class="form-label">Trạng thái</label>
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="status" 
                                           id="status1" 
                                           value="1" 
                                           <?= $old['status'] == 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="status1">
                                        Hoạt động
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="status" 
                                           id="status0" 
                                           value="0" 
                                           <?= $old['status'] == 0 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="status0">
                                        Tạm dừng
                                    </label>
                                </div>
                                <?php if (isset($errors['status'])): ?>
                                    <div class="text-danger small">
                                        <?= e($errors['status']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Buttons -->
                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Quay lại
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Lưu
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>