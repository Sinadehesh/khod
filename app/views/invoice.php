<?php /** @var array $o */ $s = site_info(); $items = json_decode($o['items'], true) ?: []; ?><!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>فاکتور <?= e($o['code']) ?></title>
<style>
@font-face{font-family:Vazirmatn;src:url(/assets/fonts/Vazirmatn-wght.woff2) format("woff2");font-weight:100 900}
body{font-family:Vazirmatn,Tahoma,sans-serif;margin:0;padding:32px;color:#0e1526;font-size:14px}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #ff5b1f;padding-bottom:14px;margin-bottom:18px}
h1{margin:0;font-size:22px}small{color:#5b6680}
table{width:100%;border-collapse:collapse;margin:14px 0}th,td{border:1px solid #d3dae6;padding:8px;text-align:right}th{background:#f3f5fa}
.box{display:grid;grid-template-columns:1fr 1fr;gap:12px}.box div{border:1px solid #d3dae6;border-radius:8px;padding:10px}
.sum td{font-weight:700}.btn{margin-top:18px;padding:10px 20px;border:0;border-radius:8px;background:#0a0f1e;color:#fff;font:inherit;cursor:pointer}
@media print{.btn{display:none}body{padding:0}}
</style></head><body>
<div class="top">
  <div><h1><?= e($s['name']) ?> <small><?= e($s['brand']) ?></small></h1><small><?= e($s['legal_name']) ?></small><br><small><?= e(fa(trim($s['phone'] . ' ' . $s['address']))) ?></small></div>
  <div style="text-align:left"><b>فاکتور فروش</b><br>شماره: <span dir="ltr"><?= e($o['code']) ?></span><br>تاریخ: <?= jdate($o['created_at']) ?></div>
</div>
<div class="box">
  <div><b>خریدار:</b> <?= e($o['name']) ?><br><b>موبایل:</b> <span dir="ltr"><?= e(fa($o['phone'])) ?></span></div>
  <div><b>نشانی:</b> <?= e($o['province'] . '، ' . $o['city'] . '، ' . $o['address']) ?><?= $o['postal_code'] ? '<br><b>کد پستی:</b> ' . e(fa($o['postal_code'])) : '' ?></div>
</div>
<table>
  <thead><tr><th>#</th><th>کد فنی</th><th>شرح کالا</th><th>تعداد</th><th>فی (تومان)</th><th>جمع (تومان)</th></tr></thead>
  <tbody><?php foreach ($items as $i => $it): ?>
    <tr><td><?= fa($i + 1) ?></td><td dir="ltr"><?= e($it['sku']) ?></td><td><?= e($it['name']) ?></td><td><?= fa($it['qty']) ?></td><td><?= money($it['unit'], false) ?></td><td><?= money($it['total'], false) ?></td></tr>
  <?php endforeach ?></tbody>
  <tfoot>
    <tr><td colspan="5">جمع کالاها</td><td><?= money($o['subtotal'], false) ?></td></tr>
    <tr><td colspan="5">هزینه ارسال (<?= e(shipping_name($o['shipping_method'])) ?>)</td><td><?= $o['shipping_method'] === 'freight' ? 'پس‌کرایه' : money($o['shipping_cost'], false) ?></td></tr>
    <tr class="sum"><td colspan="5">مبلغ کل</td><td><?= money($o['total'], false) ?></td></tr>
  </tfoot>
</table>
<?php if ($o['note']): ?><p><b>توضیحات مشتری:</b> <?= e($o['note']) ?></p><?php endif ?>
<button class="btn" onclick="print()">چاپ</button>
</body></html>
