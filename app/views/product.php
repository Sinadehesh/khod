<?php
/** @var array $p @var array $vehicles @var ?array $car @var array $related */
$s = site_info();
$unit = unit_price($p);
$in = (int) $p['stock'] > 0 && $unit > 0;
$fitIds = array_map(fn($v) => (int) $v['id'], $vehicles);
$fits = $car ? in_array((int) $car['id'], $fitIds, true) : null;
$byMaker = [];
foreach ($vehicles as $v) $byMaker[$v['maker']][] = $v;
$ship = array_filter(setting('shipping', default_shipping())['methods'], fn($m) => !empty($m['active']));
?>
<nav class="wrap crumbs" aria-label="مسیر">
  <a href="/">خانه</a><span>/</span>
  <?php if (!empty($p['cat_slug'])): ?><a href="/c/<?= e($p['cat_slug']) ?>"><?= e($p['cat_name']) ?></a><span>/</span><?php endif ?>
  <b><?= e($p['name']) ?></b>
</nav>

<div class="wrap pd">
  <div class="pd-gallery" data-gallery>
    <div class="pd-main">
      <?= product_image($p, 'pd-img', false) ?>
      <?php if ((int) $p['old_price'] > (int) $p['price'] && (int) $p['price'] > 0): ?>
        <span class="badge hot big"><?= fa((int) round(100 - $p['price'] * 100 / $p['old_price'])) ?>٪ تخفیف</span>
      <?php endif ?>
    </div>
    <?php if (count($p['images']) > 1): ?>
      <div class="pd-thumbs">
        <?php foreach ($p['images'] as $i => $img): ?>
          <button type="button" data-src="<?= e($img) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?> aria-label="تصویر <?= fa($i + 1) ?>">
            <img src="<?= e($img) ?>" alt="" loading="lazy" width="80" height="80">
          </button>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </div>

  <div class="pd-info">
    <div class="pd-tags">
      <?php if ($p['brand']): ?><span class="chip"><?= e($p['brand']) ?></span><?php endif ?>
      <?php if ($p['origin']): ?><span class="chip soft">ساخت <?= e($p['origin']) ?></span><?php endif ?>
    </div>
    <h1><?= e($p['name']) ?></h1>
    <div class="pd-sku">
      کد فنی: <b dir="ltr"><?= e($p['sku']) ?></b>
      <button type="button" class="icon-btn sm" data-copy="<?= e($p['sku']) ?>" aria-label="کپی کد فنی"><?= icon('copy') ?></button>
    </div>

    <?php if ($car && $fits): ?>
      <div class="fitbox ok"><?= icon('check') ?><div><b>با <?= e(vehicle_label($car)) ?> سازگار است</b><span>بر اساس اطلاعات فنی ثبت‌شده برای این قطعه</span></div></div>
    <?php elseif ($car && $vehicles): ?>
      <div class="fitbox no"><?= icon('x') ?><div><b>برای <?= e(vehicle_label($car)) ?> ثبت نشده است</b><span><a href="/shop?<?= e(http_build_query(['cat' => $p['cat_slug'] ?? null])) ?>">قطعات سازگار با خودروی شما</a> را ببینید.</span></div></div>
    <?php elseif ($vehicles): ?>
      <button type="button" class="fitbox ask" data-open-car><?= icon('car') ?><div><b>با خودروی شما سازگار است؟</b><span>خودرو را انتخاب کنید تا بررسی کنیم</span></div></button>
    <?php endif ?>

    <div class="pd-buy">
      <div class="pd-price">
        <?= price_block($p) ?>
        <?php if (is_wholesale() && (int) $p['wholesale_price'] > 0): ?>
          <span class="chip ok">قیمت همکار</span>
        <?php elseif ((int) $p['wholesale_price'] > 0): ?>
          <a class="hint" href="/wholesale">تعمیرکار یا فروشنده‌اید؟ قیمت همکار بگیرید</a>
        <?php endif ?>
      </div>
      <div class="stock <?= $in ? ((int) $p['stock'] <= 5 ? 'low' : 'in') : 'out' ?>">
        <i></i><?= $in ? ((int) $p['stock'] <= 5 ? 'فقط ' . fa($p['stock']) . ' عدد در انبار باقی مانده' : 'موجود در انبار') : ($unit > 0 ? 'ناموجود' : 'برای قیمت و موجودی تماس بگیرید') ?>
      </div>

      <?php if ($in): ?>
        <div class="buy-row" data-buy="<?= (int) $p['id'] ?>">
          <div class="qty" data-qty>
            <button type="button" data-step="1" aria-label="افزایش"><?= icon('plus') ?></button>
            <input type="number" inputmode="numeric" min="1" max="<?= (int) $p['stock'] ?>" value="1" aria-label="تعداد">
            <button type="button" data-step="-1" aria-label="کاهش"><?= icon('minus') ?></button>
          </div>
          <button class="btn fire grow" type="button" data-add="<?= (int) $p['id'] ?>"><?= icon('cart') ?>افزودن به سبد</button>
          <button class="btn dark" type="button" data-buy-now="<?= (int) $p['id'] ?>">خرید فوری</button>
        </div>
      <?php else: ?>
        <form class="notify" id="notify" data-notify="<?= (int) $p['id'] ?>">
          <label class="fld" for="nphone"><span><?= icon('bell') ?>موجود شد خبرم کن</span>
            <input id="nphone" name="phone" inputmode="tel" dir="ltr" placeholder="09xxxxxxxxx" required autocomplete="tel"></label>
          <button class="btn dark" type="submit">ثبت</button>
          <p class="form-msg" role="status"></p>
        </form>
      <?php endif ?>
    </div>

    <ul class="perks">
      <li><?= icon('truck') ?><span>ارسال به سراسر ایران با <?= e(implode('، ', array_column($ship, 'name'))) ?></span></li>
      <li><?= icon('shield') ?><span>تضمین اصالت و مطابقت با کد فنی</span></li>
      <?php if ($s['phone'] || $s['mobile']): ?>
        <li><?= icon('support') ?><span>مشاوره فنی پیش از خرید: <a href="tel:<?= e(en_digits($s['mobile'] ?: $s['phone'])) ?>" dir="ltr"><?= e(fa($s['mobile'] ?: $s['phone'])) ?></a></span></li>
      <?php endif ?>
    </ul>
  </div>
