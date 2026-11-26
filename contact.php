<?php
/**
 * contact.php — Contact & inquiry page for PFC Restaurant
 * Stack: Plain PHP 8  |  No frameworks
 */

$h = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

$name    = '';
$email   = '';
$subject = '';
$message = '';
$flash   = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    $errors = [];
    if ($name === '') {
        $errors[] = 'Please enter your name.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($message === '' || strlen($message) < 5) {
        $errors[] = 'Please enter a message (at least 5 characters).';
    }

    if (empty($errors)) {
        $flash = [
            'type' => 'success',
            'msg'  => 'Thank you, ' . $name . '! Your inquiry has been received. Our team will get back to you at ' . $email . ' soon.',
        ];
        $name = $email = $subject = $message = '';
    } else {
        $flash = [
            'type' => 'error',
            'msg'  => implode(' ', $errors),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — PFC Restaurant</title>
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
            <a href="about.php" class="nav-link">About</a>
            <a href="contact.php" class="nav-link active" aria-current="page">Contact</a>
            <a href="admin/login.php" class="nav-link">Admin</a>
        </nav>
    </div>
</header>

<section class="page-hero" aria-label="Contact PFC Restaurant hero">
    <div class="container">
        <span class="page-hero__eyebrow">Get In Touch</span>
        <h1 class="page-hero__title">Visit &amp; Contact PFC</h1>
        <p class="page-hero__sub">Questions, bulk party orders, or feedback? We&rsquo;d love to hear from you.</p>
    </div>
</section>

<main class="menu-section" id="main-content" role="main">
    <div class="container">
        <div class="contact-layout">

            <!-- Left: Restaurant Info -->
            <section class="about-card" aria-labelledby="info-heading">
                <h2 class="about-card__title" id="info-heading">Restaurant Info</h2>
                <p class="showcase-card__caption">
                    Drop by for dine-in or takeaway, or reach out using the details below.
                </p>

                <div class="contact-info-list">
                    <div class="contact-info-item">
                        <div class="contact-info-item__label">Address</div>
                        <div class="contact-info-item__value">
                            14 Food Court Avenue, University Road, Sector 12
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-item__label">Opening Hours</div>
                        <div class="contact-info-item__value">
                            Monday &ndash; Sunday: 10:30 AM &ndash; 11:00 PM
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-item__label">Phone</div>
                        <div class="contact-info-item__value">+91 98765 43210</div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-item__label">Email</div>
                        <div class="contact-info-item__value">hello@pfcrestaurant.example</div>
                    </div>
                </div>
            </section>

            <!-- Right: Inquiry Form -->
            <section class="about-card" aria-labelledby="form-heading">
                <h2 class="about-card__title" id="form-heading">Send an Inquiry or Feedback</h2>

                <?php if ($flash !== null): ?>
                    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="alert" aria-live="polite">
                        <?= $flash['type'] === 'success' ? '✅' : '❌' ?>
                        <?= $h($flash['msg']) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="contact.php" novalidate aria-label="Contact inquiry form">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="contact-name">
                                Your Name <span style="color:var(--color-primary)">*</span>
                            </label>
                            <input
                                id="contact-name"
                                class="form-control"
                                type="text"
                                name="name"
                                value="<?= $h($name) ?>"
                                placeholder="e.g. Adarsh Sharma"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="contact-email">
                                Email Address <span style="color:var(--color-primary)">*</span>
                            </label>
                            <input
                                id="contact-email"
                                class="form-control"
                                type="email"
                                name="email"
                                value="<?= $h($email) ?>"
                                placeholder="you@example.com"
                                maxlength="120"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="contact-subject">Subject</label>
                        <input
                            id="contact-subject"
                            class="form-control"
                            type="text"
                            name="subject"
                            value="<?= $h($subject) ?>"
                            placeholder="e.g. Party Combo Inquiry / Feedback"
                            maxlength="150"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="contact-message">
                            Message <span style="color:var(--color-primary)">*</span>
                        </label>
                        <textarea
                            id="contact-message"
                            class="form-control"
                            name="message"
                            rows="4"
                            placeholder="Write your message here…"
                            maxlength="1000"
                            required
                        ><?= $h($message) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Send Message</button>
                </form>
            </section>

        </div>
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
