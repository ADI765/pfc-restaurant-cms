<?php
/**
 * index.php — PFC Homepage (Marketing Landing)
 * Stitch: PFC Home design
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/config/db.php';

$h = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

/* ── Fetch categories for carousel ── */
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name ASC");
if ($cat_stmt) {
    $cat_stmt->execute();
    $cat_result = $cat_stmt->get_result();
    while ($row = $cat_result->fetch_assoc()) $categories[] = $row;
    $cat_stmt->close();
}

/* ── Fetch top 4 available items (Popular Dishes) ── */
$popular = [];
$pop_stmt = $conn->prepare(
    "SELECT m.id, m.title, m.description, m.price, m.image_path, c.name AS category_name
     FROM menu_items m JOIN categories c ON c.id = m.category_id
     WHERE m.is_available = 1 ORDER BY m.id DESC LIMIT 4"
);
if ($pop_stmt) {
    $pop_stmt->execute();
    $pop_result = $pop_stmt->get_result();
    while ($row = $pop_result->fetch_assoc()) $popular[] = $row;
    $pop_stmt->close();
}

/* Category emojis fallback */
$cat_emojis = ['🍔','🍕','🍗','🌮','🍝','🥗','🥤','🍜','🍛','🥪'];

$pageTitle = 'PFC — Fresh Food Delivered Fast';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<!-- ======================================================
     HERO SECTION
     ====================================================== -->
<section class="relative min-h-[85vh] flex items-center justify-center overflow-hidden bg-canvas pt-16">

  <!-- Background blobs -->
  <div class="absolute top-0 right-0 w-96 h-96 rounded-full bg-primary-container/10 blur-3xl pointer-events-none"></div>
  <div class="absolute bottom-0 left-0 w-72 h-72 rounded-full bg-secondary-container/20 blur-3xl pointer-events-none"></div>

  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28 text-center">

    <!-- Eyebrow pill -->
    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-secondary-container/30 border border-secondary-container mb-6">
      <span class="w-2 h-2 rounded-full bg-secondary-fixed-dim animate-pulse"></span>
      <span class="text-xs font-bold text-on-secondary-container uppercase tracking-widest">Now Delivering Fresh Meals</span>
    </div>

    <!-- Headline -->
    <h1 class="text-4xl sm:text-5xl lg:text-[64px] font-extrabold text-on-surface leading-tight lg:leading-[1.1] tracking-tight mb-6">
      Freshly Crafted Food,<br>
      <span class="text-primary-container">Delivered Fast</span>
    </h1>

    <p class="text-on-surface-variant text-lg sm:text-xl max-w-2xl mx-auto mb-10 leading-relaxed">
      From signature burgers to crispy sides and chilled beverages &mdash; every item freshly prepared when you order.
    </p>

    <!-- CTA Buttons -->
    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
      <a href="menu.php"
         class="inline-flex items-center gap-2 px-8 py-4 rounded-full bg-primary-container text-on-primary-container font-bold text-base hover:bg-primary transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5">
        <span class="material-symbols-outlined text-xl" style="font-variation-settings:'FILL' 1">restaurant_menu</span>
        Browse Our Menu
      </a>
      <a href="about.php"
         class="inline-flex items-center gap-2 px-8 py-4 rounded-full bg-white text-on-surface font-bold text-base border border-outline-variant hover:bg-surface-container-low transition-all">
        Our Story
        <span class="material-symbols-outlined text-xl">arrow_forward</span>
      </a>
    </div>

    <!-- Stats bar -->
    <div class="mt-16 grid grid-cols-2 sm:grid-cols-4 gap-4 max-w-3xl mx-auto">
      <?php foreach ([
        ['50+', 'Menu Items'],
        ['1200+', 'Happy Customers'],
        ['99.4%', 'On-Time Service'],
        ['4.9/5', 'Customer Rating'],
      ] as [$num, $lbl]): ?>
      <div class="bg-white rounded-2xl px-4 py-5 shadow-sm text-center">
        <div class="text-2xl font-extrabold text-primary-container"><?= $num ?></div>
        <div class="text-xs text-on-surface-variant font-medium mt-1"><?= $lbl ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================
     CATEGORIES CAROUSEL
     ====================================================== -->
