<?php
/** @var array $cats @var array $featured @var ?array $car @var int $productCount @var array $brands */
$s = site_info();
$ship = setting('shipping', default_shipping());
?>
<section class="hero" data-hero>
  <div class="liquid" aria-hidden="true">
    <svg width="0" height="0" style="position:absolute"><filter id="goo"><feGaussianBlur in="SourceGraphic" stdDeviation="22" result="b"/><feColorMatrix in="b" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 26 -11"/></filter></svg>
    <div class="blobs"><i></i><i></i><i></i><i></i><i></i></div>
  </div>
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="eyebrow rv"><?= icon('bolt') ?>واردکننده مستقیم قطعات مصرفی خودرو</p>
      <h1 class="rv">قطعه‌ی درست،<br><span class="grad">برای خودروی شما</span></h1>
      <p class="lead rv">لنت ترمز، شمع و وایر شمع برای خودروهای ایرانی و چینی؛ با تضمین اصالت، قیمت رقابتی و ارسال به سراسر ایران.</p>

      <div class="finder glass rv" data-tabs>
        <div class="tabs" role="tablist" aria-label="روش جستجو">
          <button type="button" role="tab" id="t-car" aria-controls="f-car" aria-selected="true"><?= icon('car') ?>بر اساس خودرو</button>
          <button type="button" role="tab" id="t-sku" aria-controls="f-sku" aria-selected="false" tabindex="-1"><?= icon('tag') ?>بر اساس کد فنی</button>
        </div>
        <div id="f-car" role="tabpanel" aria-labelledby="t-car"><?= carpick($car, true, 'inline') ?></div>
        <div id="f-sku" role="tabpanel" aria-labelledby="t-sku" hidden>
          <form class="sku-form" action="/shop" method="get">
            <label class="fld" for="skuq"><span>کد فنی یا نام قطعه</span><input id="skuq" name="q" dir="auto" placeholder="مثلاً BKR6E-11" required></label>
            <button class="btn fire" type="submit"><?= icon('search') ?>جستجو</button>
          </form>
        </div>
      </div>

      <ul class="hero-trust rv">
        <li><?= icon('shield') ?>تضمین اصالت کالا</li>
        <li><?= icon('truck') ?>ارسال به ۳۱ استان</li>
        <li><?= icon('store') ?>قیمت ویژه همکار</li>
      </ul>
    </div>

    <div class="hero-art" aria-hidden="true">
      <div class="disc-spin"><svg class="disc" viewBox="0 0 200 200"><use href="#a-brake"/></svg></div>
      <svg class="plug" viewBox="0 0 200 200"><g transform="rotate(-32 100 100)">
        <rect x="92" y="14" width="16" height="16" rx="4" fill="#8f99aa"/><rect x="96" y="28" width="8" height="10" fill="#5b6476"/>
        <path d="M84 38h32l-4 54H88z" fill="#f8fafc"/><path d="M87 50h26M87.6 60h24.8M88.2 70h23.6M88.8 80h22.4" stroke="#d3dae6" stroke-width="3"/>
        <path d="M78 92h44v12l-5 6v8H83v-8l-5-6z" fill="url(#g-metal)"/>
        <rect x="87" y="118" width="26" height="36" rx="2" fill="url(#g-metal)"/>
        <path d="M87 123l26 4M87 130l26 4M87 137l26 4M87 144l26 4" stroke="#5b6476" stroke-width="2"/>
        <path d="M100 154v12h12" stroke="#94a3b8" stroke-width="5" fill="none" stroke-linecap="round"/>
        <path class="zap" d="M108 172l7 9-6 1 8 11" stroke="#ffd166" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      </g></svg>
      <span class="glow"></span>
      <span class="chip glass c1"><?= icon('check') ?>مناسب پژو ۴۰۵</span>
      <span class="chip glass c2" dir="ltr">BKR6EIX-11</span>
      <span class="chip glass c3">لنت سرامیکی · کم‌صدا</span>
    </div>
  </div>
  <a class="scroll-cue" href="#cats" aria-label="ادامه"><span></span></a>
</section>

<section class="stats wrap" aria-label="کارنیک در یک نگاه">
  <div class="stat rv"><b data-count="<?= (int) $productCount ?>"><?= fa($productCount) ?></b><span>کد قطعه آماده ارسال</span></div>
  <div class="stat rv"><b data-count="<?= count(vehicles_all()) ?>"><?= fa(count(vehicles_all())) ?></b><span>مدل خودرو پوشش‌داده‌شده</span></div>
  <div class="stat rv"><b data-count="31">۳۱</b><span>استان، ارسال سراسری</span></div>
  <div class="stat rv"><b data-count="<?= count($brands) ?>"><?= fa(count($brands)) ?></b><span>برند معتبر</span></div>
