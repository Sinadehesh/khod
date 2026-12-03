<?php
$s = site_info();
$car = current_car();
$cats = categories();
$cust = current_customer();
$title = $meta['title'] ? $meta['title'] . ' | ' . $s['name'] : $s['name'] . ' | ' . $s['tagline'];
$desc = $meta['description'] ?: 'فروشگاه تخصصی لنت ترمز، شمع و وایر شمع خودروهای ایرانی و چینی. انتخاب قطعه بر اساس خودرو یا کد فنی، تضمین اصالت و ارسال به سراسر ایران.';
$data = [
    'csrf' => csrf_token(),
    'car' => $car ? ['id' => (int) $car['id'], 'label' => vehicle_label($car)] : null,
];
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex"><?php endif ?>
<?php if ($meta['canonical']): ?><link rel="canonical" href="<?= e(base_url() . $meta['canonical']) ?>"><?php endif ?>
<meta property="og:type" content="<?= e($meta['og_type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e($s['name']) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if (!empty($meta['image'])): ?><meta property="og:image" content="<?= e($meta['image']) ?>"><?php endif ?>
<meta name="theme-color" content="#0a0f1e">
<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/Vazirmatn-wght.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<?= $meta['head'] ?? '' ?>
</head>
<body class="pg-<?= e($meta['page']) ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs><?= art_sprite() ?></defs><?= icon_sprite() ?></svg>
<a class="skip" href="#main">رفتن به محتوای اصلی</a>

