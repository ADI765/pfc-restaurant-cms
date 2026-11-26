<?php
/**
 * index.php — Public menu page
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 */

require_once __DIR__ . '/config/db.php'; // provides $conn

/* ----------------------------------------------------------------
 * 1. SANITISE INPUTS
 * ---------------------------------------------------------------- */
$active_cat = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search_raw = isset($_GET['search'])   ? trim($_GET['search'])   : '';
// Sanitised copies only used for display; binding handles SQL safety.
$search_safe = htmlspecialchars($search_raw, ENT_QUOTES, 'UTF-8');

/* ----------------------------------------------------------------
 * 2. FETCH CATEGORIES (for filter buttons)
 * ---------------------------------------------------------------- */
$categories = [];
$cat_stmt = $conn->prepare(
    "SELECT id, name FROM categories ORDER BY name ASC"
);
if ($cat_stmt) {
    $cat_stmt->execute();
    $cat_result = $cat_stmt->get_result();
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
    $cat_stmt->close();
}

/* ----------------------------------------------------------------
 * 3. BUILD MENU ITEMS QUERY WITH PREPARED STATEMENT
 *
 * Base: available items joined with their category name.
 * Optional filters: category_id and/or keyword search on title+description.
 * ---------------------------------------------------------------- */
$sql = "SELECT
            m.id,
            m.title,
            m.description,
            m.price,
            m.image_path,
            c.name AS category_name
        FROM menu_items m
        JOIN categories c ON c.id = m.category_id
        WHERE m.is_available = 1";

$params      = [];   // values to bind
$param_types = '';   // e.g. 'iss'

if ($active_cat > 0) {
    $sql          .= " AND m.category_id = ?";
    $param_types  .= 'i';
    $params[]      = $active_cat;
}

if ($search_raw !== '') {
    $like          = '%' . $search_raw . '%';
    $sql          .= " AND (m.title LIKE ? OR m.description LIKE ?)";
    $param_types  .= 'ss';
    $params[]      = $like;
    $params[]      = $like;
}

$sql .= " ORDER BY c.name ASC, m.title ASC";

$menu_items = [];
$item_stmt  = $conn->prepare($sql);

if ($item_stmt) {
    if (!empty($params)) {
        // Bind parameters dynamically using spread operator
        $item_stmt->bind_param($param_types, ...$params);
    }
    $item_stmt->execute();
    $item_result = $item_stmt->get_result();
    while ($row = $item_result->fetch_assoc()) {
        $menu_items[] = $row;
    }
    $item_stmt->close();
}

/* ----------------------------------------------------------------
 * 4. HELPERS
 * ---------------------------------------------------------------- */
/**
 * Build a URL preserving the current GET params but overriding given keys.
 * Used to generate filter/search links without losing each other's state.
 */
