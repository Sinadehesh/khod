<?php /** @var array $c @var array $orders */ ?>
<div class="wrap narrow">
  <h1 class="page-title">حساب من</h1>
  <div class="panel acc-head">
    <div><b><?= e($c['name']) ?></b><span class="muted"><?= e($c['shop']) ?> · <span dir="ltr"><?= e(fa($c['phone'])) ?></span></span></div>
    <span class="status <?= $c['status'] === 'approved' ? 's-delivered' : 's-awaiting_review' ?>"><?= $c['status'] === 'approved' ? 'همکار تأییدشده' : ($c['status'] === 'pending' ? 'در انتظار تأیید' : 'رد شده') ?></span>
    <form method="post" action="/logout"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="btn soft sm" type="submit"><?= icon('logout') ?>خروج</button></form>
  </div>
  <div class="panel">
    <h2>سفارش‌های من</h2>
    <?php if (!$orders): ?><p class="muted">هنوز سفارشی ثبت نکرده‌اید.</p><?php else: ?>
      <table class="tbl">
        <thead><tr><th>کد</th><th>تاریخ</th><th>مبلغ</th><th>وضعیت</th></tr></thead>
        <tbody><?php foreach ($orders as $o): ?>
          <tr><td><a href="<?= e(order_url($o)) ?>" dir="ltr"><?= e($o['code']) ?></a></td><td><?= jdate($o['created_at']) ?></td><td><?= money($o['total']) ?></td>
            <td><span class="status s-<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']]) ?></span></td></tr>
        <?php endforeach ?></tbody>
      </table>
    <?php endif ?>
  </div>
</div>
