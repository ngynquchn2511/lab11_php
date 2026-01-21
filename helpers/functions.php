<?php
// helpers/functions.php

// Bắt đầu session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escape output để chống XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect đến URL
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

/**
 * Get và xóa flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Hiển thị flash message HTML
 */
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $alertClass = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ];
        $class = $alertClass[$flash['type']] ?? 'alert-info';
        echo "<div class='alert {$class} alert-dismissible fade show' role='alert'>";
        echo e($flash['message']);
        echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>";
        echo "</div>";
    }
}

/**
 * Validate slug format
 */
function isValidSlug($slug) {
    return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
}

/**
 * Kiểm tra slug đã tồn tại chưa (unique)
 */
function isSlugExists($pdo, $slug, $excludeId = null) {
    if ($excludeId) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = :slug AND id != :id");
        $stmt->execute([':slug' => $slug, ':id' => $excludeId]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = :slug");
        $stmt->execute([':slug' => $slug]);
    }
    return $stmt->fetchColumn() > 0;
}