function menu_url(array $override = []): string
{
    $params = array_merge($_GET, $override);
    // Remove empty / zero values so URLs stay clean
    $params = array_filter($params, fn($v) => $v !== '' && $v !== '0' && $v !== 0);
    return 'index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}

$h = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Menu — PFC Restaurant</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ============================================================
     NAVIGATION BAR
     ============================================================ -->
<header class="site-nav" role="banner">
    <div class="site-nav__inner">

        <a href="index.php" class="site-nav__brand">
            <span class="site-nav__title">🍽 PFC Restaurant</span>
        </a>

        <!-- Hamburger (mobile) — toggled by tiny inline JS at bottom -->
        <button
            class="nav-toggle"
            id="navToggle"
            aria-label="Toggle navigation"
            aria-expanded="false"
            aria-controls="navLinks"
        >
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
        </button>

        <nav id="navLinks" class="site-nav__links" role="navigation" aria-label="Main navigation">
            <a href="index.php"
               class="nav-link<?= ($active_cat === 0 && $search_raw === '') ? ' active' : '' ?>"
               aria-current="<?= ($active_cat === 0 && $search_raw === '') ? 'page' : 'false' ?>"
            >Menu</a>
            <a href="about.php" class="nav-link">About</a>
            <a href="contact.php" class="nav-link">Contact</a>
            <a href="admin/login.php" class="nav-link">Admin</a>
        </nav>

    </div>
</header>


<!-- ============================================================
     HERO
     ============================================================ -->
<section class="page-hero" aria-label="Restaurant menu hero">
    <div class="container">
        <span class="page-hero__eyebrow">Freshly Prepared Daily</span>
        <h1 class="page-hero__title">PFC Restaurant Menu</h1>
        <p class="page-hero__sub">Crispy classics, signature wraps, sides &amp; chilled beverages.</p>
    </div>
</section>


<!-- ============================================================
     SEARCH BAR
     ============================================================ -->
<section class="search-section" aria-label="Search menu">
    <div class="search-section__inner">

        <form
            class="search-form"
            method="GET"
            action="index.php"
            role="search"
            aria-label="Search dishes"
        >
            <?php if ($active_cat > 0): ?>
                <!-- Preserve active category while searching -->
                <input type="hidden" name="category" value="<?= $h((string) $active_cat) ?>">
            <?php endif; ?>

            <label for="searchInput" class="sr-only">Search dishes</label>
            <input
                id="searchInput"
                class="search-input"
                type="search"
                name="search"
                value="<?= $search_safe ?>"
                placeholder="Search by name or description…"
                autocomplete="off"
                aria-label="Search dishes by name or description"
            >
            <button class="btn btn-primary" type="submit">Search</button>

            <?php if ($search_raw !== ''): ?>
                <a
                    href="<?= $h(menu_url(['search' => ''])) ?>"
                    class="btn btn-secondary"
                    aria-label="Clear search"
                >Clear</a>
            <?php endif; ?>
        </form>

        <?php if ($search_raw !== ''): ?>
            <p class="text-small text-muted" role="status" aria-live="polite">
                Results for: <strong><?= $search_safe ?></strong>
                (<?= count($menu_items) ?> found)
            </p>
        <?php endif; ?>

    </div>
</section>


<!-- ============================================================
     CATEGORY FILTER BUTTONS
     ============================================================ -->
<section class="filter-section" aria-label="Filter by category">
    <div class="filter-section__inner">

        <!-- "All" button -->
        <a
            href="<?= $h(menu_url(['category' => ''])) ?>"
            class="filter-btn<?= $active_cat === 0 ? ' active' : '' ?>"
            <?= $active_cat === 0 ? 'aria-current="true"' : '' ?>
        >All</a>

        <?php foreach ($categories as $cat): ?>
            <a
                href="<?= $h(menu_url(['category' => $cat['id']])) ?>"
                class="filter-btn<?= $active_cat === (int) $cat['id'] ? ' active' : '' ?>"
                <?= $active_cat === (int) $cat['id'] ? 'aria-current="true"' : '' ?>
            ><?= $h($cat['name']) ?></a>
        <?php endforeach; ?>

    </div>
</section>


<!-- ============================================================
     MENU ITEM CARD GRID
     ============================================================ -->
<main class="menu-section" id="main-content" aria-label="Menu items">
    <div class="menu-section__inner">

        <?php
            $heading = 'All Dishes';
            if ($active_cat > 0) {
                foreach ($categories as $cat) {
                    if ((int) $cat['id'] === $active_cat) {
                        $heading = $h($cat['name']);
                        break;
                    }
                }
            }
            if ($search_raw !== '') {
                $heading = 'Search: ' . $search_safe;
            }
        ?>
        <div class="menu-section__header">
            <h2 class="menu-section__heading"><?= $heading ?></h2>
            <span class="menu-section__count">
                <?= count($menu_items) ?> <?= count($menu_items) === 1 ? 'dish' : 'dishes' ?>
            </span>
        </div>

        <div class="menu-grid" role="list">

            <?php if (empty($menu_items)): ?>
                <div class="menu-empty" role="listitem">
                    <?php if ($search_raw !== ''): ?>
                        <p>No dishes found for &ldquo;<?= $search_safe ?>&rdquo;.</p>
                        <a href="index.php" class="btn btn-secondary" style="margin-top:16px">View all dishes</a>
                    <?php else: ?>
                        <p>No dishes available right now. Please check back soon!</p>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <?php foreach ($menu_items as $item): ?>
                    <?php
                        $img_file = !empty($item['image_path']) ? basename((string) $item['image_path']) : '';
                        $has_img  = $img_file !== '' && is_file(__DIR__ . '/uploads/' . $img_file);
                    ?>
                    <article class="menu-card" role="listitem">

                        <!-- Dish image -->
                        <div class="menu-card__img-wrap">
                            <?php if ($has_img): ?>
                                <img
                                    class="menu-card__img"
                                    src="<?= $h('uploads/' . $img_file) ?>"
                                    alt="<?= $h($item['title']) ?>"
                                    loading="lazy"
                                    width="400"
                                    height="300"
                                >
                            <?php else: ?>
                                <div class="menu-card__img-placeholder" aria-label="No image available">
                                    <span class="menu-card__placeholder-icon" aria-hidden="true">🍽</span>
                                    <span>Freshly Prepared</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Card content -->
                        <div class="menu-card__body">

                            <span class="menu-card__category">
                                <?= $h($item['category_name']) ?>
                            </span>

                            <h3 class="menu-card__title">
                                <?= $h($item['title']) ?>
                            </h3>

                            <?php if (!empty($item['description'])): ?>
                                <p class="menu-card__desc">
                                    <?= $h($item['description']) ?>
                                </p>
                            <?php endif; ?>

                            <div class="menu-card__footer">
                                <span class="menu-card__price">
                                    &#x20B9;<?= $h(number_format((float) $item['price'], 2)) ?>
                                </span>
                                <span class="menu-card__avail">Available</span>
                            </div>

                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

        </div><!-- /.menu-grid -->
    </div><!-- /.menu-section__inner -->
</main>


<!-- ============================================================
     INSIDE PFC RESTAURANT — PHOTO SHOWCASE
     ============================================================ -->
<?php
$showcase_photos = [
    [
        'file'    => 'pfc-dining.jpg',
        'icon'    => '🪑',
        'title'   => 'Warm & Inviting Dining',
        'caption' => 'Bright, comfortable seating designed for quick lunches and relaxed family dinners.',
    ],
    [
        'file'    => 'pfc-kitchen.jpg',
        'icon'    => '🔥',
        'title'   => 'Freshly Cooked to Order',
        'caption' => 'Every crispy patty, wrap, and batch of peri-peri fries is prepared hot on demand.',
    ],
    [
        'file'    => 'pfc-beverages.jpg',
        'icon'    => '🥤',
        'title'   => 'Chilled Shakes & Desserts',
        'caption' => 'Hand-blended cold coffee and creamy sundaes crafted to pair with any meal.',
    ],
];
?>
<section class="showcase-section" aria-labelledby="showcase-title">
    <div class="showcase-section__inner">
        <div class="showcase-section__header">
            <span class="showcase-section__eyebrow">Our Space &amp; Craft</span>
            <h2 class="menu-section__heading" id="showcase-title">Inside PFC Restaurant</h2>
            <p class="showcase-section__sub">
                A look inside our kitchen, dining area, and signature favourites.
            </p>
        </div>

        <div class="showcase-grid" role="list">
            <?php foreach ($showcase_photos as $photo): ?>
                <?php
                    $photo_file = basename($photo['file']);
                    $has_photo  = is_file(__DIR__ . '/uploads/' . $photo_file);
                ?>
                <article class="showcase-card" role="listitem">
                    <div class="showcase-card__img-wrap">
                        <?php if ($has_photo): ?>
                            <img
                                class="showcase-card__img"
                                src="<?= $h('uploads/' . $photo_file) ?>"
                                alt="<?= $h($photo['title']) ?>"
                                loading="lazy"
                                width="480"
                                height="320"
                            >
                        <?php else: ?>
                            <div class="showcase-card__placeholder" aria-label="<?= $h($photo['title']) ?>">
                                <span class="showcase-card__placeholder-icon" aria-hidden="true"><?= $photo['icon'] ?></span>
                                <span><?= $h($photo['title']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="showcase-card__body">
                        <h3 class="showcase-card__title"><?= $h($photo['title']) ?></h3>
                        <p class="showcase-card__caption"><?= $h($photo['caption']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- ============================================================
     FOOTER
     ============================================================ -->
<footer class="site-footer" role="contentinfo">
    <div class="site-footer__inner">
        <p class="site-footer__copy">
            &copy; <?= date('Y') ?> PFC Restaurant &mdash; CSE56D College Project
        </p>
        <div class="flex-row gap-4">
            <a href="index.php" class="text-small" style="color: var(--color-text-muted);">Menu</a>
            <a href="about.php" class="text-small" style="color: var(--color-text-muted);">About</a>
            <a href="contact.php" class="text-small" style="color: var(--color-text-muted);">Contact</a>
            <a href="admin/login.php" class="text-small" style="color: var(--color-text-muted);">Admin Panel</a>
        </div>
    </div>
</footer>


<!-- ============================================================
     INLINE SCRIPT — mobile nav toggle (plain JS, no libraries)
     ============================================================ -->
<script>
(function () {
    var btn   = document.getElementById('navToggle');
    var links = document.getElementById('navLinks');
    if (!btn || !links) return;

    btn.addEventListener('click', function () {
        var open = links.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
})();
</script>

</body>
</html>
