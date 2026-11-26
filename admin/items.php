<?php
/**
 * admin/items.php — Manage menu items (list + add + edit)
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 *
 * Form names (for backend integration):
 *   name="item_id"       hidden, int  — present only in Edit mode
 *   name="category_id"  select, int
 *   name="title"         text,   string
 *   name="description"  textarea, string
 *   name="price"         number, float
 *   name="image"         file  — new upload; omit to keep existing
 *   name="existing_image" hidden, string — current filename carried through edit
 *   name="is_available"  checkbox, value="1" — absent = 0
 */

require_once __DIR__ . '/../includes/auth_check.php'; // session guard
require_once __DIR__ . '/../config/db.php';           // $conn

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

$upload_dir         = __DIR__ . '/../uploads/';
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

/* ----------------------------------------------------------------
 * FLASH MESSAGE (supports POST-Redirect-GET ?msg= and in-page errors)
 * ---------------------------------------------------------------- */
$flash = null;

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $flash = ['type' => 'success', 'msg' => 'Menu item added successfully.'];
    } elseif ($_GET['msg'] === 'updated') {
        $flash = ['type' => 'success', 'msg' => 'Menu item updated successfully.'];
    } elseif ($_GET['msg'] === 'deleted') {
        $flash = ['type' => 'success', 'msg' => 'Menu item deleted successfully.'];
    } elseif ($_GET['msg'] === 'error') {
        $flash = ['type' => 'error', 'msg' => 'Could not complete that menu item action.'];
    }
}

/* ----------------------------------------------------------------
 * EDIT MODE — pre-load item into the form via ?edit=<id>
 * ---------------------------------------------------------------- */
$edit_id   = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit_item = [
    'title'        => '',
    'category_id'  => 0,
    'description'  => '',
    'price'        => '',
    'image_path'   => '',
    'is_available' => 1,
];

if ($edit_id > 0) {
    $edt = $conn->prepare(
        'SELECT id, category_id, title, description, price, image_path, is_available
         FROM menu_items
         WHERE id = ?
         LIMIT 1'
    );
    if ($edt) {
        $edt->bind_param('i', $edit_id);
        $edt->execute();
        $result = $edt->get_result();
        $row    = $result->fetch_assoc();
        $edt->close();

        if ($row) {
            $edit_item = [
                'title'        => $row['title'],
                'category_id'  => (int) $row['category_id'],
                'description'  => $row['description'] ?? '',
                'price'        => $row['price'],
                'image_path'   => $row['image_path'] ?? '',
                'is_available' => (int) $row['is_available'],
            ];
        } else {
            $edit_id = 0;
            $flash   = ['type' => 'error', 'msg' => 'Menu item not found.'];
        }
    }
}

