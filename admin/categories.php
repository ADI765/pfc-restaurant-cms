<?php
/**
 * admin/categories.php — Manage categories (list + add + edit)
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 *
 * Form names (for backend integration):
 *   Add  : POST name="name"
 *   Edit : POST name="name", name="category_id" (hidden)
 *   Delete: GET  type=category, id=<id>  → delete.php
 */

require_once __DIR__ . '/../includes/auth_check.php'; // session guard
require_once __DIR__ . '/../config/db.php';           // $conn

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

/* ----------------------------------------------------------------
 * FLASH MESSAGE (supports POST-Redirect-GET ?msg= and in-page errors)
 * $flash = ['type' => 'success'|'error', 'msg' => '...']
 * ---------------------------------------------------------------- */
$flash = null;

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $flash = ['type' => 'success', 'msg' => 'Category added successfully.'];
    } elseif ($_GET['msg'] === 'updated') {
        $flash = ['type' => 'success', 'msg' => 'Category updated successfully.'];
    } elseif ($_GET['msg'] === 'deleted') {
        $flash = ['type' => 'success', 'msg' => 'Category deleted successfully.'];
    } elseif ($_GET['msg'] === 'error') {
        $flash = ['type' => 'error', 'msg' => 'Could not complete that category action.'];
    }
}

/* ----------------------------------------------------------------
 * EDIT MODE — pre-load a category into the form via ?edit=<id>
 * ---------------------------------------------------------------- */
$edit_id   = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit_name = '';

if ($edit_id > 0) {
    $edt = $conn->prepare('SELECT id, name FROM categories WHERE id = ? LIMIT 1');
    if ($edt) {
        $edt->bind_param('i', $edit_id);
        $edt->execute();
        $edt_result = $edt->get_result();
        $edt_row    = $edt_result->fetch_assoc();
        $edt->close();

        if ($edt_row) {
            $edit_name = $edt_row['name'];
        } else {
            $edit_id = 0;
            $flash   = ['type' => 'error', 'msg' => 'Category not found.'];
        }
    }
}

/* ----------------------------------------------------------------
 * HANDLE POST — Add or Edit a category (POST-Redirect-GET)
 * ---------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $posted_id   = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
    $posted_name = trim($_POST['name'] ?? '');

    if ($posted_name === '') {
        $flash     = ['type' => 'error', 'msg' => 'Category name cannot be empty.'];
        $edit_id   = $posted_id;
        $edit_name = $posted_name;
    } elseif (strlen($posted_name) > 100) {
        $flash     = ['type' => 'error', 'msg' => 'Category name must be 100 characters or fewer.'];
        $edit_id   = $posted_id;
        $edit_name = $posted_name;
    } else {
        try {
            if ($posted_id > 0) {
                $upd = $conn->prepare('UPDATE categories SET name = ? WHERE id = ?');
                $upd->bind_param('si', $posted_name, $posted_id);
                $upd->execute();
                $upd->close();

                header('Location: categories.php?msg=updated');
                exit;
            } else {
                $ins = $conn->prepare('INSERT INTO categories (name) VALUES (?)');
                $ins->bind_param('s', $posted_name);
                $ins->execute();
                $ins->close();

                header('Location: categories.php?msg=added');
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            if ((int) $e->getCode() === 1062) {
                $flash = ['type' => 'error', 'msg' => 'A category with that name already exists.'];
            } else {
                $flash = ['type' => 'error', 'msg' => 'Database error: ' . $e->getMessage()];
            }
            $edit_id   = $posted_id;
            $edit_name = $posted_name;
        }
    }
}

/* ----------------------------------------------------------------
 * FETCH ALL CATEGORIES for the table
 * ---------------------------------------------------------------- */
$categories = [];
$sel        = $conn->prepare(
    "SELECT id, name, created_at FROM categories ORDER BY name ASC"
);
if ($sel) {
    $sel->execute();
    $result = $sel->get_result();
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    $sel->close();
}

