<?php
/** @var array $o @var bool $fresh @var ?string $payError */
$s = site_info();
$items = json_decode($o['items'], true) ?: [];
$steps = ['awaiting_review' => 'تأیید', 'paid' => 'پرداخت', 'processing' => 'آماده‌سازی', 'shipped' => 'ارسال', 'delivered' => 'تحویل'];
$order = array_keys($steps);
$cur = $o['status'] === 'pending_payment' ? -1 : array_search($o['status'], $order, true);
?>
<div class="wrap narrow order">
  <?php if ($fresh): ?>
    <div class="success rv">
      <div class="burst" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="m15 27 7 7 15-16"/></svg></div>
      <h1>سفارش شما ثبت شد</h1>
      <p>کد سفارش: <b dir="ltr"><?= e($o['code']) ?></b> — این صفحه را نگه دارید یا با کد سفارش و موبایل از «پیگیری سفارش» وضعیت را ببینید.</p>
    </div>
  <?php else: ?>
    <h1 class="page-title">سفارش <span dir="ltr"><?= e($o['code']) ?></span></h1>
  <?php endif ?>

  <?php if ($payError): ?><p class="alert bad"><?= e($payError) ?></p><?php endif ?>

  <div class="panel">
    <div class="order-status">
      <span class="status s-<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']] ?? $o['status']) ?></span>
      <span class="muted"><?= jdate($o['created_at'], true) ?></span>
    </div>
    <?php if ($o['status'] !== 'cancelled'): ?>
      <ol class="track-line">
        <?php foreach ($order as $i => $k): if ($k === 'awaiting_review' && $o['payment_method'] === 'online') continue; ?>
          <li class="<?= $cur !== false && $i <= $cur ? 'done' : '' ?>"><span></span><?= e($steps[$k]) ?></li>
        <?php endforeach ?>
      </ol>
    <?php endif ?>

    <?php if ($o['status'] === 'pending_payment'): ?>
      <div class="pay-box">
        <p>پرداخت این سفارش هنوز انجام نشده است.</p>
        <a class="btn fire lg" href="/pay/start?o=<?= e($o['code']) ?>&t=<?= e($o['token']) ?>"><?= icon('card') ?>پرداخت <?= money($o['total']) ?></a>
      </div>
    <?php elseif ($o['status'] === 'awaiting_review' && $o['payment_method'] === 'card'): ?>
      <div class="pay-box">
        <p>لطفاً مبلغ <b><?= money($o['total']) ?></b> را به کارت زیر واریز کنید و تصویر رسید را همراه کد سفارش برای ما بفرستید.</p>
        <div class="card-no">
          <b dir="ltr"><?= e(fa(trim(chunk_split(preg_replace('/\D/', '', en_digits($s['card_number'])), 4, ' ')))) ?></b>
          <span><?= e(trim($s['card_holder'] . ' — ' . $s['card_bank'], ' —')) ?></span>
          <button type="button" class="btn soft sm" data-copy="<?= e(preg_replace('/\D/', '', en_digits($s['card_number']))) ?>"><?= icon('copy') ?>کپی شماره کارت</button>
        </div>
        <?php if ($s['whatsapp'] || $s['telegram'] || $s['mobile']): ?>
          <p class="muted">ارسال رسید: <?= e(fa(implode(' · ', array_filter([$s['whatsapp'] ? 'واتساپ ' . $s['whatsapp'] : '', $s['telegram'] ? 'تلگرام ' . $s['telegram'] : '', $s['mobile'] ? 'موبایل ' . $s['mobile'] : ''])))) ?></p>
        <?php endif ?>
      </div>
    <?php elseif ($o['status'] === 'awaiting_review'): ?>
      <div class="pay-box"><p>کارشناسان ما به‌زودی برای تأیید سفارش و هماهنگی پرداخت با شماره <b dir="ltr"><?= e(fa($o['phone'])) ?></b> تماس می‌گیرند.</p></div>
    <?php endif ?>

    <?php if ($o['tracking_code']): ?>
      <p class="alert ok"><?= icon('truck') ?> کد رهگیری مرسوله: <b dir="ltr"><?= e($o['tracking_code']) ?></b></p>
    <?php endif ?>
    <?php if ($o['payment_ref']): ?><p class="muted">کد پیگیری پرداخت: <span dir="ltr"><?= e($o['payment_ref']) ?></span></p><?php endif ?>
  </div>

  <div class="panel">
    <h2>اقلام سفارش</h2>
    <table class="tbl">
      <thead><tr><th>کالا</th><th>تعداد</th><th>مبلغ</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr><td><?= e($it['name']) ?><small dir="ltr"><?= e($it['sku']) ?></small></td><td><?= fa($it['qty']) ?></td><td><?= money($it['total']) ?></td></tr>
      <?php endforeach ?>
      </tbody>
      <tfoot>
        <tr><td colspan="2">جمع کالاها</td><td><?= money($o['subtotal']) ?></td></tr>
        <tr><td colspan="2">ارسال (<?= e(shipping_name($o['shipping_method'])) ?>)</td><td><?= $o['shipping_cost'] > 0 ? money($o['shipping_cost']) : ($o['shipping_method'] === 'freight' ? 'پس‌کرایه' : 'رایگان') ?></td></tr>
        <tr class="total"><td colspan="2">مبلغ کل</td><td><?= money($o['total']) ?></td></tr>
      </tfoot>
    </table>
  </div>

  <div class="panel">
    <h2>تحویل‌گیرنده</h2>
    <p><?= e($o['name']) ?> — <span dir="ltr"><?= e(fa($o['phone'])) ?></span><br><?= e($o['province'] . '، ' . $o['city'] . '، ' . $o['address']) ?><?= $o['postal_code'] ? '<br>کد پستی: ' . e(fa($o['postal_code'])) : '' ?></p>
  </div>
  <div class="row-btns"><a class="btn soft" href="/shop">ادامه خرید</a></div>
</div>
