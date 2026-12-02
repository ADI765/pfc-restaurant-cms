<?php
/**
 * menu.php — PFC Menu Catalog Page
 * Stitch: PFC Menu design
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 *
 * ALL PHP logic preserved verbatim from original index.php
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/settings.php';
$site_settings  = get_site_settings($conn);
$orders_enabled = ($site_settings['orders_enabled'] ?? '1') === '1';
$added_to_cart  = isset($_GET['added']) && $_GET['added'] === '1';

/* ----------------------------------------------------------------
 * 1. SANITISE INPUTS
 * ---------------------------------------------------------------- */
$active_cat = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search_raw = isset($_GET['search'])   ? trim($_GET['search'])   : '';
$search_safe = htmlspecialchars($search_raw, ENT_QUOTES, 'UTF-8');

/* ----------------------------------------------------------------
 * 2. FETCH CATEGORIES
 * ---------------------------------------------------------------- */
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name ASC");
if ($cat_stmt) {
    $cat_stmt->execute();
    $cat_result = $cat_stmt->get_result();
    while ($row = $cat_result->fetch_assoc()) $categories[] = $row;
    $cat_stmt->close();
}

/* ----------------------------------------------------------------
 * 3. BUILD MENU ITEMS QUERY WITH PREPARED STATEMENT
 * ---------------------------------------------------------------- */
$sql = "SELECT m.id, m.title, m.description, m.price, m.image_path, c.name AS category_name
        FROM menu_items m
        JOIN categories c ON c.id = m.category_id
        WHERE m.is_available = 1";

$params      = [];
$param_types = '';

if ($active_cat > 0) {
    $sql         .= " AND m.category_id = ?";
    $param_types .= 'i';
    $params[]     = $active_cat;
}

if ($search_raw !== '') {
    $like         = '%' . $search_raw . '%';
    $sql         .= " AND (m.title LIKE ? OR m.description LIKE ?)";
    $param_types .= 'ss';
    $params[]     = $like;
    $params[]     = $like;
}

$sql .= " ORDER BY c.name ASC, m.title ASC";

$menu_items = [];
$item_stmt  = $conn->prepare($sql);
if ($item_stmt) {
    if (!empty($params)) {
        $item_stmt->bind_param($param_types, ...$params);
    }
    $item_stmt->execute();
    $item_result = $item_stmt->get_result();
    while ($row = $item_result->fetch_assoc()) $menu_items[] = $row;
    $item_stmt->close();
}

/* ----------------------------------------------------------------
 * 4. HELPERS
 * ---------------------------------------------------------------- */
function menu_url(array $override = []): string
{
    $params = array_merge($_GET, $override);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== '0' && $v !== 0);
    return 'menu.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}
$h = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

/* Build heading */
$heading = 'All Dishes';
if ($active_cat > 0) {
    foreach ($categories as $cat) {
        if ((int)$cat['id'] === $active_cat) { $heading = $h($cat['name']); break; }
    }
}
if ($search_raw !== '') { $heading = 'Search: ' . $search_safe; }

$pageTitle = 'Our Menu — PFC Restaurant';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<!-- ======================================================
     HERO
     ====================================================== -->
<section class="pt-28 pb-10 bg-canvas">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-secondary-container/30 border border-secondary-container mb-5">
      <span class="text-xs font-bold text-on-secondary-container uppercase tracking-widest">Fresh &amp; Made to Order</span>
    </div>
    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-on-surface tracking-tight mb-4">
      Explore Our <span class="text-primary-container">Full Menu</span>
    </h1>
    <p class="text-on-surface-variant text-base sm:text-lg max-w-xl mx-auto mb-8">
      Crispy classics, signature wraps, chilled beverages &amp; more — all freshly prepared when you order.
    </p>

    <!-- Search Bar -->
    <form class="relative max-w-xl mx-auto" method="GET" action="menu.php" role="search">
      <?php if ($active_cat > 0): ?>
        <input type="hidden" name="category" value="<?= $h((string)$active_cat) ?>">
      <?php endif; ?>
      <label for="menuSearch" class="sr-only">Search dishes</label>
      <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant text-xl pointer-events-none">search</span>
      <input id="menuSearch"
             class="w-full pl-12 pr-28 py-3.5 rounded-full bg-white border border-outline-variant text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 shadow-sm"
             type="search"
             name="search"
             value="<?= $search_safe ?>"
             placeholder="Search by name or description…"
             autocomplete="off">
      <button type="submit"
              class="absolute right-2 top-1/2 -translate-y-1/2 px-5 py-2 rounded-full bg-primary-container text-on-primary-container text-sm font-bold hover:bg-primary transition-colors">
        Search
      </button>
    </form>
    <?php if ($search_raw !== ''): ?>
      <p class="mt-3 text-sm text-on-surface-variant" role="status" aria-live="polite">
        <strong><?= count($menu_items) ?></strong> results for &ldquo;<strong><?= $search_safe ?></strong>&rdquo;
        &nbsp;&mdash;&nbsp;
        <a href="<?= $h(menu_url(['search' => ''])) ?>" class="text-primary-container font-semibold hover:underline">Clear</a>
      </p>
    <?php endif; ?>
  </div>
