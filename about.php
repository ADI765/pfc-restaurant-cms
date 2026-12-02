<?php
/**
 * about.php — PFC About Us Page
 * Stitch: PFC About Us design
 * Stack: Plain PHP 8 | No frameworks
 *
 * ALL PHP data arrays preserved from original.
 */
require_once __DIR__ . '/config/db.php';
$h = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

$pillars = [
    ['icon' => 'eco',          'title' => 'Fresh Ingredients',
     'desc' => 'Crisp farm-fresh vegetables, quality potatoes, and spice blends prepared fresh every morning.'],
    ['icon' => 'bolt',         'title' => 'Cooked to Order',
     'desc' => 'Every burger, wrap, and batch of peri-peri fries is served piping hot without long waits.'],
    ['icon' => 'favorite',     'title' => 'Honest Value',
     'desc' => 'Generous portions and combo meals priced fairly for students, families, and everyday cravings.'],
    ['icon' => 'shield',       'title' => 'Kitchen Hygiene',
     'desc' => 'Strict temperature, oil-quality, and hygiene checks ensure consistent taste every single visit.'],
];

$menu_highlights = [
    ['name' => 'Burgers & Wraps', 'desc' => 'Crispy spiced patties, char-grilled paneer wraps, and signature house sauces in toasted buns.', 'icon' => '🍔'],
    ['name' => 'Sides & Snacks',  'desc' => 'Golden French fries, peri-peri seasoned fries, and molten cheesy garlic bites.', 'icon' => '🍟'],
    ['name' => 'Beverages & Desserts', 'desc' => 'Chilled blended cold coffee and creamy Oreo crunch sundaes to finish on a sweet note.', 'icon' => '🥤'],
    ['name' => 'PFC Combos & Meals', 'desc' => 'Complete single meals and shareable family snack boxes built for value.', 'icon' => '🍱'],
];

$pageTitle = 'About Us — PFC Restaurant';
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
<section class="pt-28 pb-16 bg-canvas">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-secondary-container/30 border border-secondary-container mb-6">
      <span class="text-xs font-bold text-on-secondary-container uppercase tracking-widest">Our Story</span>
    </div>
    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-on-surface tracking-tight mb-4">
      Bold Flavours, Crisp Textures,<br><span class="text-primary-container">Warm Hospitality</span>
    </h1>
    <p class="text-on-surface-variant text-base sm:text-lg max-w-2xl mx-auto leading-relaxed">
      PFC Restaurant started with a simple goal: serve hot, flavour-packed comfort food made from dependable ingredients at prices everyone can enjoy.
    </p>
  </div>
</section>

<!-- ======================================================
     TWO-COL STORY SECTION
     ====================================================== -->
<section class="py-14 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

      <div class="bg-surface-container-lowest rounded-2xl p-8 border border-outline-variant/40 shadow-sm">
        <div class="w-11 h-11 rounded-full bg-secondary-container/30 flex items-center justify-center mb-5">
          <span class="material-symbols-outlined text-on-secondary-container text-2xl" style="font-variation-settings:'FILL' 1">local_fire_department</span>
        </div>
        <h2 class="text-xl font-extrabold text-on-surface mb-3">Crafted for Everyday Cravings</h2>
        <p class="text-sm text-on-surface-variant leading-relaxed">
          From our signature crispy burgers and spiced paneer wraps to our peri-peri fries and cold coffees, every item is prepared fresh when you order. We believe great food shouldn't come at a premium.
        </p>
      </div>

      <div class="bg-surface-container-lowest rounded-2xl p-8 border border-outline-variant/40 shadow-sm">
        <div class="w-11 h-11 rounded-full bg-primary-fixed/30 flex items-center justify-center mb-5">
          <span class="material-symbols-outlined text-primary-container text-2xl" style="font-variation-settings:'FILL' 1">verified</span>
        </div>
        <h2 class="text-xl font-extrabold text-on-surface mb-3">Quality &amp; Kitchen Standards</h2>
        <p class="text-sm text-on-surface-variant leading-relaxed">
          Our kitchen follows strict hygiene, temperature, and oil-quality checks throughout the day. Whether you stop by for a quick bite or pick up a family snack box, you get consistent taste every single visit.
        </p>
      </div>

    </div>
  </div>
</section>

<!-- ======================================================
     STATISTICS BAR (Stitch numbers)
     ====================================================== -->
<section class="py-10 bg-primary-container">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-6 text-center">
      <?php foreach ([
        ['1,200+', 'Partner Kitchens'],
        ['2.5M+',  'Deliveries Made'],
        ['99.4%',  'On-Time Service'],
        ['4.9/5',  'Customer Rating'],
      ] as [$num, $lbl]): ?>
      <div>
        <div class="text-3xl sm:text-4xl font-extrabold text-on-primary-container"><?= $num ?></div>
        <div class="text-xs font-bold text-on-primary-container/70 uppercase tracking-wider mt-1"><?= $lbl ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================
     MISSION + VISION CARDS
     ====================================================== -->
