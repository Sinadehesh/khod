<?php
/** @var array $methods @var ?array $customer */
$s = site_info();
?>
<div class="wrap">
  <ol class="steps" aria-label="مراحل خرید">
    <li class="done"><a href="/cart"><span><?= icon('check') ?></span>سبد خرید</a></li><li aria-current="step"><span>۲</span>ارسال و پرداخت</li><li><span>۳</span>ثبت سفارش</li>
  </ol>
  <h1 class="page-title">ارسال و پرداخت</h1>
</div>
<form class="wrap checkout" data-checkout novalidate>
  <div class="co-main">
    <fieldset class="panel">
      <legend><span class="n">۱</span>اطلاعات تماس</legend>
      <div class="fields two">
        <label class="fld"><span>نام و نام خانوادگی</span><input name="name" autocomplete="name" required value="<?= e($customer['name'] ?? '') ?>"><em data-err="name"></em></label>
        <label class="fld"><span>شماره موبایل</span><input name="phone" inputmode="tel" dir="ltr" autocomplete="tel" placeholder="09xxxxxxxxx" required value="<?= e($customer['phone'] ?? '') ?>"><em data-err="phone"></em></label>
      </div>
    </fieldset>

    <fieldset class="panel">
      <legend><span class="n">۲</span>نشانی تحویل</legend>
      <div class="fields two">
        <label class="fld"><span>استان</span>
          <select name="province" required data-province>
            <option value="">انتخاب استان…</option>
            <?php foreach (PROVINCES as $p): ?><option><?= e($p) ?></option><?php endforeach ?>
          </select><em data-err="province"></em></label>
        <label class="fld"><span>شهر</span><input name="city" autocomplete="address-level2" required value="<?= e($customer['city'] ?? '') ?>"><em data-err="city"></em></label>
      </div>
      <label class="fld"><span>نشانی کامل</span><textarea name="address" rows="2" autocomplete="street-address" required placeholder="خیابان، کوچه، پلاک، واحد"></textarea><em data-err="address"></em></label>
      <label class="fld half"><span>کد پستی <small>(اختیاری)</small></span><input name="postal_code" inputmode="numeric" dir="ltr" autocomplete="postal-code" maxlength="12"><em data-err="postal_code"></em></label>
    </fieldset>

    <fieldset class="panel">
      <legend><span class="n">۳</span>روش ارسال</legend>
      <div class="opts" data-ship-opts><p class="muted">برای محاسبه هزینه ارسال، ابتدا استان را انتخاب کنید.</p></div>
      <em data-err="shipping"></em>
    </fieldset>

    <fieldset class="panel">
      <legend><span class="n">۴</span>روش پرداخت</legend>
      <div class="opts">
        <?php $first = true; foreach ($methods as $id => $m): ?>
          <label class="opt"><input type="radio" name="payment" value="<?= e($id) ?>"<?= $first ? ' checked' : '' ?>>
            <span class="opt-ic"><?= icon($id === 'online' ? 'card' : ($id === 'card' ? 'copy' : 'phone')) ?></span>
            <span class="opt-tx"><b><?= e($m['title']) ?></b><small><?= e($m['desc']) ?></small></span></label>
        <?php $first = false; endforeach ?>
      </div>
      <em data-err="payment"></em>
      <details class="note-toggle"><summary>توضیحات سفارش (اختیاری)</summary>
        <label class="fld"><span class="sr">توضیحات</span><textarea name="note" rows="2" maxlength="500" placeholder="مثلاً زمان مناسب تماس یا شماره شاسی خودرو"></textarea></label>
      </details>
    </fieldset>
  </div>

  <aside class="summary sticky">
    <h2>سفارش شما</h2>
    <ul class="mini-lines" data-mini-lines><li class="skeleton"></li></ul>
    <dl>
      <div><dt>جمع کالاها</dt><dd data-subtotal>—</dd></div>
      <div><dt>هزینه ارسال</dt><dd data-shipping>—</dd></div>
      <div class="total"><dt>مبلغ قابل پرداخت</dt><dd data-total>—</dd></div>
    </dl>
    <p class="alert bad" data-err="cart" hidden></p>
    <button class="btn fire block lg" type="submit" data-submit>ثبت سفارش</button>
    <p class="fine">با ثبت سفارش، <a href="/terms" target="_blank">قوانین و شرایط</a> فروشگاه را می‌پذیرید.</p>
  </aside>
</form>