</section>

<!-- ======================================================
     CATEGORY FILTER RAIL
     ====================================================== -->
<div class="sticky top-16 z-30 bg-white/90 backdrop-blur-md border-b border-outline-variant shadow-sm">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center gap-2 overflow-x-auto py-3 scrollbar-none" role="list" aria-label="Filter by category">

      <a href="<?= $h(menu_url(['category' => ''])) ?>"
         class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-semibold transition-all
                <?= $active_cat === 0 ? 'bg-primary-container text-on-primary-container shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high' ?>"
         <?= $active_cat === 0 ? 'aria-current="true"' : '' ?>>
        All
      </a>

      <?php foreach ($categories as $cat): ?>
        <a href="<?= $h(menu_url(['category' => $cat['id']])) ?>"
           class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-semibold transition-all
                  <?= $active_cat === (int)$cat['id'] ? 'bg-primary-container text-on-primary-container shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high' ?>"
           <?= $active_cat === (int)$cat['id'] ? 'aria-current="true"' : '' ?>>
          <?= $h($cat['name']) ?>
        </a>
      <?php endforeach; ?>

    </div>
  </div>
</div>

<!-- ======================================================
     MENU ITEMS GRID
     ====================================================== -->
<main class="py-12 bg-surface" id="main-content" aria-label="Menu items">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

    <!-- Section header -->
    <?php if ($added_to_cart): ?>
      <div class="flex items-center justify-between gap-3 p-4 rounded-2xl mb-6 bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container" role="alert">
        <span class="flex items-center gap-2 text-sm font-semibold">
          <span class="material-symbols-outlined text-lg icon-filled">check_circle</span>
          Added to your cart!
        </span>
        <a href="cart.php" class="px-4 py-1.5 rounded-full bg-primary-container text-white text-xs font-bold hover:bg-primary">View Cart</a>
      </div>
    <?php endif; ?>

    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-xl font-extrabold text-on-surface"><?= $heading ?></h2>
        <p class="text-sm text-on-surface-variant mt-0.5">
          <?= count($menu_items) ?> <?= count($menu_items) === 1 ? 'dish' : 'dishes' ?> available
        </p>
      </div>
    </div>

    <!-- Grid -->
    <?php if (empty($menu_items)): ?>
      <div class="flex flex-col items-center justify-center py-20 text-center">
        <div class="w-20 h-20 rounded-full bg-surface-container flex items-center justify-center mb-5">
          <span class="material-symbols-outlined text-4xl text-on-surface-variant">search_off</span>
        </div>
        <h3 class="text-lg font-bold text-on-surface mb-2">
          <?= $search_raw !== '' ? 'No results found' : 'No dishes available' ?>
        </h3>
        <p class="text-sm text-on-surface-variant mb-6">
          <?= $search_raw !== '' ? 'Try a different search term.' : 'Check back soon — more dishes coming!' ?>
        </p>
        <a href="menu.php" class="px-6 py-2.5 rounded-full bg-primary-container text-on-primary-container text-sm font-bold hover:bg-primary transition-colors">
          View All Dishes
        </a>
      </div>

    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5" role="list">
        <?php foreach ($menu_items as $item):
          $img_file = !empty($item['image_path']) ? basename((string)$item['image_path']) : '';
          $has_img  = $img_file !== '' && is_file(__DIR__ . '/uploads/' . $img_file);
        ?>
        <article class="bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-card transition-all hover:-translate-y-0.5 group border border-outline-variant/40" role="listitem">
          <!-- Image -->
          <div class="relative h-44 bg-surface-container overflow-hidden">
            <?php if ($has_img): ?>
              <img src="<?= $h('uploads/' . $img_file) ?>"
                   alt="<?= $h($item['title']) ?>"
                   loading="lazy"
                   class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            <?php else: ?>
              <div class="w-full h-full flex flex-col items-center justify-center gap-2">
                <span class="text-5xl">🍽</span>
                <span class="text-xs text-on-surface-variant font-medium">Freshly Prepared</span>
              </div>
            <?php endif; ?>

            <!-- Category badge -->
            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-white/90 text-xs font-bold text-on-surface backdrop-blur-sm border border-white/50">
              <?= $h($item['category_name']) ?>
            </span>

            <!-- Available dot -->
            <span class="absolute top-3 right-3 flex items-center gap-1 px-2 py-0.5 rounded-full bg-white/90 backdrop-blur-sm text-xs font-medium text-on-surface">
              <span class="w-1.5 h-1.5 rounded-full bg-secondary-fixed-dim"></span>
              Available
            </span>
          </div>

          <!-- Body -->
          <div class="p-4">
            <h3 class="font-bold text-on-surface text-sm leading-snug mb-1 line-clamp-1 group-hover:text-primary-container transition-colors">
              <?= $h($item['title']) ?>
            </h3>
            <?php if (!empty($item['description'])): ?>
              <p class="text-xs text-on-surface-variant mb-3 line-clamp-2 leading-relaxed">
                <?= $h($item['description']) ?>
              </p>
            <?php endif; ?>
            <div class="flex items-center justify-between mt-auto pt-2 border-t border-surface-container">
              <span class="text-base font-extrabold text-primary-container">
                &#x20B9;<?= $h(number_format((float)$item['price'], 2)) ?>
              </span>
              <?php if ($orders_enabled): ?>
                <form method="POST" action="cart.php">
                  <?= csrf_field('cart') ?>
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="menu_item_id" value="<?= (int) $item['id'] ?>">
                  <input type="hidden" name="quantity" value="1">
                  <input type="hidden" name="return_to" value="menu">
                  <button type="submit"
                          class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-primary-container text-white text-xs font-bold hover:bg-primary transition-colors">
                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                    Add
                  </button>
                </form>
              <?php else: ?>
                <span class="text-xs text-on-surface-variant font-medium">In-Store</span>
              <?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</main>