<section class="py-14 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10">
      <span class="text-xs font-bold uppercase tracking-widest text-primary-container">What Drives Us</span>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">Mission &amp; Vision</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

      <div class="relative overflow-hidden rounded-2xl bg-secondary-container p-8">
        <div class="absolute -right-6 -bottom-6 text-[80px] leading-none opacity-10">🎯</div>
        <span class="text-xs font-bold uppercase tracking-widest text-on-secondary-container/70 mb-3 block">Our Mission</span>
        <h3 class="text-xl font-extrabold text-on-secondary-container mb-3">Make Great Food Accessible</h3>
        <p class="text-sm text-on-secondary-container/80 leading-relaxed">
          Deliver restaurant-quality, freshly prepared food to every customer at honest prices — combining bold flavours with speed and reliability.
        </p>
      </div>

      <div class="relative overflow-hidden rounded-2xl bg-surface-container-lowest border border-outline-variant p-8 shadow-sm">
        <div class="absolute -right-6 -bottom-6 text-[80px] leading-none opacity-5">🌟</div>
        <span class="text-xs font-bold uppercase tracking-widest text-primary-container mb-3 block">Our Vision</span>
        <h3 class="text-xl font-extrabold text-on-surface mb-3">Be the Neighbourhood's Favourite</h3>
        <p class="text-sm text-on-surface-variant leading-relaxed">
          Become the most-loved, most-trusted fast-food destination in every neighbourhood we serve — through consistent quality and genuine hospitality.
        </p>
      </div>

    </div>
  </div>
</section>

<!-- ======================================================
     WHY CHOOSE PFC (Pillars)
     ====================================================== -->
<section class="py-14 bg-canvas">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10">
      <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Why PFC?</span>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">What Sets Us Apart</h2>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($pillars as $pillar): ?>
      <div class="bg-white rounded-2xl p-6 shadow-sm border border-outline-variant/40 text-center">
        <div class="w-12 h-12 rounded-full bg-surface-container mx-auto flex items-center justify-center mb-4">
          <span class="material-symbols-outlined text-primary-container text-2xl" style="font-variation-settings:'FILL' 1"><?= $pillar['icon'] ?></span>
        </div>
        <h3 class="font-bold text-on-surface text-sm mb-2"><?= $h($pillar['title']) ?></h3>
        <p class="text-xs text-on-surface-variant leading-relaxed"><?= $h($pillar['desc']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================
     MENU HIGHLIGHTS
     ====================================================== -->
<section class="py-14 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-end justify-between mb-8">
      <div>
        <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Explore</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">Menu Categories</h2>
      </div>
      <a href="menu.php" class="hidden sm:flex items-center gap-1 px-5 py-2.5 rounded-full bg-primary-container text-on-primary-container text-sm font-bold hover:bg-primary transition-all">
        Browse Full Menu
        <span class="material-symbols-outlined text-base">arrow_forward</span>
      </a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($menu_highlights as $cat): ?>
      <a href="menu.php" class="group bg-surface-container-lowest rounded-2xl p-6 border border-outline-variant/40 shadow-sm hover:shadow-card hover:-translate-y-0.5 transition-all block">
        <div class="text-3xl mb-4"><?= $cat['icon'] ?></div>
        <h3 class="font-bold text-on-surface text-sm mb-2 group-hover:text-primary-container transition-colors"><?= $h($cat['name']) ?></h3>
        <p class="text-xs text-on-surface-variant leading-relaxed"><?= $h($cat['desc']) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================
     GOLDEN CTA BANNER
     ====================================================== -->
<section class="py-14 bg-canvas">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-3xl bg-secondary-container p-10 sm:p-14 text-center">
      <div class="absolute -top-10 -left-10 w-40 h-40 rounded-full bg-secondary-fixed-dim/30 blur-2xl pointer-events-none"></div>
      <h2 class="text-3xl font-extrabold text-on-secondary-container mb-3">Ready to Experience PFC?</h2>
      <p class="text-on-secondary-container/80 text-sm mb-7 max-w-lg mx-auto">Swing by our restaurant or explore our full menu online. Great food, every single time.</p>
      <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
        <a href="menu.php"
           class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-on-secondary-container text-secondary-container font-bold text-sm hover:opacity-90 transition-all shadow-lg">
          <span class="material-symbols-outlined text-lg" style="font-variation-settings:'FILL' 1">restaurant_menu</span>
          Explore Menu
        </a>
        <a href="contact.php"
           class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-transparent border-2 border-on-secondary-container text-on-secondary-container font-bold text-sm hover:bg-on-secondary-container/10 transition-all">
          Contact Us
        </a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
