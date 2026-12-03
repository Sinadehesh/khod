<?php /** @var ?string $error */ ?>
<div class="wrap narrow">
  <h1 class="page-title">پیگیری سفارش</h1>
  <form class="panel form" method="post" action="/track">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <?php if ($error): ?><p class="alert bad"><?= e($error) ?></p><?php endif ?>
    <div class="fields two">
      <label class="fld"><span>کد سفارش</span><input name="code" dir="ltr" placeholder="KN10001" required value="<?= e($_POST['code'] ?? '') ?>"></label>
      <label class="fld"><span>شماره موبایل</span><input name="phone" dir="ltr" inputmode="tel" placeholder="09xxxxxxxxx" required value="<?= e($_POST['phone'] ?? '') ?>"></label>
    </div>
    <button class="btn fire" type="submit"><?= icon('search') ?>مشاهده وضعیت</button>
  </form>
</div>