/* Active nav page */
$current_page = basename(__FILE__);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories — Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* ── Admin nav (shared with dashboard.php) ── */
        .admin-nav {
            background-color: var(--color-background-dark);
            border-bottom: 3px solid var(--color-primary);
            position: sticky;
            top: 0;
            z-index: 100;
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
        .admin-nav__link:hover {
            background-color: rgba(255,255,255,0.10);
            color: var(--color-accent);
        }
        .admin-nav__link.active {
            background-color: var(--color-primary);
            color: var(--color-text-inverse);
        }
        .admin-nav__link--external {
            border: 1px solid rgba(255,255,255,0.20);
        }
        .admin-nav__link--logout { color: #f88; }
        .admin-nav__link--logout:hover {
            background-color: rgba(219,0,7,0.20);
            color: #ff9999;
        }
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
        .admin-body__inner {
            max-width: 1200px;
            margin-inline: auto;
        }

        /* ── Two-column layout: form | table ── */
        .cat-layout {
            display: grid;
            grid-template-columns: 340px 1fr;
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
            top: calc(60px + var(--sp-4)); /* stick below admin nav */
        }
        .form-panel__title {
            font-size: var(--text-h3);
            font-weight: 700;
            margin-bottom: var(--sp-5);
            padding-bottom: var(--sp-4);
            border-bottom: 1px solid var(--color-border);
            color: var(--color-text-primary);
        }
        .form-panel--edit {
            border-top: 4px solid var(--color-accent);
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

        /* ── Table panel ── */
        .table-panel {
            background-color: var(--color-background);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-card);
            min-width: 0;
            overflow: hidden;
        }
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
            color: var(--color-text-primary);
        }

        /* ── Empty state ── */
        .table-empty {
            padding: var(--sp-24) var(--sp-6);
            text-align: center;
            color: var(--color-text-muted);
            font-size: var(--text-small);
        }

        /* ── Responsive ── */
        @media (max-width: 900px) {
            .cat-layout {
                grid-template-columns: 1fr;
            }
            .form-panel {
                position: static;
            }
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
                <h1 class="page-header__title">Categories</h1>
                <p class="page-header__sub">
                    Organise your menu into categories. Each dish belongs to one category.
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

        <!-- Two-column layout -->
        <div class="cat-layout">

            <!-- ════════════════════════════════════════════════
                 LEFT — ADD / EDIT FORM
                 ════════════════════════════════════════════════ -->
            <section
                class="form-panel<?= $edit_id > 0 ? ' form-panel--edit' : '' ?>"
                aria-labelledby="form-title"
            >
                <h2 class="form-panel__title" id="form-title">
                    <?= $edit_id > 0 ? '✏️ Edit Category' : '➕ Add Category' ?>
                </h2>

                <?php if ($edit_id > 0): ?>
                    <div class="edit-notice" role="note">
                        ✏️ Editing <strong><?= $h($edit_name) ?></strong>.
                        <a href="categories.php" class="text-small" style="margin-left:auto; color: var(--color-primary);">Cancel</a>
                    </div>
                <?php endif; ?>

                <form
                    method="POST"
                    action="categories.php"
                    novalidate
                    aria-label="<?= $edit_id > 0 ? 'Edit category form' : 'Add category form' ?>"
                >
                    <?php if ($edit_id > 0): ?>
                        <!-- Hidden field: signals UPDATE instead of INSERT to backend -->
                        <input type="hidden" name="category_id" value="<?= $edit_id ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label" for="cat-name">
                            Category Name <span style="color:var(--color-primary)">*</span>
                        </label>
                        <input
                            id="cat-name"
                            class="form-control"
                            type="text"
                            name="name"
                            value="<?= $h($edit_name) ?>"
                            placeholder="e.g. Starters, Main Course, Desserts…"
                            maxlength="100"
                            required
                            autocomplete="off"
                            aria-required="true"
                            aria-describedby="cat-name-hint"
                        >
                        <span id="cat-name-hint" class="text-caption text-muted">
                            Maximum 100 characters.
                        </span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?= $edit_id > 0 ? '💾 Save Changes' : '➕ Add Category' ?>
                        </button>

                        <?php if ($edit_id > 0): ?>
                            <a href="categories.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="reset" class="btn btn-secondary">Clear</button>
                        <?php endif; ?>
                    </div>

                </form>
            </section>


            <!-- ════════════════════════════════════════════════
                 RIGHT — CATEGORIES TABLE
                 ════════════════════════════════════════════════ -->
            <section class="table-panel" aria-labelledby="table-title">

                <div class="table-panel__header">
                    <h2 class="table-panel__title" id="table-title">All Categories</h2>
                    <span class="table-panel__count"><?= count($categories) ?></span>
                </div>

                <?php if (empty($categories)): ?>
                    <div class="table-empty" role="status">
                        <p>No categories yet. Add one using the form.</p>
                    </div>

                <?php else: ?>
                    <div class="table-wrap" style="border-radius:0; box-shadow:none;">
                        <table class="data-table" aria-label="Categories list">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Name</th>
                                    <th scope="col">Created</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr class="<?= $edit_id === (int) $cat['id'] ? 'active-row' : '' ?>">

                                        <td class="text-muted text-caption">
                                            <?= $h((string) $cat['id']) ?>
                                        </td>

                                        <td>
                                            <strong><?= $h($cat['name']) ?></strong>
                                            <?php if ($edit_id === (int) $cat['id']): ?>
                                                <span class="badge badge-accent" style="margin-left:6px;">Editing</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-caption text-muted" style="white-space:nowrap;">
                                            <?php
                                                // Format: 26 Nov 2026
                                                $ts = strtotime($cat['created_at'] ?? '');
                                                echo $ts ? $h(date('d M Y', $ts)) : '—';
                                            ?>
                                        </td>

                                        <td>
                                            <div class="table-actions">
                                                <!-- Edit: GET same page with ?edit=<id> -->
                                                <a
                                                    href="categories.php?edit=<?= (int) $cat['id'] ?>"
                                                    class="btn btn-secondary btn-sm"
                                                    aria-label="Edit category <?= $h($cat['name']) ?>"
                                                >
                                                    ✏️ Edit
                                                </a>

                                                <!-- Delete: GET delete.php?type=category&id=<id> -->
                                                <a
                                                    href="delete.php?type=category&id=<?= (int) $cat['id'] ?>"
                                                    class="btn btn-danger btn-sm"
                                                    aria-label="Delete category <?= $h($cat['name']) ?>"
                                                    onclick="return confirm('Delete category &quot;<?= $h(addslashes($cat['name'])) ?>&quot;?\nAll menu items in this category may also be affected.');"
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

        </div><!-- /.cat-layout -->

    </div><!-- /.admin-body__inner -->
</main>

<style>
    /* Highlight the row being edited */
    .data-table tbody tr.active-row {
        background-color: #fffbea;
    }
    .data-table tbody tr.active-row td {
        border-bottom-color: var(--color-accent);
    }
</style>

</body>
</html>
