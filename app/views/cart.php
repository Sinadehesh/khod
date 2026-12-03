<div class="wrap">
  <ol class="steps" aria-label="مراحل خرید">
    <li aria-current="step"><span>۱</span>سبد خرید</li><li><span>۲</span>ارسال و پرداخت</li><li><span>۳</span>ثبت سفارش</li>
  </ol>
  <h1 class="page-title">سبد خرید</h1>
</div>
<div class="wrap cart-grid" data-cart-page>
  <div class="cart-lines" data-lines aria-live="polite"><div class="skeleton"></div><div class="skeleton"></div></div>
  <aside class="summary" data-summary hidden>
    <h2>خلاصه سفارش</h2>
    <dl>
      <div><dt>جمع کالاها</dt><dd data-subtotal>—</dd></div>
      <div><dt>هزینه ارسال</dt><dd class="muted">در مرحله بعد، بر اساس استان</dd></div>
    </dl>
    <p class="alert warn" data-problems hidden>برخی اقلام ناموجود شده‌اند یا تعدادشان بیشتر از موجودی است. آن‌ها را اصلاح کنید.</p>
    <a class="btn fire block lg" href="/checkout" data-to-checkout>ادامه و ثبت سفارش<?= icon('arrow') ?></a>
    <ul class="mini-trust">
      <li><?= icon('shield') ?>تضمین اصالت کالا</li>
      <li><?= icon('truck') ?>ارسال به سراسر ایران</li>
    </ul>
  </aside>
</div>
<template id="tpl-empty">
  <div class="empty">
    <?= art('brake', 'empty-art') ?>
    <h2>سبد خرید شما خالی است</h2>
    <p>خودروی خود را انتخاب کنید تا قطعات سازگار را ببینید.</p>
    <div class="row-btns"><button class="btn fire" type="button" data-open-car><?= icon('car') ?>انتخاب خودرو</button><a class="btn soft" href="/shop">مشاهده همه قطعات</a></div>
  </div>
</template>
