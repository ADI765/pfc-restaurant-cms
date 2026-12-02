<?php
/**
 * Admin top header bar — fixed, sits to the right of the sidebar.
 * Pass $pageTitle before including this file.
 */
$pageTitle = $pageTitle ?? 'Admin';
?>

<!-- ===== ADMIN HEADER ===== -->
<header class="fixed top-0 left-64 right-0 h-16 bg-[#fcf9f8]/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.05)] z-40 px-6 flex items-center justify-between">

  <!-- Page title -->
  <div>
    <h1 class="text-base font-bold text-[#1c1b1b] leading-tight"><?= htmlspecialchars($pageTitle) ?></h1>
    <p class="text-xs text-[#5e3f3b]">PFC Restaurant &rsaquo; <?= htmlspecialchars($pageTitle) ?></p>
  </div>

  <!-- Right: quick search + notifications + avatar -->
  <div class="flex items-center gap-3">

    <!-- Search (links to items) -->
    <a href="items.php"
       class="hidden md:flex items-center gap-2 pl-3 pr-5 py-2 rounded-full bg-white text-[#5e3f3b] text-sm shadow-sm hover:shadow-md transition-shadow w-56">
      <span class="material-symbols-outlined text-[18px]">search</span>
      <span class="text-xs text-[#5e3f3b]">Search...</span>
    </a>

    <!-- Notifications bell (decorative) -->
    <button class="relative w-9 h-9 rounded-full bg-white flex items-center justify-center text-[#5e3f3b] hover:bg-[#ebe7e7] transition-colors shadow-sm" type="button">
      <span class="material-symbols-outlined text-[20px]">notifications</span>
      <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#E50914]"></span>
    </button>

    <!-- Avatar -->
    <div class="flex items-center gap-2">
      <div class="w-8 h-8 rounded-full bg-[#E50914] flex items-center justify-center">
        <span class="material-symbols-outlined text-white text-[16px]" style="font-variation-settings:'FILL' 1">person</span>
      </div>
      <span class="hidden sm:block text-sm font-semibold text-[#1c1b1b]">
        <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
      </span>
    </div>
  </div>
</header>