/* ----------------------------------------------------------------
 * HANDLE POST — Add or Edit a menu item (POST-Redirect-GET)
 * ---------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $item_id      = isset($_POST['item_id'])     ? (int) $_POST['item_id']     : 0;
    $category_id  = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
    $title        = trim($_POST['title']        ?? '');
    $description  = trim($_POST['description']  ?? '');
    $price_input  = trim($_POST['price']        ?? '');
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $existing_img = basename(trim($_POST['existing_image'] ?? ''));

    // Preserve submitted values if validation fails
    $edit_id   = $item_id;
    $edit_item = [
        'title'        => $title,
        'category_id'  => $category_id,
        'description'  => $description,
        'price'        => $price_input,
        'image_path'   => $existing_img,
        'is_available' => $is_available,
    ];

    $error_msg = '';
    if ($category_id <= 0) {
        $error_msg = 'Please select a valid category.';
    } elseif ($title === '') {
        $error_msg = 'Dish title is required.';
    } elseif (strlen($title) > 150) {
        $error_msg = 'Dish title must be 150 characters or fewer.';
    } elseif ($price_input === '' || !is_numeric($price_input) || (float) $price_input <= 0) {
        $error_msg = 'Please enter a valid price greater than ₹0.';
    }

    $price             = round((float) $price_input, 2);
    $new_filename      = $existing_img;
    $uploaded_new_file = false;

    if ($error_msg === '' && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error_msg = 'Image upload failed (error code ' . (int) $_FILES['image']['error'] . ').';
        } else {
            $original_name = $_FILES['image']['name'];
            $tmp_name      = $_FILES['image']['tmp_name'];
            $ext           = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_extensions, true)) {
                $error_msg = 'Invalid image type. Only JPG, JPEG, PNG, GIF, and WEBP files are allowed.';
            } else {
                $detected_mime = '';
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo) {
                        $detected_mime = (string) finfo_file($finfo, $tmp_name);
                        finfo_close($finfo);
                    }
                } elseif (function_exists('getimagesize')) {
                    $img_info      = @getimagesize($tmp_name);
                    $detected_mime = $img_info['mime'] ?? '';
                }

                if ($detected_mime !== '' && !in_array($detected_mime, $allowed_mime_types, true)) {
                    $error_msg = 'Uploaded file is not a valid JPG, PNG, GIF, or WEBP image.';
                } else {
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    $new_filename = 'dish_' . uniqid('', true) . '.' . $ext;
                    $destination  = $upload_dir . $new_filename;

                    if (move_uploaded_file($tmp_name, $destination)) {
                        $uploaded_new_file = true;
                    } else {
                        $error_msg = 'Could not save the uploaded image to the uploads folder.';
                    }
                }
            }
        }
    }

    if ($error_msg === '') {
        $image_db_value = ($new_filename !== '') ? $new_filename : '';

        try {
            if ($item_id > 0) {
                $upd = $conn->prepare(
                    'UPDATE menu_items
                     SET category_id = ?, title = ?, description = ?, price = ?, image_path = ?, is_available = ?
                     WHERE id = ?'
                );
                $upd->bind_param(
                    'issdsii',
                    $category_id,
                    $title,
                    $description,
                    $price,
                    $image_db_value,
                    $is_available,
                    $item_id
                );
                $upd->execute();
                $upd->close();

                // Delete old image file if a replacement was uploaded
                if ($uploaded_new_file && $existing_img !== '' && $existing_img !== $new_filename) {
                    $old_file = $upload_dir . $existing_img;
                    if (is_file($old_file)) {
                        unlink($old_file);
                    }
                }

                header('Location: items.php?msg=updated');
                exit;
            } else {
                $ins = $conn->prepare(
                    'INSERT INTO menu_items (category_id, title, description, price, image_path, is_available)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $ins->bind_param(
                    'issdsi',
                    $category_id,
                    $title,
                    $description,
                    $price,
                    $image_db_value,
                    $is_available
                );
                $ins->execute();
                $ins->close();

                header('Location: items.php?msg=added');
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            if ($uploaded_new_file && $new_filename !== '' && is_file($upload_dir . $new_filename)) {
                unlink($upload_dir . $new_filename);
            }
            $flash = ['type' => 'error', 'msg' => 'Database error: ' . $e->getMessage()];
        }
    } else {
        $flash = ['type' => 'error', 'msg' => $error_msg];
    }
}

/* ----------------------------------------------------------------
 * FETCH CATEGORIES — for the form dropdown
 * ---------------------------------------------------------------- */
$categories = [];
$cat_stmt   = $conn->prepare("SELECT id, name FROM categories ORDER BY name ASC");
if ($cat_stmt) {
    $cat_stmt->execute();
    $cat_result = $cat_stmt->get_result();
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
    $cat_stmt->close();
}

/* ----------------------------------------------------------------
 * FETCH ALL MENU ITEMS (JOIN categories) — for the table
 * ---------------------------------------------------------------- */