<?php if (!empty($categories)): ?>
<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-end justify-between mb-8">
      <div>
        <span class="text-xs font-bold uppercase tracking-widest text-primary-container">What We Serve</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">Browse by Category</h2>
      </div>
      <a href="menu.php" class="hidden sm:flex items-center gap-1 text-sm font-semibold text-primary-container hover:text-primary transition-colors">
        View all <span class="material-symbols-outlined text-base">chevron_right</span>
      </a>
    </div>
    <div class="flex flex-wrap gap-3">
      <?php foreach ($categories as $i => $cat): ?>
      <a href="menu.php?category=<?= (int)$cat['id'] ?>"
         class="flex items-center gap-2.5 px-5 py-3 rounded-full bg-surface-container hover:bg-secondary-container/30 hover:text-on-secondary-container border border-outline-variant transition-all group font-medium text-sm">
        <span class="text-xl"><?= $cat_emojis[$i % count($cat_emojis)] ?></span>
        <?= $h($cat['name']) ?>
        <span class="material-symbols-outlined text-sm text-on-surface-variant group-hover:text-on-secondary-container transition-colors">arrow_forward</span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ======================================================
     PROMO BANNERS
     ====================================================== -->
<section class="py-14 bg-canvas">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

      <!-- Banner 1 — Gold -->
      <div class="relative overflow-hidden rounded-2xl bg-secondary-container p-8 flex flex-col justify-between min-h-[180px]">
        <div class="absolute -right-6 -bottom-6 text-[100px] leading-none opacity-20">🌟</div>
        <span class="text-xs font-bold uppercase tracking-widest text-on-secondary-container">Limited Offer</span>
        <div>
          <div class="text-3xl font-extrabold text-on-secondary-container mb-1">Buy 1 Get 1</div>
          <p class="text-sm text-on-secondary-container/80">On selected combos every weekend.</p>
        </div>
        <a href="menu.php" class="inline-flex items-center gap-1 mt-4 text-sm font-bold text-on-secondary-container border-b border-on-secondary-container/40 w-fit">
          Order Now <span class="material-symbols-outlined text-sm">arrow_forward</span>
        </a>
      </div>

      <!-- Banner 2 — White -->
      <div class="relative overflow-hidden rounded-2xl bg-white border border-outline-variant p-8 flex flex-col justify-between min-h-[180px] shadow-sm">
        <div class="absolute -right-6 -bottom-6 text-[100px] leading-none opacity-10">🔥</div>
        <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Flash Deal</span>
        <div>
          <div class="text-3xl font-extrabold text-on-surface mb-1">15% Off</div>
          <p class="text-sm text-on-surface-variant">Your first order of the day, every weekday.</p>
        </div>
        <a href="menu.php" class="inline-flex items-center gap-1 mt-4 text-sm font-bold text-primary-container border-b border-primary-container/30 w-fit">
          Grab Deal <span class="material-symbols-outlined text-sm">arrow_forward</span>
        </a>
      </div>

      <!-- Banner 3 — Red -->
      <div class="relative overflow-hidden rounded-2xl bg-primary-container p-8 flex flex-col justify-between min-h-[180px]">
        <div class="absolute -right-6 -bottom-6 text-[100px] leading-none opacity-20">🍕</div>
        <span class="text-xs font-bold uppercase tracking-widest text-on-primary-container/80">Weekend Special</span>
        <div>
          <div class="text-3xl font-extrabold text-on-primary-container mb-1">20% Off</div>
          <p class="text-sm text-on-primary-container/80">On all family meal boxes this weekend.</p>
        </div>
        <a href="menu.php" class="inline-flex items-center gap-1 mt-4 text-sm font-bold text-on-primary-container border-b border-on-primary-container/40 w-fit">
          See Menu <span class="material-symbols-outlined text-sm">arrow_forward</span>
        </a>
      </div>

    </div>
  </div>
</section>

<!-- ======================================================
     POPULAR DISHES (real DB data)
     ====================================================== -->
