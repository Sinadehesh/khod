<?php
declare(strict_types=1);
/** @var string $path @var string $method */

if ($path === '/api/suggest') {
    $q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 60));
    if (mb_strlen($q) < 2) json_out(['products' => [], 'vehicles' => []]);
    $car = current_car();
    $items = product_list(['q' => $q, 'fits' => $car['id'] ?? 0], 1, 6)['items'];
    $nq = norm($q);
    $vehicles = [];
    foreach (vehicles_all() as $v) {
        if (str_contains(norm($v['maker'] . ' ' . $v['model'] . ' ' . $v['engine']), $nq)) $vehicles[] = ['id' => (int) $v['id'], 'label' => vehicle_label($v), 'maker' => $v['maker']];
        if (count($vehicles) >= 3) break;
    }
    json_out([
        'products' => array_map(fn($p) => [
            'name' => $p['name'], 'sku' => $p['sku'], 'url' => product_url($p), 'image' => $p['images'][0] ?? null,
            'icon' => $p['cat_icon'] ?? 'part', 'price' => unit_price($p) > 0 ? money(unit_price($p)) : 'استعلام قیمت',
            'in' => (int) $p['stock'] > 0, 'fits' => $car ? (bool) $p['fits'] : null,
        ], $items),
        'vehicles' => $vehicles,
    ]);
}

if ($method !== 'POST') json_error('روش درخواست نامعتبر است.', 405);
require_csrf();
$in = read_json();

if ($path === '/api/quote') {
    json_out(['ok' => true] + cart_quote((array) ($in['items'] ?? []), (string) ($in['province'] ?? ''), (string) ($in['shipping'] ?? '')));
}

if ($path === '/api/order') {
    if (!rate_limit('order', 15, 3600)) json_error('تعداد سفارش‌ها از این دستگاه زیاد است. لطفاً با پشتیبانی تماس بگیرید.', 429);
    try {
        $o = order_create($in);
    } catch (DomainException $e) {
        json_error('لطفاً موارد مشخص‌شده را اصلاح کنید.', 422, ['fields' => json_decode($e->getMessage(), true)]);
    }
    $_SESSION['fresh_order'] = $o['code'];
    $to = $o['payment_method'] === 'online' ? '/pay/start?o=' . $o['code'] . '&t=' . $o['token'] : order_url($o);
    json_out(['ok' => true, 'code' => $o['code'], 'redirect' => $to]);
}

if ($path === '/api/notify') {
    $phone = phone_norm($in['phone'] ?? '');
    $pid = (int) ($in['product'] ?? 0);
    if (!valid_mobile($phone)) json_error('شماره موبایل معتبر نیست.', 422);
    if (!val('SELECT 1 FROM products WHERE id = ? AND active = 1', [$pid])) json_error('محصول پیدا نشد.', 404);
    if (!rate_limit('notify', 20, 3600)) json_error('درخواست‌ها زیاد است. بعداً تلاش کنید.', 429);
    q('INSERT INTO stock_alerts (product_id, phone) VALUES (?, ?) ON CONFLICT(product_id, phone) DO UPDATE SET done = 0', [$pid, $phone]);
    json_out(['ok' => true, 'message' => 'ثبت شد. به محض موجود شدن به شما خبر می‌دهیم.']);
}

json_error('یافت نشد.', 404);
