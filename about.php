<?php
/**
 * about.php — About PFC Restaurant
 * Stack: Plain PHP 8  |  No frameworks
 */

$h = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

$pillars = [
    [
        'icon' => '🥬',
        'title' => 'Fresh Ingredients',
        'desc'  => 'Crisp farm-fresh vegetables, quality potatoes, and spice blends prepared fresh every morning.',
    ],
    [
        'icon' => '⚡',
        'title' => 'Cooked to Order',
        'desc'  => 'Every burger, wrap, and batch of peri-peri fries is served piping hot without long waits.',
    ],
    [
        'icon' => '💛',
        'title' => 'Honest Value',
        'desc'  => 'Generous portions and combo meals priced fairly for students, families, and everyday cravings.',
    ],
];

$menu_highlights = [
    [
        'name' => 'Burgers & Wraps',
        'desc' => 'Crispy spiced patties, char-grilled paneer wraps, and signature house sauces in toasted buns.',
    ],
    [
        'name' => 'Sides & Snacks',
        'desc' => 'Golden French fries, peri-peri seasoned fries, and molten cheesy garlic bites.',
    ],
    [
        'name' => 'Beverages & Desserts',
        'desc' => 'Chilled blended cold coffee and creamy Oreo crunch sundaes to finish on a sweet note.',
    ],
    [
        'name' => 'PFC Combos & Meals',
        'desc' => 'Complete single meals and shareable family snack boxes built for value.',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — PFC Restaurant</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="site-nav" role="banner">
    <div class="site-nav__inner">
        <a href="index.php" class="site-nav__brand">
            <span class="site-nav__title">🍽 PFC Restaurant</span>
        </a>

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
            <a href="index.php" class="nav-link">Menu</a>
            <a href="about.php" class="nav-link active" aria-current="page">About</a>
            <a href="contact.php" class="nav-link">Contact</a>
            <a href="admin/login.php" class="nav-link">Admin</a>
        </nav>
    </div>
</header>

<section class="page-hero" aria-label="About PFC Restaurant hero">
    <div class="container">
        <span class="page-hero__eyebrow">Our Story</span>
        <h1 class="page-hero__title">About PFC Restaurant</h1>
        <p class="page-hero__sub">Bold flavours, crisp textures, and warm hospitality every day.</p>
    </div>
</section>

<main class="menu-section" id="main-content" role="main">
    <div class="container">

        <div class="about-grid">
            <article class="about-card">
                <h2 class="about-card__title">Crafted for Everyday Cravings</h2>
                <p class="about-card__text">
                    PFC Restaurant started with a simple goal: serve hot, flavour-packed comfort food made
                    from dependable ingredients at prices everyone can enjoy. From our signature crispy burgers
                    and spiced paneer wraps to our peri-peri fries and cold coffees, every item is prepared
                    fresh when you order.
                </p>
            </article>

            <article class="about-card">
                <h2 class="about-card__title">Quality &amp; Kitchen Standards</h2>
                <p class="about-card__text">
                    Our kitchen follows strict hygiene, temperature, and oil-quality checks throughout the day.
                    Whether you stop by for a quick bite between classes or pick up a family snack box for
                    the evening, you get consistent taste and friendly service every single visit.
                </p>
            </article>
        </div>

        <section class="mt-8" aria-labelledby="pillars-heading">
            <h2 class="menu-section__heading mb-6" id="pillars-heading">What Sets Us Apart</h2>
            <div class="showcase-grid">
                <?php foreach ($pillars as $pillar): ?>
                    <article class="showcase-card">
                        <div class="showcase-card__body">
                            <span class="showcase-card__placeholder-icon" aria-hidden="true"><?= $pillar['icon'] ?></span>
                            <h3 class="showcase-card__title mt-3"><?= $h($pillar['title']) ?></h3>
                            <p class="showcase-card__caption"><?= $h($pillar['desc']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="mt-8" aria-labelledby="cats-heading">
            <div class="menu-section__header">
                <h2 class="menu-section__heading" id="cats-heading">Explore Our Menu Categories</h2>
                <a href="index.php" class="btn btn-primary btn-sm">Browse Full Menu</a>
            </div>

            <div class="category-highlights">
                <?php foreach ($menu_highlights as $cat): ?>
                    <article class="category-highlight-card">
                        <span class="menu-card__category">Category</span>
                        <h3 class="menu-card__title"><?= $h($cat['name']) ?></h3>
                        <p class="showcase-card__caption"><?= $h($cat['desc']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

    </div>
</main>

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
