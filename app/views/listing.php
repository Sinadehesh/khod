<?php
/**
 * @var string $title @var string $intro @var array $res @var int $page @var array $query
 * @var array $brands @var array $selBrands @var ?array $car @var bool $carFilter @var ?array $cat
 * @var string $q @var string $sort @var bool $instock @var string $action
 */
$cats = categories();
$keep = fn(array $extra = []) => e(http_build_query(array_filter($extra + $query, fn($v) => $v !== null && $v !== '' && $v !== [])));
?>
<nav class="wrap crumbs" aria-label="مسیر">
  <a href="/">خانه</a><span>/</span>
  <?php if ($cat): ?><a href="/shop">قطعات</a><span>/</span><b><?= e($cat['name']) ?></b><?php else: ?><b>قطعات</b><?php endif ?>
</nav>

<section class="wrap list-head">
  <div>
    <h1><?= e($title) ?></h1>
    <?php if ($intro): ?><p class="muted"><?= e($intro) ?></p><?php endif ?>
  </div>
  <?php if ($car): ?>
    <div class="car-banner <?= $carFilter ? 'on' : '' ?>">
      <?= icon('car') ?>
      <div>
        <b><?= $carFilter ? 'فقط قطعات سازگار با ' : 'خودروی شما: ' ?><?= e(vehicle_label($car)) ?></b>
        <span>
          <?php if ($carFilter): ?><a href="?<?= $keep(['all' => 1]) ?>">نمایش همه قطعات</a>
          <?php else: ?><a href="?<?= $keep(['all' => null]) ?>">فقط سازگارها</a><?php endif ?>
          · <button type="button" class="link" data-open-car>تغییر خودرو</button>
        </span>
      </div>
    </div>
  <?php else: ?>
    <button type="button" class="car-banner ask" data-open-car>
      <?= icon('car') ?><div><b>خودروی خود را انتخاب کنید</b><span>تا فقط قطعات سازگار را ببینید</span></div>
    </button>
  <?php endif ?>
</section>

<div class="wrap list-grid">
  <aside class="filters" id="filters" data-filters>
    <form action="<?= e($action) ?>" method="get" data-autosubmit>
      <div class="sheet-head only-sm"><h2><?= icon('sliders') ?>فیلترها</h2><button class="icon-btn" type="button" data-close-filters aria-label="بستن"><?= icon('x') ?></button></div>
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif ?>
      <?php if (!$carFilter && $car): ?><input type="hidden" name="all" value="1"><?php endif ?>
      <?php if ($sort): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif ?>

      <?php if (!$cat): ?>
        <fieldset>
          <legend>دسته‌بندی</legend>
          <?php foreach ($cats as $c): ?>
            <a class="flt-link" href="/c/<?= e($c['slug']) ?>?<?= $keep(['page' => null]) ?>"><?= e($c['name']) ?><small><?= fa($c['n']) ?></small></a>
          <?php endforeach ?>
        </fieldset>
      <?php endif ?>

      <fieldset>
        <legend>موجودی</legend>
        <label class="check"><input type="checkbox" name="instock" value="1"<?= $instock ? ' checked' : '' ?>><span>فقط کالاهای موجود</span></label>
      </fieldset>

      <?php if ($brands): ?>
        <fieldset>
          <legend>برند</legend>
          <?php foreach ($brands as $b): ?>
            <label class="check"><input type="checkbox" name="brand[]" value="<?= e($b['brand']) ?>"<?= in_array($b['brand'], $selBrands, true) ? ' checked' : '' ?>>
              <span><?= e($b['brand']) ?></span><small><?= fa($b['n']) ?></small></label>
          <?php endforeach ?>
        </fieldset>
      <?php endif ?>
      <noscript><button class="btn fire block" type="submit">اعمال فیلتر</button></noscript>
      <button class="btn fire block only-sm" type="submit">نمایش نتایج</button>
    </form>
  </aside>

  <div class="list-main">
    <div class="list-bar">
      <span><b><?= fa($res['total']) ?></b> محصول<?= $q !== '' ? ' برای «' . e($q) . '»' : '' ?></span>
      <div class="list-tools">
        <button class="btn soft only-sm" type="button" data-open-filters><?= icon('sliders') ?>فیلتر<?= $selBrands || $instock ? ' (' . fa(count($selBrands) + (int) $instock) . ')' : '' ?></button>
        <form action="<?= e($action) ?>" method="get" class="sort-form">
          <?php foreach (array_filter($query, fn($v) => $v !== null && $v !== '') as $k => $v): if ($k === 'sort') continue;
              foreach ((array) $v as $vv): ?><input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e($vv) ?>"><?php endforeach; endforeach ?>
          <label class="sr" for="sort">مرتب‌سازی</label>
          <select id="sort" name="sort" data-autosubmit-select>
            <option value="">پیشنهادی</option>
            <option value="cheap"<?= $sort === 'cheap' ? ' selected' : '' ?>>ارزان‌ترین</option>
            <option value="exp"<?= $sort === 'exp' ? ' selected' : '' ?>>گران‌ترین</option>
            <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>جدیدترین</option>
          </select>
        </form>
      </div>
    </div>

    <?php if ($res['items']): ?>
      <div class="grid-products">
        <?php foreach ($res['items'] as $p) echo product_card($p, $car) ?>
      </div>
      <?= pager($page, $res['pages'], $query) ?>
    <?php else: ?>
      <div class="empty">
        <?= art($cat['icon'] ?? 'part', 'empty-art') ?>
        <h2>قطعه‌ای با این مشخصات پیدا نشد</h2>
        <p>
          <?php if ($carFilter): ?>برای <?= e(vehicle_label($car)) ?> در این بخش هنوز قطعه‌ای ثبت نشده است. <?php endif ?>
          املای عبارت یا کد فنی را بررسی کنید، فیلترها را کم کنید یا با ما تماس بگیرید تا قطعه را برایتان تأمین کنیم.
        </p>
        <div class="row-btns">
          <?php if ($carFilter): ?><a class="btn soft" href="?<?= $keep(['all' => 1]) ?>">نمایش همه قطعات</a><?php endif ?>
          <a class="btn soft" href="<?= e($action) ?>">حذف فیلترها</a>
          <a class="btn fire" href="/contact"><?= icon('support') ?>استعلام از کارشناس</a>
        </div>
      </div>
    <?php endif ?>
  </div>
</div>
