<?php
/**
 * admin/delete.php — Delete a menu item or category
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 *
 * Expected GET params:
 *   type=item     & id=<id>  -> deletes from menu_items (and its image in ../uploads/), redirects to items.php
 *   type=category & id=<id>  -> deletes from categories, redirects to categories.php
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

$type = $_GET['type'] ?? 'item';
$id   = intval($_GET['id'] ?? 0);

if ($type === 'category') {
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        }
    }
    header('Location: categories.php');
    exit;
}

if ($type === 'item') {
    if ($id > 0) {
        // Fetch image_path first so we can remove the uploaded file after deleting the row
        $image_path = '';
        $sel = $conn->prepare("SELECT image_path FROM menu_items WHERE id = ? LIMIT 1");
        if ($sel) {
            $sel->bind_param('i', $id);
            $sel->execute();
            $sel->bind_result($image_path);
            $sel->fetch();
            $sel->close();
        }

        $del = $conn->prepare("DELETE FROM menu_items WHERE id = ?");
        if ($del) {
            $del->bind_param('i', $id);
            if ($del->execute() && $del->affected_rows > 0 && !empty($image_path)) {
                $safe_name = basename((string) $image_path);
                $file_path = __DIR__ . '/../uploads/' . $safe_name;
                if ($safe_name !== '' && is_file($file_path)) {
                    @unlink($file_path);
                }
            }
            $del->close();
        }
    }
    header('Location: items.php');
    exit;
}

header('Location: items.php');
exit;