</section>

<section class="sec" id="cats">
  <div class="wrap">
    <div class="sec-head rv">
      <p class="eyebrow">دسته‌بندی‌ها</p>
      <h2>دنبال چه قطعه‌ای هستید؟</h2>
    </div>
    <div class="cat-grid">
      <?php foreach ($cats as $i => $c): ?>
        <a class="cat-tile rv t-<?= e($c['icon']) ?>" href="/c/<?= e($c['slug']) ?>" style="--d:<?= $i * 70 ?>ms" data-tilt>
          <span class="cat-art"><?= art($c['icon']) ?></span>
          <span class="cat-txt">
            <b><?= e($c['name']) ?></b>
            <small><?= e(mb_strimwidth($c['intro'], 0, 90, '…')) ?></small>
            <em><?= $c['n'] ? fa($c['n']) . ' محصول' : 'به‌زودی' ?><?= icon('arrow') ?></em>
          </span>
        </a>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="journey" data-journey aria-labelledby="jr-title">
  <div class="wrap">
    <div class="sec-head rv">
      <p class="eyebrow">خرید در کارنیک</p>
      <h2 id="jr-title">چهار قدم تا قطعه‌ی مطمئن</h2>
    </div>
    <div class="jr-grid">
      <div class="jr-stage" aria-hidden="true">
        <div class="jr-sticky">
          <div class="jr-blob"></div>
          <svg class="jr-scene s1" viewBox="0 0 320 240">
            <path d="M40 160v-26l20-40a16 16 0 0 1 14-9h120a16 16 0 0 1 14 8l26 41 34 8a12 12 0 0 1 10 12v6" fill="none" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>
            <path d="M40 160h240" stroke="#fff" stroke-width="6" stroke-linecap="round"/>
            <circle cx="92" cy="164" r="22" fill="#0a0f1e" stroke="url(#g-fire)" stroke-width="8"/><circle cx="234" cy="164" r="22" fill="#0a0f1e" stroke="url(#g-fire)" stroke-width="8"/>
            <path d="M74 126h170" stroke="#fff" stroke-opacity=".35" stroke-width="4"/>
            <g class="pop"><rect x="182" y="26" width="112" height="36" rx="18" fill="#fff"/><text x="238" y="50" text-anchor="middle" font-size="15" font-weight="700" fill="#0a0f1e">پژو ۴۰۵</text></g>
            <g class="pop d2"><rect x="22" y="40" width="92" height="32" rx="16" fill="#fff" fill-opacity=".14"/><text x="68" y="61" text-anchor="middle" font-size="13" fill="#fff">تیگو ۵</text></g>
          </svg>
          <svg class="jr-scene s2" viewBox="0 0 320 240">
            <rect x="60" y="24" width="200" height="192" rx="22" fill="#fff"/>
            <use href="#a-brake" x="110" y="36" width="100" height="100"/>
            <rect x="84" y="146" width="120" height="10" rx="5" fill="#e3e8f2"/><rect x="84" y="164" width="80" height="10" rx="5" fill="#e3e8f2"/>
            <g class="pop"><rect x="150" y="186" width="96" height="22" rx="11" fill="#12a150"/><text x="198" y="202" text-anchor="middle" font-size="12" font-weight="700" fill="#fff">✓ سازگار</text></g>
          </svg>
          <svg class="jr-scene s3" viewBox="0 0 320 240">
            <rect x="50" y="56" width="220" height="136" rx="18" fill="url(#g-volt)"/>
            <rect x="50" y="86" width="220" height="24" fill="#0a0f1e" fill-opacity=".35"/>
            <rect x="72" y="136" width="70" height="12" rx="6" fill="#fff" fill-opacity=".6"/><rect x="72" y="156" width="110" height="10" rx="5" fill="#fff" fill-opacity=".35"/>
            <g class="pop"><circle cx="246" cy="58" r="30" fill="#12a150"/><path d="m232 58 10 10 18-20" stroke="#fff" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/></g>
          </svg>
          <svg class="jr-scene s4" viewBox="0 0 320 240">
            <path class="route" d="M30 200C90 120 140 210 200 140S290 60 300 40" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="4" stroke-dasharray="2 12" stroke-linecap="round"/>
            <circle cx="30" cy="200" r="9" fill="url(#g-fire)"/><circle cx="300" cy="40" r="9" fill="#fff"/>
            <g class="truck"><rect x="-34" y="-20" width="44" height="30" rx="5" fill="#fff"/><path d="M10 -10h14l10 10v10H10z" fill="url(#g-fire)"/><circle cx="-20" cy="12" r="6" fill="#0a0f1e"/><circle cx="22" cy="12" r="6" fill="#0a0f1e"/></g>
          </svg>
        </div>
      </div>
      <ol class="jr-steps">
        <li class="jr-step" data-step="1">
          <span class="jr-num">۱</span>
          <h3>خودروی خود را انتخاب کنید</h3>
          <p>مدل و نوع موتور را یک بار انتخاب کنید؛ از آن به بعد کنار هر قطعه می‌بینید که با خودروی شما سازگار است یا نه.</p>
          <button class="btn ghost-light" type="button" data-open-car><?= icon('car') ?>انتخاب خودرو</button>
        </li>
        <li class="jr-step" data-step="2">
          <span class="jr-num">۲</span>
          <h3>قطعه‌ی سازگار را ببینید</h3>
          <p>برند، کشور سازنده، کد فنی و مشخصات هر قطعه شفاف نوشته شده است. اگر کد فنی قطعه‌ی قبلی را دارید، مستقیم جستجو کنید.</p>
        </li>
        <li class="jr-step" data-step="3">
          <span class="jr-num">۳</span>
          <h3>بدون ثبت‌نام سفارش دهید</h3>
          <p>فقط نام، موبایل و نشانی. پرداخت آنلاین امن یا هماهنگی تلفنی؛ هر طور که راحت‌ترید.</p>
        </li>
        <li class="jr-step" data-step="4">
          <span class="jr-num">۴</span>
          <h3>تحویل در سراسر ایران</h3>
          <p>
            <?php $names = array_column(array_filter($ship['methods'], fn($m) => !empty($m['active'])), 'name'); ?>
            ارسال با <?= e(implode('، ', $names)) ?>. هزینه ارسال پیش از پرداخت بر اساس استان و وزن سفارش نمایش داده می‌شود.
          </p>
          <a class="btn fire" href="/shop">شروع خرید<?= icon('arrow') ?></a>
        </li>
      </ol>
    </div>
  </div>
  <div class="jr-rail" aria-hidden="true"><span></span></div>
