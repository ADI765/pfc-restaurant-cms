<?php
/**
 * admin/dashboard.php — Admin dashboard
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 */

require_once __DIR__ . '/../config/db.php';      // $conn
require_once __DIR__ . '/../includes/auth_check.php'; // guards session

/* ----------------------------------------------------------------
 * HELPER — safely get a single COUNT value from a prepared query
 * ---------------------------------------------------------------- */
function fetch_count(mysqli $conn, string $sql): int
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int) $count;
}

/* ----------------------------------------------------------------
 * DASHBOARD STATS — no user input, so no binding needed
 * ---------------------------------------------------------------- */
$total_categories = fetch_count($conn, "SELECT COUNT(*) FROM categories");
$total_items      = fetch_count($conn, "SELECT COUNT(*) FROM menu_items");
$available_items  = fetch_count($conn, "SELECT COUNT(*) FROM menu_items WHERE is_available = 1");
$unavailable_items = $total_items - $available_items;

/* ----------------------------------------------------------------
 * LOGGED-IN USER (set by auth_check.php)
 * ---------------------------------------------------------------- */
$admin_username = htmlspecialchars(
    (string) ($_SESSION['admin_username'] ?? 'Admin'),
    ENT_QUOTES,
    'UTF-8'
);

/* Current page for active nav state */
$current_page = basename(__FILE__);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* ── Admin-specific overrides (kept minimal) ── */

        /* Top nav accent stripe */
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
            background-color: rgba(255, 255, 255, 0.10);
            color: var(--color-accent);
        }

        .admin-nav__link.active {
            background-color: var(--color-primary);
            color: var(--color-text-inverse);
        }

        .admin-nav__link--external {
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: var(--radius-sm);
        }

        .admin-nav__link--logout {
            color: #f88;
        }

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

        /* ── Stat card icon accent ── */
        .stat-card__icon {
            font-size: 28px;
            line-height: 1;
            margin-bottom: var(--sp-2);
        }

        /* ── Quick actions panel ── */
        .quick-actions {
            background-color: var(--color-background);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-card);
            padding: var(--sp-6) var(--sp-8);
            margin-top: var(--sp-6);
        }

        .quick-actions__title {
            font-size: var(--text-h3);
            font-weight: 700;
            margin-bottom: var(--sp-5);
            padding-bottom: var(--sp-4);
            border-bottom: 1px solid var(--color-border);
            color: var(--color-text-primary);
        }

        .quick-actions__grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: var(--sp-4);
        }

        .action-card {
            display: flex;
            flex-direction: column;
            gap: var(--sp-2);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-md);
            padding: var(--sp-5) var(--sp-6);
            text-decoration: none;
            color: var(--color-text-primary);
            background-color: var(--color-background);
            transition:
                box-shadow      var(--dur-base) var(--ease-std),
                border-color    var(--dur-fast) var(--ease-linear),
                transform       var(--dur-base) var(--ease-std);
        }

        .action-card:hover {
            box-shadow: var(--shadow-card);
            border-color: var(--color-primary);
            transform: translateY(-2px);
            color: var(--color-text-primary);
        }

        .action-card__icon  { font-size: 28px; line-height: 1; }
        .action-card__label {
            font-size: var(--text-small);
            font-weight: 700;
            color: var(--color-text-primary);
        }
        .action-card__sub   {
            font-size: var(--text-caption);
            color: var(--color-text-muted);
        }

        /* ── Recent info box ── */
        .info-box {
            background-color: var(--color-background);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-card);
            padding: var(--sp-6) var(--sp-8);
            margin-top: var(--sp-6);
        }

        .info-box__title {
            font-size: var(--text-h3);
            font-weight: 700;
            margin-bottom: var(--sp-5);
            padding-bottom: var(--sp-4);
            border-bottom: 1px solid var(--color-border);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--sp-3) 0;
            border-bottom: 1px solid var(--color-border);
            font-size: var(--text-small);
        }

        .info-row:last-child { border-bottom: none; }

        .info-row__label { color: var(--color-text-primary); }
        .info-row__value { font-weight: 700; color: var(--color-primary); }

        /* ── Responsive ── */
        @media (max-width: 767px) {
            .admin-nav__inner {
                padding: 0 var(--sp-4);
                flex-wrap: wrap;
                height: auto;
                padding-block: var(--sp-3);
                gap: var(--sp-2);
            }

            .admin-nav__links { gap: 2px; }
            .admin-nav__link  { font-size: var(--text-caption); padding: 6px 10px; }
            .admin-nav__user  { display: none; }

            .admin-body { padding: var(--sp-4); }

            .quick-actions,
            .info-box { padding: var(--sp-5); }
        }
    </style>
</head>
<body>

<!-- ============================================================
     ADMIN TOP NAVIGATION BAR
     ============================================================ -->
