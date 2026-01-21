<?php
// edit.php
require_once 'config/db.php';
require_once 'helpers/functions.php';

$errors = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setFlash('error', 'ID không hợp lệ!');
    redirect('index.php');
}

// Lấy thông tin category hiện tại
try {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $category = $stmt->fetch();

    if (!$category) {
        setFlash('error', 'Không tìm thấy danh mục!');
        redirect('index.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Lỗi truy vấn: ' . $e->getMessage());
    redirect('index.php');
}

// Xử lý POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 0;

    // Cập nhật $category để giữ lại dữ liệu khi lỗi
    $category['name'] = $name;
    $category['slug'] = $slug;
    $category['description'] = $description;
    $category['status'] = $status;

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
    } elseif (isSlugExists($pdo, $slug, $id)) {
        $errors['slug'] = 'Slug này đã tồn tại, vui lòng chọn slug khác.';
    }

    // Validate status
    if (!in_array($status, [0, 1])) {
        $errors['status'] = 'Trạng thái không hợp lệ.';
    }

    // Nếu không có lỗi -> Update
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE categories 
                 SET name = :name, slug = :slug, description = :description, 
                     status = :status, updated_at = NOW() 
                 WHERE id = :id"
            );
            
            $stmt->execute([
                ':name' => $name,
                ':slug' => $slug,
                ':description' => $description,
                ':status' => $status,
                ':id' => $id
            ]);

            setFlash('success', 'Cập nhật danh mục thành công!');
            redirect('index.php');
        } catch (PDOException $e) {
            $errors['general'] = 'Lỗi khi cập nhật: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa Danh mục</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h4 class="mb-0"><i class="bi bi-pencil"></i> Sửa Danh mục #<?= e($id) ?></h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($errors['general'])): ?>
                            <div class="alert alert-danger">
                                <?= e($errors['general']) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="edit.php?id=<?= $id ?>">
                            <!-- Tên danh mục -->
                            <div class="mb-3">
                                <label for="name" class="form-label">
                                    Tên danh mục <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                       id="name" 
                                       name="name" 
                                       value="<?= e($category['name']) ?>">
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
                                       value="<?= e($category['slug']) ?>">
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
                                          rows="3"><?= e($category['description']) ?></textarea>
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
                                           <?= $category['status'] == 1 ? 'checked' : '' ?>>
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
                                           <?= $category['status'] == 0 ? 'checked' : '' ?>>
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

                            <!-- Thông tin timestamp -->
                            <div class="alert alert-info">
                                <small>
                                    <strong>Tạo lúc:</strong> <?= e($category['created_at']) ?><br>
                                    <strong>Cập nhật:</strong> <?= e($category['updated_at']) ?>
                                </small>
                            </div>

                            <!-- Buttons -->
                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Quay lại
                                </a>
                                <button type="submit" class="btn btn-warning">
                                    <i class="bi bi-save"></i> Cập nhật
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