</section>

<?php if ($featured): ?>
<section class="sec">
  <div class="wrap">
    <div class="sec-head row rv">
      <div><p class="eyebrow">پیشنهاد کارنیک</p><h2>پرفروش‌ترین قطعات</h2></div>
      <a class="link-btn" href="/shop">همه محصولات<?= icon('arrow') ?></a>
    </div>
    <div class="grid-products">
      <?php foreach ($featured as $p) echo product_card($p, $car) ?>
    </div>
  </div>
</section>
<?php endif ?>

<section class="sec guide" aria-labelledby="g-title">
  <div class="wrap">
    <div class="sec-head rv">
      <p class="eyebrow">راهنمای انتخاب</p>
      <h2 id="g-title">کدام مدل برای شما مناسب‌تر است؟</h2>
    </div>
    <div data-tabs class="rv">
      <div class="tabs pill" role="tablist" aria-label="راهنما">
        <button type="button" role="tab" id="gt1" aria-controls="gp1" aria-selected="true">شمع</button>
        <button type="button" role="tab" id="gt2" aria-controls="gp2" aria-selected="false" tabindex="-1">لنت ترمز</button>
      </div>
      <?php
      $guides = [
          'gp1' => ['spark-plugs', [
              ['نیکل (استاندارد)', 'اقتصادی، مناسب سرویس دوره‌ای و خودروهای پرکارکرد شهری.', ['عمر مفید' => 25, 'قدرت جرقه' => 55, 'صرفه اقتصادی' => 95]],
              ['پلاتینیوم', 'سایش کمتر الکترود؛ تعادل خوب بین قیمت و دوام.', ['عمر مفید' => 60, 'قدرت جرقه' => 72, 'صرفه اقتصادی' => 70]],
              ['ایریدیوم', 'جرقه‌ی قوی و دقیق، شتاب بهتر و بیشترین عمر.', ['عمر مفید' => 100, 'قدرت جرقه' => 95, 'صرفه اقتصادی' => 50]],
          ]],
          'gp2' => ['brake-pads', [
              ['نیمه‌فلزی', 'ترمزگیری قوی و مقاوم به حرارت؛ مناسب بار و جاده.', ['قدرت ترمز' => 92, 'بی‌صدایی' => 55, 'دوام' => 75]],
              ['سرامیکی', 'کم‌صدا، گردوغبار کم و دوام بالا برای رانندگی روزمره.', ['قدرت ترمز' => 80, 'بی‌صدایی' => 95, 'دوام' => 90]],
              ['ارگانیک', 'نرم و بی‌صدا با قیمت مناسب؛ عمر کوتاه‌تر.', ['قدرت ترمز' => 65, 'بی‌صدایی' => 88, 'دوام' => 50]],
          ]],
      ];
      $first = true;
      foreach ($guides as $id => [$slug, $types]): ?>
        <div class="guide-grid" id="<?= $id ?>" role="tabpanel" aria-labelledby="<?= $id === 'gp1' ? 'gt1' : 'gt2' ?>"<?= $first ? '' : ' hidden' ?>>
          <?php foreach ($types as [$t, $d, $bars]): ?>
            <div class="gcard">
              <h3><?= e($t) ?></h3>
              <p><?= e($d) ?></p>
              <?php foreach ($bars as $label => $v): ?>
                <div class="bar"><span><?= e($label) ?></span><i style="--v:<?= $v ?>%"></i></div>
              <?php endforeach ?>
            </div>
          <?php endforeach ?>
          <a class="link-btn" href="/c/<?= $slug ?>">مشاهده همه<?= icon('arrow') ?></a>
        </div>
      <?php $first = false; endforeach ?>
    </div>
  </div>