</div>

<div class="wrap pd-more">
  <?php if ($p['specs']): ?>
    <section class="panel">
      <h2>مشخصات فنی</h2>
      <table class="specs">
        <tr><th>کد فنی</th><td dir="ltr"><?= e($p['sku']) ?></td></tr>
        <?php if ($p['brand']): ?><tr><th>برند</th><td><?= e($p['brand']) ?></td></tr><?php endif ?>
        <?php if ($p['origin']): ?><tr><th>کشور سازنده</th><td><?= e($p['origin']) ?></td></tr><?php endif ?>
        <?php foreach ($p['specs'] as [$k, $v]): ?><tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach ?>
      </table>
    </section>
  <?php endif ?>
  <?php if ($vehicles): ?>
    <section class="panel">
      <h2>خودروهای سازگار</h2>
      <?php foreach ($byMaker as $maker => $list): ?>
        <div class="fit-group"><span><?= e($maker) ?></span>
          <?php foreach ($list as $v): ?>
            <a class="chip<?= $car && (int) $car['id'] === (int) $v['id'] ? ' ok' : '' ?>" href="/shop?car=<?= (int) $v['id'] ?>"><?= e(vehicle_label($v)) ?></a>
          <?php endforeach ?>
        </div>
      <?php endforeach ?>
    </section>
  <?php endif ?>
  <?php if ($p['description']): ?>
    <section class="panel prose">
      <h2>توضیحات</h2>
      <?php foreach (preg_split('/\R{2,}/', $p['description']) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach ?>
    </section>
  <?php endif ?>
</div>

<?php if ($related): ?>
<section class="sec tight">
  <div class="wrap">
    <div class="sec-head row"><h2>قطعات مشابه</h2></div>
    <div class="grid-products scroller">
      <?php foreach ($related as $r) echo product_card($r, $car) ?>
    </div>
  </div>
</section>
<?php endif ?>

<?php if ($in): ?>
<div class="buybar" data-buybar>
  <?= price_block($p) ?>
  <button class="btn fire" type="button" data-add="<?= (int) $p['id'] ?>"><?= icon('cart') ?>افزودن به سبد</button>
</div>
<?php endif ?>

<script type="application/ld+json"><?= json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'], 'sku' => $p['sku'], 'mpn' => $p['sku'],
    'brand' => $p['brand'] ? ['@type' => 'Brand', 'name' => $p['brand']] : null,
    'image' => array_map(fn($i) => str_starts_with($i, 'http') ? $i : base_url() . $i, $p['images']) ?: null,
    'description' => $p['description'] ?: null,
    'offers' => $unit > 0 ? [
        '@type' => 'Offer', 'priceCurrency' => 'IRR', 'price' => (int) $p['price'] * 10, 'url' => base_url() . product_url($p),
        'availability' => $in ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    ] : null,
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