<!-- Inside PFC Showcase (preserved from original) -->
<?php
$showcase_photos = [
    ['file' => 'pfc-dining.jpg', 'icon' => '🪑', 'title' => 'Warm & Inviting Dining', 'caption' => 'Bright, comfortable seating for quick lunches and relaxed family dinners.'],
    ['file' => 'pfc-kitchen.jpg', 'icon' => '🔥', 'title' => 'Freshly Cooked to Order', 'caption' => 'Every patty, wrap, and batch of fries is prepared hot on demand.'],
    ['file' => 'pfc-beverages.jpg', 'icon' => '🥤', 'title' => 'Chilled Shakes & Desserts', 'caption' => 'Hand-blended cold coffee and creamy sundaes to pair with any meal.'],
];
?>
<section class="py-14 bg-canvas">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10">
      <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Our Space &amp; Craft</span>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">Inside PFC Restaurant</h2>
      <p class="text-sm text-on-surface-variant mt-2">A look inside our kitchen, dining area, and signature favourites.</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
      <?php foreach ($showcase_photos as $photo):
        $photo_file = basename($photo['file']);
        $has_photo  = is_file(__DIR__ . '/uploads/' . $photo_file);
      ?>
      <article class="bg-white rounded-2xl overflow-hidden shadow-sm border border-outline-variant/40">
        <div class="h-44 bg-surface-container flex items-center justify-center overflow-hidden">
          <?php if ($has_photo): ?>
            <img src="<?= $h('uploads/' . $photo_file) ?>" alt="<?= $h($photo['title']) ?>" loading="lazy" class="w-full h-full object-cover">
          <?php else: ?>
            <span class="text-6xl"><?= $photo['icon'] ?></span>
          <?php endif; ?>
        </div>
        <div class="p-5">
          <h3 class="font-bold text-on-surface text-sm mb-1"><?= $h($photo['title']) ?></h3>
          <p class="text-xs text-on-surface-variant leading-relaxed"><?= $h($photo['caption']) ?></p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