$items    = [];
$itm_stmt = $conn->prepare(
    "SELECT m.id, m.title, m.price, m.image_path, m.is_available,
            c.name AS category_name
     FROM   menu_items m
     LEFT JOIN categories c ON c.id = m.category_id
     ORDER  BY c.name ASC, m.title ASC"
);
if ($itm_stmt) {
    $itm_stmt->execute();
    $itm_result = $itm_stmt->get_result();
    while ($row = $itm_result->fetch_assoc()) {
        $items[] = $row;
    }
    $itm_stmt->close();
}

$current_page = basename(__FILE__);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Items — Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* ── Admin nav (shared) ── */
        .admin-nav {
            background-color: var(--color-background-dark);
            border-bottom: 3px solid var(--color-primary);
            position: sticky; top: 0; z-index: 100;
        }
        .admin-nav__inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--sp-4);
            max-width: 1400px;
            margin-inline: auto;
            padding: 0 var(--sp-8);
            height: 60px;
        }
        .admin-nav__brand {
            font-size: var(--text-h3);
            font-weight: 700;
            color: var(--color-accent);
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .admin-nav__links {
            display: flex;
            align-items: center;
            gap: var(--sp-1);
            flex-wrap: wrap;
        }
        .admin-nav__link {
            font-family: var(--font-family);
            font-size: var(--text-small);
            font-weight: 400;
            color: var(--color-text-inverse);
            text-decoration: none;
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            min-height: 36px;
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
            transition:
                background-color var(--dur-fast) var(--ease-linear),
                color            var(--dur-fast) var(--ease-linear);
        }
        .admin-nav__link:hover      { background-color: rgba(255,255,255,0.10); color: var(--color-accent); }
        .admin-nav__link.active     { background-color: var(--color-primary); color: var(--color-text-inverse); }
        .admin-nav__link--external  { border: 1px solid rgba(255,255,255,0.20); }
        .admin-nav__link--logout    { color: #f88; }
        .admin-nav__link--logout:hover { background-color: rgba(219,0,7,0.20); color: #ff9999; }
        .admin-nav__user {
            font-size: var(--text-caption);
            color: var(--color-text-muted);
            white-space: nowrap;
            padding-left: var(--sp-4);
            border-left: 1px solid rgba(255,255,255,0.15);
        }

        /* ── Page body ── */
        .admin-body {
            background-color: var(--color-surface);
            min-height: calc(100vh - 60px);
            padding: var(--sp-8);
        }
        .admin-body__inner { max-width: 1300px; margin-inline: auto; }

        /* ── Two-column: form | table ── */
        .items-layout {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: var(--sp-6);
            align-items: start;
        }

        /* ── Form panel ── */
        .form-panel {
            background-color: var(--color-background);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-card);
            padding: var(--sp-6) var(--sp-8);
            position: sticky;
            top: calc(60px + var(--sp-4));
        }
        .form-panel--edit { border-top: 4px solid var(--color-accent); }

        .form-panel__title {
            font-size: var(--text-h3);
            font-weight: 700;
            margin-bottom: var(--sp-5);
            padding-bottom: var(--sp-4);
            border-bottom: 1px solid var(--color-border);
        }
        .edit-notice {
            background-color: #fffbea;
            border: 1px solid var(--color-accent);
            border-radius: var(--radius-sm);
            padding: var(--sp-3) var(--sp-4);
            font-size: var(--text-small);
            color: #7a5c00;
            margin-bottom: var(--sp-4);
            display: flex;
            align-items: center;
            gap: var(--sp-2);
        }
        .form-actions {
            display: flex;
            gap: var(--sp-3);
            align-items: center;
            margin-top: var(--sp-5);
            padding-top: var(--sp-5);
            border-top: 1px solid var(--color-border);
            flex-wrap: wrap;
        }

        /* ── Checkbox row ── */
        .checkbox-row {
            display: flex;
            align-items: center;
            gap: var(--sp-3);
            padding: var(--sp-3) 0;
        }
        .checkbox-row input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: var(--color-primary);
            cursor: pointer;
            flex-shrink: 0;
        }
        .checkbox-row label {
            font-size: var(--text-body);
            color: var(--color-text-primary);
            cursor: pointer;
            line-height: 1.4;
        }

        /* ── Current image preview ── */
        .current-img-wrap {
            margin-top: var(--sp-3);
            display: flex;
            align-items: center;
            gap: var(--sp-3);
        }
        .current-img-thumb {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            border: 1px solid var(--color-border);
            display: block;
        }
        .current-img-label {
            font-size: var(--text-caption);
            color: var(--color-text-muted);
            line-height: 1.4;
        }

        /* ── File input styled area ── */
        .file-input-wrap {
            position: relative;
        }
        .file-input-wrap input[type="file"] {
            font-family: var(--font-family);
            font-size: var(--text-small);
            color: var(--color-text-primary);
            background-color: var(--color-background);
            border: 1px dashed var(--color-border);
            border-radius: var(--radius-sm);
            padding: 10px 16px;
            width: 100%;
            cursor: pointer;
            transition: border-color var(--dur-fast) var(--ease-linear);
        }
        .file-input-wrap input[type="file"]:hover {
            border-color: var(--color-primary);
        }
        .file-input-wrap input[type="file"]:focus {
            outline: 2px solid var(--color-primary);
            outline-offset: 2px;
        }

        /* ── Table panel ── */
        .table-panel {
            background-color: var(--color-background);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-card);
            min-width: 0;
            overflow: hidden;
        }
        .table-panel__header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--sp-4);
            padding: var(--sp-5) var(--sp-6);
            border-bottom: 1px solid var(--color-border);
        }
        .table-panel__title {
            font-size: var(--text-h3);
            font-weight: 700;
            color: var(--color-text-primary);
        }
        .table-panel__count {
            font-size: var(--text-caption);
            background-color: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-full);
            padding: 2px 10px;
        }

        /* ── Table thumbnail + placeholder ── */
        .table-thumb-wrap {
            width: 60px;
            height: 45px;
            border-radius: var(--radius-sm);
            overflow: hidden;
            background-color: var(--color-surface);
            border: 1px solid var(--color-border);
            flex-shrink: 0;
        }
        .table-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .table-thumb-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: var(--color-text-muted);
            text-align: center;
            line-height: 1.2;
        }

        /* ── Availability badge override sizes ── */
        .badge-avail {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: var(--radius-full);
            white-space: nowrap;
        }
        .badge-avail--yes { background-color: #e6f4ea; color: #1e7e34; border: 1px solid #c3e6cb; }
        .badge-avail--no  { background-color: var(--color-disabled-bg); color: var(--color-disabled-text); border: 1px solid var(--color-border); }

        /* Editing row highlight */
        .data-table tbody tr.active-row { background-color: #fffbea; }
        .data-table tbody tr.active-row td { border-bottom-color: var(--color-accent); }

        /* Empty state */
        .table-empty {
            padding: var(--sp-24) var(--sp-6);
            text-align: center;
            color: var(--color-text-muted);
            font-size: var(--text-small);
        }

        /* ── Responsive ── */
        @media (max-width: 1100px) {
            .items-layout { grid-template-columns: 360px 1fr; }
        }
        @media (max-width: 900px) {
            .items-layout { grid-template-columns: 1fr; }
            .form-panel   { position: static; }
        }
        @media (max-width: 767px) {
            .admin-nav__inner {
                padding: 0 var(--sp-4);
                flex-wrap: wrap;
                height: auto;
                padding-block: var(--sp-3);
                gap: var(--sp-2);
            }
            .admin-nav__link  { font-size: var(--text-caption); padding: 6px 10px; }
            .admin-nav__user  { display: none; }
            .admin-body { padding: var(--sp-4); }
            .form-panel { padding: var(--sp-5); }
            .table-panel__header { padding: var(--sp-4); }
        }
    </style>
</head>
<body>

<!-- ============================================================
     ADMIN TOP NAVIGATION BAR
     ============================================================ -->
<header class="admin-nav" role="banner">
    <div class="admin-nav__inner">

        <a href="dashboard.php" class="admin-nav__brand">🍽 Admin Panel</a>

        <nav class="admin-nav__links" role="navigation" aria-label="Admin navigation">
            <a href="dashboard.php"
               class="admin-nav__link<?= $current_page === 'dashboard.php' ? ' active' : '' ?>"
               <?= $current_page === 'dashboard.php' ? 'aria-current="page"' : '' ?>>
                Dashboard
            </a>
            <a href="categories.php"
               class="admin-nav__link<?= $current_page === 'categories.php' ? ' active' : '' ?>"
               <?= $current_page === 'categories.php' ? 'aria-current="page"' : '' ?>>
                Categories
            </a>
            <a href="items.php"
               class="admin-nav__link<?= $current_page === 'items.php' ? ' active' : '' ?>"
               <?= $current_page === 'items.php' ? 'aria-current="page"' : '' ?>>
                Menu Items
            </a>
            <a href="../index.php"
               class="admin-nav__link admin-nav__link--external"
               target="_blank" rel="noopener noreferrer">
                View Public Site ↗
            </a>
            <a href="logout.php" class="admin-nav__link admin-nav__link--logout">
                Logout
            </a>
        </nav>

        <span class="admin-nav__user">
            👤 <?= $h((string) ($_SESSION['admin_username'] ?? 'Admin')) ?>
        </span>

    </div>
</header>


<!-- ============================================================
     MAIN CONTENT
     ============================================================ -->
<main class="admin-body" id="main-content" role="main">
    <div class="admin-body__inner">

        <!-- Page heading -->
        <div class="page-header">
            <div>
                <h1 class="page-header__title">Menu Items</h1>
                <p class="page-header__sub">
                    Add dishes, upload photos, set prices, and control availability.
                </p>
            </div>
        </div>

        <!-- Flash message -->
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"
                 role="alert" aria-live="polite">
                <?= $flash['type'] === 'success' ? '✅' : '❌' ?>
                <?= $h($flash['msg']) ?>
            </div>
        <?php endif; ?>

        <div class="items-layout">

            <!-- ════════════════════════════════════════════════
                 LEFT — ADD / EDIT FORM
                 ════════════════════════════════════════════════ -->
            <section
                class="form-panel<?= $edit_id > 0 ? ' form-panel--edit' : '' ?>"
                aria-labelledby="form-title"
            >
                <h2 class="form-panel__title" id="form-title">
                    <?= $edit_id > 0 ? '✏️ Edit Dish' : '➕ Add Dish' ?>
                </h2>

                <?php if ($edit_id > 0): ?>
                    <div class="edit-notice" role="note">
                        ✏️ Editing <strong><?= $h($edit_item['title']) ?></strong>.
                        <a href="items.php"
                           style="margin-left:auto; color:var(--color-primary); font-size:var(--text-small);">
                            Cancel
                        </a>
                    </div>
                <?php endif; ?>

                <form
                    method="POST"
                    action="items.php"
                    enctype="multipart/form-data"
                    novalidate
                    aria-label="<?= $edit_id > 0 ? 'Edit dish form' : 'Add dish form' ?>"
                >
                    <?php if ($edit_id > 0): ?>
                        <!-- Signals UPDATE path to backend -->
                        <input type="hidden" name="item_id" value="<?= $edit_id ?>">
                        <!-- Carries current image so it isn't wiped if no new upload -->
                        <input type="hidden" name="existing_image"
                               value="<?= $h($edit_item['image_path']) ?>">
                    <?php endif; ?>

                    <!-- Title -->
                    <div class="form-group">
                        <label class="form-label" for="item-title">
                            Dish Title <span style="color:var(--color-primary)">*</span>
                        </label>
                        <input
                            id="item-title"
                            class="form-control"
                            type="text"
                            name="title"
                            value="<?= $h($edit_item['title']) ?>"
                            placeholder="e.g. Paneer Tikka, Veg Biryani…"
                            maxlength="150"
                            required
                            autocomplete="off"
                            aria-required="true"
                        >
                    </div>

                    <!-- Category -->
                    <div class="form-group">
                        <label class="form-label" for="item-category">
                            Category <span style="color:var(--color-primary)">*</span>
                        </label>
                        <select
                            id="item-category"
                            class="form-control"
                            name="category_id"
                            required
                            aria-required="true"
                        >
                            <option value="0" disabled
                                <?= (int) $edit_item['category_id'] === 0 ? 'selected' : '' ?>>
                                — Select a category —
                            </option>
                            <?php foreach ($categories as $cat): ?>
                                <option
                                    value="<?= (int) $cat['id'] ?>"
                                    <?= (int) $edit_item['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>
                                >
                                    <?= $h($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($categories)): ?>
                            <span class="text-caption" style="color:var(--color-primary);">
                                ⚠️ No categories yet.
                                <a href="categories.php">Add one first.</a>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label class="form-label" for="item-desc">Description</label>
                        <textarea
                            id="item-desc"
                            class="form-control"
                            name="description"
                            rows="3"
                            placeholder="Short description of the dish…"
                            maxlength="500"
                            aria-describedby="desc-hint"
                        ><?= $h($edit_item['description']) ?></textarea>
                        <span id="desc-hint" class="text-caption text-muted">
                            Max 500 characters. Shown on the public menu card.
                        </span>
                    </div>

                    <!-- Price -->
                    <div class="form-group">
                        <label class="form-label" for="item-price">
                            Price (₹) <span style="color:var(--color-primary)">*</span>
                        </label>
                        <input
                            id="item-price"
                            class="form-control"
                            type="number"
                            name="price"
                            value="<?= $edit_item['price'] !== '' ? $h(number_format((float) $edit_item['price'], 2, '.', '')) : '' ?>"
                            placeholder="0.00"
                            min="0.01"
                            step="0.01"
                            required
                            aria-required="true"
                        >
                    </div>

                    <!-- Dish Photo -->
                    <div class="form-group">
                        <label class="form-label" for="item-image">
                            Dish Photo<?= $edit_id > 0 ? ' (leave blank to keep current)' : '' ?>
                        </label>

                        <!-- Show current image preview in edit mode -->
                        <?php if ($edit_id > 0 && !empty($edit_item['image_path'])): ?>
                            <div class="current-img-wrap">
                                <img
                                    class="current-img-thumb"
                                    src="../uploads/<?= $h($edit_item['image_path']) ?>"
                                    alt="Current photo for <?= $h($edit_item['title']) ?>"
                                >
                                <span class="current-img-label">
                                    Current image<br>
                                    <span style="color:var(--color-text-muted);">
                                        <?= $h($edit_item['image_path']) ?>
                                    </span>
                                </span>
                            </div>
                        <?php endif; ?>

                        <div class="file-input-wrap" style="margin-top:<?= ($edit_id > 0 && !empty($edit_item['image_path'])) ? 'var(--sp-3)' : '0' ?>;">
                            <input
                                id="item-image"
                                type="file"
                                name="image"
                                accept="image/jpeg,image/png,image/gif,image/webp"
                                aria-describedby="image-hint"
                            >
                        </div>
                        <span id="image-hint" class="text-caption text-muted">
                            JPEG, PNG, GIF, or WebP. Stored in <code>uploads/</code>.
                        </span>
                    </div>

                    <!-- Availability -->
                    <div class="form-group">
                        <div class="checkbox-row">
                            <input
                                id="item-available"
                                type="checkbox"
                                name="is_available"
                                value="1"
                                <?= (int) $edit_item['is_available'] === 1 || $edit_id === 0 ? 'checked' : '' ?>
                            >
                            <label for="item-available">
                                Available on public menu
                                <span class="text-caption text-muted" style="display:block;">
                                    Uncheck to hide this dish from customers.
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?= $edit_id > 0 ? '💾 Save Changes' : '➕ Add Dish' ?>
                        </button>

                        <?php if ($edit_id > 0): ?>
                            <a href="items.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="reset" class="btn btn-secondary">Clear</button>
                        <?php endif; ?>
                    </div>

                </form>
            </section>


            <!-- ════════════════════════════════════════════════
                 RIGHT — MENU ITEMS TABLE
                 ════════════════════════════════════════════════ -->
            <section class="table-panel" aria-labelledby="table-title">

                <div class="table-panel__header">
                    <h2 class="table-panel__title" id="table-title">All Menu Items</h2>
                    <span class="table-panel__count"><?= count($items) ?></span>
                </div>

                <?php if (empty($items)): ?>
                    <div class="table-empty" role="status">
                        <p>No dishes yet. Add your first dish using the form.</p>
                    </div>

                <?php else: ?>
                    <div class="table-wrap" style="border-radius:0; box-shadow:none;">
                        <table class="data-table" aria-label="Menu items list">
                            <thead>
                                <tr>
                                    <th scope="col">Photo</th>
                                    <th scope="col">Title</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr class="<?= $edit_id === (int) $item['id'] ? 'active-row' : '' ?>">

                                        <!-- Thumbnail -->
                                        <td>
                                            <div class="table-thumb-wrap">
                                                <?php if (!empty($item['image_path'])): ?>
                                                    <img
                                                        class="table-thumb"
                                                        src="../uploads/<?= $h($item['image_path']) ?>"
                                                        alt="<?= $h($item['title']) ?>"
                                                        loading="lazy"
                                                        width="60"
                                                        height="45"
                                                    >
                                                <?php else: ?>
                                                    <div class="table-thumb-placeholder" aria-label="No image">
                                                        No<br>Image
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <!-- Title -->
                                        <td>
                                            <strong><?= $h($item['title']) ?></strong>
                                            <?php if ($edit_id === (int) $item['id']): ?>
                                                <span class="badge badge-accent"
                                                      style="margin-left:6px; font-size:11px;">
                                                    Editing
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Category -->
                                        <td class="text-small">
                                            <?= $h($item['category_name'] ?? 'Uncategorized') ?>
                                        </td>

                                        <!-- Price -->
                                        <td class="text-small" style="white-space:nowrap; color:var(--color-primary); font-weight:700;">
                                            &#x20B9;<?= $h(number_format((float) $item['price'], 2)) ?>
                                        </td>

                                        <!-- Availability -->
                                        <td>
                                            <?php if ((int) $item['is_available'] === 1): ?>
                                                <span class="badge-avail badge-avail--yes">
                                                    ✅ Available
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-avail badge-avail--no">
                                                    🚫 Hidden
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Actions -->
                                        <td>
                                            <div class="table-actions">
                                                <a
                                                    href="items.php?edit=<?= (int) $item['id'] ?>"
                                                    class="btn btn-secondary btn-sm"
                                                    aria-label="Edit <?= $h($item['title']) ?>"
                                                >
                                                    ✏️ Edit
                                                </a>
                                                <a
                                                    href="delete.php?type=item&id=<?= (int) $item['id'] ?>"
                                                    class="btn btn-danger btn-sm"
                                                    aria-label="Delete <?= $h($item['title']) ?>"
                                                    onclick="return confirm('Delete &quot;<?= $h(addslashes($item['title'])) ?>&quot;? This cannot be undone.');"
                                                >
                                                    🗑 Delete
                                                </a>
                                            </div>
                                        </td>

                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </section>

        </div><!-- /.items-layout -->

    </div><!-- /.admin-body__inner -->
</main>

</body>
</html>