</section>

<section class="wholesale-band">
  <div class="liquid small" aria-hidden="true"><div class="blobs"><i></i><i></i><i></i></div></div>
  <div class="wrap wb-in rv">
    <div>
      <p class="eyebrow light">تعمیرکار یا فروشگاه قطعه هستید؟</p>
      <h2>با قیمت همکار خرید کنید</h2>
      <p>پس از تأیید حساب همکاری، قیمت عمده برای شما نمایش داده می‌شود و می‌توانید سفارش‌های بزرگ را با باربری دریافت کنید.</p>
    </div>
    <a class="btn light" href="/wholesale">درخواست همکاری<?= icon('arrow') ?></a>
  </div>
</section>

<?php if ($brands): ?>
<section class="brands" aria-label="برندها">
  <div class="marquee"><div class="track">
    <?php for ($k = 0; $k < 2; $k++): foreach ($brands as $b): ?>
      <span<?= $k ? ' aria-hidden="true"' : '' ?>><?= e($b['brand']) ?></span>
    <?php endforeach; endfor ?>
  </div></div>
</section>
<?php endif ?>

<section class="sec faq" aria-labelledby="faq-title">
  <div class="wrap narrow">
    <div class="sec-head rv"><p class="eyebrow">پرسش‌های پرتکرار</p><h2 id="faq-title">سؤالی دارید؟</h2></div>
    <?php
    $faq = [
        ['چطور مطمئن شوم قطعه با خودروی من سازگار است؟', 'خودروی خود را از بالای صفحه انتخاب کنید تا فقط قطعات سازگار نمایش داده شوند. همچنین می‌توانید کد فنی روی قطعه‌ی قدیمی را جستجو کنید. اگر باز هم مطمئن نبودید، با کارشناسان ما تماس بگیرید.'],
        ['برای خرید باید ثبت‌نام کنم؟', 'خیر. سفارش با نام، شماره موبایل و نشانی ثبت می‌شود. ثبت‌نام فقط برای همکاران عمده‌فروش و تعمیرکاران است تا قیمت همکاری را ببینند.'],
        ['هزینه و زمان ارسال چقدر است؟', 'هزینه ارسال بر اساس استان مقصد و وزن سفارش محاسبه و پیش از پرداخت نمایش داده می‌شود. ' . implode(' ', array_map(fn($m) => $m['name'] . ': ' . $m['eta'] . '.', array_filter($ship['methods'], fn($m) => !empty($m['active']) && !empty($m['eta']))))],
        ['اصالت کالا تضمین می‌شود؟', 'کارنیک قطعات را مستقیم وارد و تأمین می‌کند و برند و کشور سازنده‌ی هر قطعه در صفحه‌ی محصول درج شده است.'],
        ['اگر کالای مورد نظرم موجود نبود چه کنم؟', 'در صفحه‌ی محصول روی «خبرم کن» بزنید و شماره موبایل خود را وارد کنید؛ به محض موجود شدن به شما اطلاع می‌دهیم.'],
    ];
    foreach ($faq as [$qq, $aa]): ?>
      <details class="qa rv"><summary><?= e($qq) ?><?= icon('plus') ?></summary><p><?= e($aa) ?></p></details>
    <?php endforeach ?>
  </div>
</section>

<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $s['name'], 'legalName' => $s['legal_name'],
    'url' => base_url(), 'logo' => base_url() . '/assets/img/logo.svg', 'telephone' => $s['phone'] ?: null,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