<header class="admin-nav" role="banner">
    <div class="admin-nav__inner">

        <!-- Brand -->
        <a href="dashboard.php" class="admin-nav__brand" aria-label="Admin dashboard home">
            🍽 Admin Panel
        </a>

        <!-- Nav links -->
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
               target="_blank"
               rel="noopener noreferrer">
                View Public Site ↗
            </a>
            <a href="logout.php"
               class="admin-nav__link admin-nav__link--logout">
                Logout
            </a>
        </nav>

        <!-- Logged-in user -->
        <span class="admin-nav__user" aria-label="Logged in as <?= $admin_username ?>">
            👤 <?= $admin_username ?>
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
                <h1 class="page-header__title">Dashboard</h1>
                <p class="page-header__sub">
                    Welcome back, <?= $admin_username ?>. Here&rsquo;s a snapshot of your menu.
                </p>
            </div>
        </div>

        <!-- ── SUMMARY STAT CARDS ── -->
        <div class="stats-grid" role="list" aria-label="Summary statistics">

            <!-- Total Categories -->
            <div class="stat-card stat-card--accent" role="listitem">
                <div class="stat-card__icon" aria-hidden="true">📂</div>
                <div class="stat-card__label">Total Categories</div>
                <div class="stat-card__value"><?= $total_categories ?></div>
                <div class="stat-card__sub">
                    <?= $total_categories === 1 ? '1 category' : $total_categories . ' categories' ?>
                    in the menu
                </div>
            </div>

            <!-- Total Menu Items -->
            <div class="stat-card stat-card--primary" role="listitem">
                <div class="stat-card__icon" aria-hidden="true">🍴</div>
                <div class="stat-card__label">Total Menu Items</div>
                <div class="stat-card__value"><?= $total_items ?></div>
                <div class="stat-card__sub">
                    Across all categories
                </div>
            </div>

            <!-- Available Dishes -->
            <div class="stat-card stat-card--accent" role="listitem">
                <div class="stat-card__icon" aria-hidden="true">✅</div>
                <div class="stat-card__label">Available Dishes</div>
                <div class="stat-card__value"><?= $available_items ?></div>
                <div class="stat-card__sub">
                    Currently on the menu
                </div>
            </div>

            <!-- Unavailable Dishes -->
            <div class="stat-card" role="listitem">
                <div class="stat-card__icon" aria-hidden="true">🚫</div>
                <div class="stat-card__label">Unavailable Dishes</div>
                <div class="stat-card__value" style="color: var(--color-text-muted);">
                    <?= $unavailable_items ?>
                </div>
                <div class="stat-card__sub">
                    Hidden from public menu
                </div>
            </div>

        </div><!-- /.stats-grid -->


        <!-- ── QUICK ACTIONS ── -->
        <section class="quick-actions" aria-labelledby="qa-title">
            <h2 class="quick-actions__title" id="qa-title">Quick Actions</h2>

            <div class="quick-actions__grid">

                <a href="categories.php" class="action-card">
                    <span class="action-card__icon" aria-hidden="true">📂</span>
                    <span class="action-card__label">Manage Categories</span>
                    <span class="action-card__sub">Add, edit, or remove categories</span>
                </a>

                <a href="items.php" class="action-card">
                    <span class="action-card__icon" aria-hidden="true">🍽</span>
                    <span class="action-card__label">Manage Menu Items</span>
                    <span class="action-card__sub">Add, edit, or remove dishes</span>
                </a>

                <a href="items.php?action=add" class="action-card">
                    <span class="action-card__icon" aria-hidden="true">➕</span>
                    <span class="action-card__label">Add New Dish</span>
                    <span class="action-card__sub">Upload a new menu item</span>
                </a>

                <a href="../index.php" class="action-card" target="_blank" rel="noopener noreferrer">
                    <span class="action-card__icon" aria-hidden="true">🌐</span>
                    <span class="action-card__label">View Public Menu</span>
                    <span class="action-card__sub">See what customers see ↗</span>
                </a>

            </div>
        </section>


        <!-- ── MENU OVERVIEW INFO BOX ── -->
        <section class="info-box" aria-labelledby="overview-title">
            <h2 class="info-box__title" id="overview-title">Menu Overview</h2>

            <div class="info-row">
                <span class="info-row__label">Total Categories</span>
                <span class="info-row__value"><?= $total_categories ?></span>
            </div>
            <div class="info-row">
                <span class="info-row__label">Total Menu Items</span>
                <span class="info-row__value"><?= $total_items ?></span>
            </div>
            <div class="info-row">
                <span class="info-row__label">Currently Available</span>
                <span class="info-row__value" style="color: #1e7e34;"><?= $available_items ?></span>
            </div>
            <div class="info-row">
                <span class="info-row__label">Currently Unavailable</span>
                <span class="info-row__value" style="color: var(--color-text-muted);"><?= $unavailable_items ?></span>
            </div>
            <div class="info-row">
                <span class="info-row__label">Availability Rate</span>
                <span class="info-row__value">
                    <?php
                        echo $total_items > 0
                            ? round(($available_items / $total_items) * 100) . '%'
                            : '—';
                    ?>
                </span>
            </div>

        </section>

    </div><!-- /.admin-body__inner -->
</main>

</body>
</html>