<?php if (!empty($popular)): ?>
<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-end justify-between mb-8">
      <div>
        <span class="text-xs font-bold uppercase tracking-widest text-primary-container">From Our Kitchen</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">Popular Dishes</h2>
      </div>
      <a href="menu.php" class="hidden sm:flex items-center gap-1 text-sm font-semibold text-primary-container hover:text-primary transition-colors">
        Full Menu <span class="material-symbols-outlined text-base">chevron_right</span>
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($popular as $item):
        $img_file = !empty($item['image_path']) ? basename((string)$item['image_path']) : '';
        $has_img  = $img_file !== '' && is_file(__DIR__ . '/uploads/' . $img_file);
      ?>
      <article class="bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-card transition-all hover:-translate-y-1 group">
        <!-- Image -->
        <div class="relative h-44 bg-surface-container overflow-hidden">
          <?php if ($has_img): ?>
            <img src="<?= $h('uploads/' . $img_file) ?>"
                 alt="<?= $h($item['title']) ?>"
                 loading="lazy"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          <?php else: ?>
            <div class="w-full h-full flex items-center justify-center">
              <span class="text-6xl">🍽</span>
            </div>
          <?php endif; ?>
          <!-- Category badge -->
          <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-white/90 text-xs font-bold text-on-surface backdrop-blur-sm">
            <?= $h($item['category_name']) ?>
          </span>
        </div>

        <!-- Body -->
        <div class="p-4">
          <h3 class="font-bold text-on-surface text-sm leading-tight mb-1 line-clamp-1"><?= $h($item['title']) ?></h3>
          <?php if (!empty($item['description'])): ?>
            <p class="text-xs text-on-surface-variant mb-3 line-clamp-2"><?= $h($item['description']) ?></p>
          <?php endif; ?>
          <div class="flex items-center justify-between mt-auto">
            <span class="text-base font-extrabold text-primary-container">
              &#x20B9;<?= $h(number_format((float)$item['price'], 2)) ?>
            </span>
            <a href="menu.php"
               class="text-xs font-bold text-on-surface-variant hover:text-primary-container transition-colors flex items-center gap-0.5">
              View <span class="material-symbols-outlined text-sm">arrow_forward</span>
            </a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ======================================================
     TESTIMONIALS (static)
     ====================================================== -->
<section class="py-16 bg-canvas">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10">
      <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Reviews</span>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">What Our Customers Say</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <?php foreach ([
        ['Priya S.', 'The burgers here are absolutely incredible! Crispy, juicy, and so flavourful. Best fast food in town.', '4.9'],
        ['Rahul M.', 'Super fast service and always fresh. The peri-peri fries are my go-to every single visit.', '5.0'],
        ['Anjali K.', 'Love the quality and variety. The cold coffee is a perfect pairing with their combo meals!', '4.8'],
      ] as [$name, $review, $rating]): ?>
      <div class="bg-white rounded-2xl p-6 shadow-sm border border-outline-variant">
        <div class="flex items-center gap-1 mb-3">
          <?php for ($s = 0; $s < 5; $s++): ?>
          <span class="material-symbols-outlined text-secondary-container text-base" style="font-variation-settings:'FILL' 1">star</span>
          <?php endfor; ?>
          <span class="text-xs font-bold text-on-surface-variant ml-1"><?= $rating ?></span>
        </div>
        <p class="text-sm text-on-surface-variant leading-relaxed mb-4">&ldquo;<?= $review ?>&rdquo;</p>
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-full bg-secondary-container flex items-center justify-center">
            <span class="text-xs font-bold text-on-secondary-container"><?= substr($name, 0, 1) ?></span>
          </div>
          <span class="text-sm font-semibold text-on-surface"><?= $name ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================
     GOLDEN CTA BANNER
     ====================================================== -->
<section class="py-16 bg-white">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-3xl bg-secondary-container p-10 sm:p-14 text-center">
      <div class="absolute -top-10 -left-10 w-40 h-40 rounded-full bg-secondary-fixed-dim/30 blur-2xl pointer-events-none"></div>
      <div class="absolute -bottom-10 -right-10 w-40 h-40 rounded-full bg-secondary-fixed-dim/30 blur-2xl pointer-events-none"></div>
      <span class="text-xs font-bold uppercase tracking-widest text-on-secondary-container/70">Ready to Order?</span>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-on-secondary-container mt-2 mb-4">
        Great Food, Every Single Time
      </h2>
      <p class="text-on-secondary-container/80 text-base mb-8 max-w-lg mx-auto">
        Browse our full menu and discover your new favourite dish today.
      </p>
      <a href="menu.php"
         class="inline-flex items-center gap-2 px-8 py-4 rounded-full bg-on-secondary-container text-secondary-container font-bold text-base hover:opacity-90 transition-all shadow-lg">
        <span class="material-symbols-outlined text-xl" style="font-variation-settings:'FILL' 1">restaurant_menu</span>
        Explore the Full Menu
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
