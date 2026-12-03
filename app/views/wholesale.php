<?php /** @var array $errors @var bool $done @var array $old */ $c = current_customer(); ?>
<section class="wrap ws-hero">
  <div>
    <p class="eyebrow">همکاری با کارنیک</p>
    <h1>خرید عمده برای تعمیرگاه‌ها و فروشگاه‌های قطعه</h1>
    <p class="lead dark">حساب همکاری بسازید؛ پس از تأیید، قیمت همکار به‌جای قیمت مصرف‌کننده نمایش داده می‌شود و سفارش‌های بزرگ را با باربری دریافت می‌کنید.</p>
    <ul class="ticks">
      <li><?= icon('check') ?>قیمت ویژه همکار روی همه محصولات دارای قیمت عمده</li>
      <li><?= icon('check') ?>ارسال با باربری (پس‌کرایه) برای سفارش‌های سنگین</li>
      <li><?= icon('check') ?>هماهنگی مستقیم با کارشناس فروش</li>
    </ul>
  </div>
  <div class="panel form">
    <?php if ($c && $c['status'] === 'approved'): ?>
      <h2>حساب همکاری شما فعال است</h2><p>قیمت‌های همکار برای شما نمایش داده می‌شود.</p><a class="btn fire" href="/shop">شروع خرید</a>
    <?php elseif ($done || ($c && $c['status'] === 'pending')): ?>
      <h2>درخواست شما ثبت شد</h2><p>پس از بررسی، نتیجه از طریق تماس تلفنی اعلام می‌شود. بعد از تأیید با همین شماره و رمز وارد شوید.</p>
    <?php else: ?>
      <h2>درخواست حساب همکاری</h2>
      <form method="post" action="/wholesale" novalidate>
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <?php if (!empty($errors['_'])): ?><p class="alert bad"><?= e($errors['_']) ?></p><?php endif ?>
        <label class="fld"><span>نام و نام خانوادگی</span><input name="name" required value="<?= e($old['name'] ?? '') ?>"><em><?= e($errors['name'] ?? '') ?></em></label>
        <label class="fld"><span>نام فروشگاه یا تعمیرگاه</span><input name="shop" required value="<?= e($old['shop'] ?? '') ?>"><em><?= e($errors['shop'] ?? '') ?></em></label>
        <div class="fields two">
          <label class="fld"><span>شهر</span><input name="city" required value="<?= e($old['city'] ?? '') ?>"><em><?= e($errors['city'] ?? '') ?></em></label>
          <label class="fld"><span>موبایل</span><input name="phone" dir="ltr" inputmode="tel" placeholder="09xxxxxxxxx" required value="<?= e($old['phone'] ?? '') ?>"><em><?= e($errors['phone'] ?? '') ?></em></label>
        </div>
        <label class="fld"><span>رمز عبور <small>(حداقل ۶ کاراکتر)</small></span><input name="password" type="password" autocomplete="new-password" required minlength="6"><em><?= e($errors['password'] ?? '') ?></em></label>
        <button class="btn fire block" type="submit">ارسال درخواست</button>
        <p class="fine">حساب دارید؟ <a href="/login">ورود همکاران</a></p>
      </form>
    <?php endif ?>
  </div>
</section>