<header class="hdr" data-hdr>
  <div class="wrap hdr-row">
    <a class="logo" href="/" aria-label="<?= e($s['name']) ?> - صفحه اصلی">
      <?= logo_mark() ?><span><b><?= e($s['name']) ?></b><small><?= e($s['brand']) ?></small></span>
    </a>
    <form class="search" action="/shop" role="search" data-search>
      <label class="sr" for="q">جستجو</label>
      <input id="q" name="q" type="search" autocomplete="off" value="<?= e($_GET['q'] ?? '') ?>"
             placeholder="نام قطعه، خودرو یا کد فنی… مثلاً لنت ۴۰۵" aria-autocomplete="list" aria-controls="suggest">
      <button type="submit" aria-label="جستجو"><?= icon('search') ?></button>
      <div class="suggest" id="suggest" role="listbox" hidden></div>
    </form>
    <button class="car-chip<?= $car ? ' set' : '' ?>" type="button" data-open-car>
      <?= icon('car') ?><span data-car-label><?= $car ? e(vehicle_label($car)) : 'انتخاب خودرو' ?></span>
    </button>
    <a class="hdr-btn hide-sm" href="<?= $cust ? '/account' : '/login' ?>" aria-label="حساب کاربری"><?= icon('user') ?></a>
    <a class="hdr-btn cart-btn" href="/cart" aria-label="سبد خرید"><?= icon('cart') ?><span class="count" data-cart-count hidden>0</span></a>
  </div>
  <nav class="wrap cat-nav" aria-label="دسته‌بندی‌ها">
    <?php foreach ($cats as $c): ?>
      <a href="/c/<?= e($c['slug']) ?>"<?= $path === '/c/' . $c['slug'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
    <?php endforeach ?>
    <a href="/wholesale" class="accent"><?= icon('store') ?>خرید عمده و همکاری</a>
    <a href="/track">پیگیری سفارش</a>
  </nav>
</header>

<main id="main"><?= $content ?></main>

<footer class="ftr">
  <div class="wrap ftr-grid">
    <div class="ftr-about">
      <a class="logo light" href="/"><?= logo_mark() ?><span><b><?= e($s['name']) ?></b><small><?= e($s['brand']) ?></small></span></a>
      <p><?= e($s['about']) ?></p>
      <div class="social">
        <?php if ($s['instagram']): ?><a href="https://instagram.com/<?= e(ltrim($s['instagram'], '@')) ?>" rel="noopener" aria-label="اینستاگرام"><?= icon('insta') ?></a><?php endif ?>
        <?php if ($s['telegram']): ?><a href="https://t.me/<?= e(ltrim($s['telegram'], '@')) ?>" rel="noopener" aria-label="تلگرام"><?= icon('telegram') ?></a><?php endif ?>
        <?php if ($s['whatsapp']): ?><a href="https://wa.me/<?= e(preg_replace('/^0/', '98', phone_norm($s['whatsapp']))) ?>" rel="noopener" aria-label="واتساپ"><?= icon('chat') ?></a><?php endif ?>
      </div>
    </div>
    <div>
      <h2>فروشگاه</h2>
      <ul><?php foreach ($cats as $c): ?><li><a href="/c/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a></li><?php endforeach ?></ul>
    </div>
    <div>
      <h2>راهنما</h2>
      <ul>
        <li><a href="/wholesale">خرید عمده و همکاری</a></li>
        <li><a href="/track">پیگیری سفارش</a></li>
        <li><a href="/about">درباره ما</a></li>
        <li><a href="/terms">قوانین و شرایط</a></li>
        <li><a href="/contact">تماس با ما</a></li>
      </ul>
    </div>
    <div class="ftr-contact">
      <h2>تماس</h2>
      <ul>
        <?php if ($s['phone']): ?><li><?= icon('phone') ?><a href="tel:<?= e(en_digits($s['phone'])) ?>" dir="ltr"><?= e(fa($s['phone'])) ?></a></li><?php endif ?>
        <?php if ($s['mobile']): ?><li><?= icon('phone') ?><a href="tel:<?= e(en_digits($s['mobile'])) ?>" dir="ltr"><?= e(fa($s['mobile'])) ?></a></li><?php endif ?>
        <?php if ($s['address']): ?><li><?= icon('pin') ?><span><?= e($s['address']) ?></span></li><?php endif ?>
        <?php if ($s['hours']): ?><li><?= icon('clock') ?><span><?= e($s['hours']) ?></span></li><?php endif ?>
        <?php if (!$s['phone'] && !$s['mobile'] && !$s['address']): ?><li><span>اطلاعات تماس به‌زودی</span></li><?php endif ?>
      </ul>
      <?php if ($s['enamad']): ?><div class="trust-seal"><?= $s['enamad'] ?></div><?php endif ?>
    </div>
  </div>
  <div class="wrap ftr-base">
    <span>© <?= fa(gregorian_to_jalali((int) date('Y'), (int) date('n'), (int) date('j'))[0]) ?> <?= e($s['legal_name']) ?></span>
    <span>تمام قیمت‌ها به تومان است.</span>
  </div>
</footer>

<nav class="tabbar" aria-label="ناوبری سریع">
  <a href="/"<?= $path === '/' ? ' aria-current="page"' : '' ?>><?= icon('home') ?><span>خانه</span></a>
  <a href="/shop"<?= $path === '/shop' || str_starts_with($path, '/c/') ? ' aria-current="page"' : '' ?>><?= icon('grid') ?><span>قطعات</span></a>
  <button type="button" data-open-car><?= icon('car') ?><span>خودروی من</span></button>
  <a href="/cart"<?= $path === '/cart' ? ' aria-current="page"' : '' ?>><?= icon('cart') ?><span>سبد</span><i class="count" data-cart-count hidden>0</i></a>
  <a href="<?= $cust ? '/account' : '/login' ?>"><?= icon('user') ?><span>حساب</span></a>
</nav>

<dialog class="sheet" id="carDialog" aria-labelledby="carDialogTitle">
  <div class="sheet-in">
    <div class="sheet-head">
      <h2 id="carDialogTitle"><?= icon('car') ?>خودروی شما چیست؟</h2>
      <button class="icon-btn" type="button" data-close aria-label="بستن"><?= icon('x') ?></button>
    </div>
    <p class="muted">با انتخاب خودرو فقط قطعات سازگار را می‌بینید و کنار هر محصول نشان «مناسب خودروی شما» می‌آید.</p>
    <?= carpick($car) ?>
    <?php if ($car): ?><a class="link-btn" href="/shop?car=0">حذف خودروی انتخاب‌شده</a><?php endif ?>
  </div>
</dialog>

<div class="toasts" aria-live="polite" data-toasts></div>
<script type="application/json" id="kn-data"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
