<?php /** @var ?string $error */ ?>
<div class="wrap narrow sm">
  <h1 class="page-title">ورود همکاران</h1>
  <form class="panel form" method="post" action="/login">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <?php if ($error): ?><p class="alert bad"><?= e($error) ?></p><?php endif ?>
    <label class="fld"><span>شماره موبایل</span><input name="phone" dir="ltr" inputmode="tel" autocomplete="username" required value="<?= e($_POST['phone'] ?? '') ?>"></label>
    <label class="fld"><span>رمز عبور</span><input name="password" type="password" autocomplete="current-password" required></label>
    <button class="btn fire block" type="submit">ورود</button>
    <p class="fine">خرید عادی نیازی به ورود ندارد. <a href="/wholesale">درخواست حساب همکاری</a></p>
  </form>
</div>
