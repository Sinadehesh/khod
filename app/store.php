<?php
declare(strict_types=1);

const PROVINCES = [
    'تهران', 'البرز', 'اصفهان', 'فارس', 'خراسان رضوی', 'آذربایجان شرقی', 'آذربایجان غربی', 'اردبیل', 'ایلام',
    'بوشهر', 'چهارمحال و بختیاری', 'خراسان جنوبی', 'خراسان شمالی', 'خوزستان', 'زنجان', 'سمنان',
    'سیستان و بلوچستان', 'قزوین', 'قم', 'کردستان', 'کرمان', 'کرمانشاه', 'کهگیلویه و بویراحمد', 'گلستان',
    'گیلان', 'لرستان', 'مازندران', 'مرکزی', 'هرمزگان', 'همدان', 'یزد',
];

const ORDER_STATUS = [
    'pending_payment' => 'در انتظار پرداخت',
    'awaiting_review' => 'در انتظار تأیید',
    'paid'            => 'پرداخت‌شده',
    'processing'      => 'در حال آماده‌سازی',
    'shipped'         => 'ارسال‌شده',
    'delivered'       => 'تحویل‌شده',
    'cancelled'       => 'لغوشده',
];
const PAID_STATUSES = ['paid', 'processing', 'shipped', 'delivered'];

const DEFAULT_WEIGHT = 250; // grams, when a product has no weight

function default_shipping(): array
{
    $zone1 = ['تهران', 'البرز'];
    $zone2 = ['قم', 'مرکزی', 'قزوین', 'سمنان', 'مازندران', 'گیلان', 'زنجان', 'اصفهان', 'همدان', 'گلستان'];
    $zones = [];
    foreach (PROVINCES as $p) $zones[$p] = in_array($p, $zone1, true) ? 1 : (in_array($p, $zone2, true) ? 2 : 3);
    return [
        'free_over' => 0,
        'zones' => $zones,
        'methods' => [
            ['id' => 'post', 'name' => 'پست پیشتاز', 'eta' => '۲ تا ۵ روز کاری', 'active' => true, 'cod' => false, 'max_kg' => 30,
             'base' => [70000, 85000, 100000], 'per_kg' => [15000, 20000, 25000]],
            ['id' => 'tipax', 'name' => 'تیپاکس', 'eta' => '۱ تا ۳ روز کاری', 'active' => true, 'cod' => false, 'max_kg' => 0,
             'base' => [110000, 140000, 170000], 'per_kg' => [25000, 30000, 35000]],
            ['id' => 'freight', 'name' => 'باربری (پس‌کرایه)', 'eta' => 'بسته به مقصد', 'active' => true, 'cod' => true, 'max_kg' => 0,
             'base' => [0, 0, 0], 'per_kg' => [0, 0, 0], 'note' => 'کرایه هنگام تحویل بار به باربری پرداخت می‌شود. مناسب سفارش‌های عمده.'],
        ],
    ];
}

function site_info(): array
{
    return setting('site', [
        'name' => 'کارنیک',
        'brand' => 'KARNIK',
        'legal_name' => 'خودرو ایرانیان کار نیک صنعت',
        'tagline' => 'واردکننده و تأمین‌کننده قطعات یدکی خودروهای داخلی و چینی',
        'about' => 'مجموعه‌ای فعال در زمینه تأمین، واردات و عرضه قطعات یدکی خودرو با هدف ارائه محصولات باکیفیت، قیمت رقابتی و خدمات مناسب به مشتریان در سراسر کشور.',
        'phone' => '',
        'mobile' => '',
        'whatsapp' => '',
        'telegram' => '',
        'instagram' => '',
        'email' => '',
        'address' => '',
        'hours' => 'شنبه تا پنجشنبه، ۹ تا ۱۸',
        'enamad' => '',
        'card_number' => '',
        'card_holder' => '',
        'card_bank' => '',
        'terms' => '',
    ]);
}

function payment_settings(): array
{
    return setting('payment', [
        'zarinpal_merchant' => '',
        'zarinpal_sandbox' => false,
        'card_enabled' => true,
        'call_enabled' => true,
    ]);
}

/** Payment methods the customer can choose right now. */
function payment_methods(): array
{
    $p = payment_settings();
    $s = site_info();
    $m = [];
    if (trim((string) $p['zarinpal_merchant']) !== '') {
        $m['online'] = ['title' => 'پرداخت آنلاین', 'desc' => 'پرداخت امن با همه کارت‌های عضو شتاب'];
    }
    if ($p['card_enabled'] && trim((string) $s['card_number']) !== '') {
        $m['card'] = ['title' => 'کارت به کارت', 'desc' => 'شماره کارت پس از ثبت سفارش نمایش داده می‌شود'];
    }
    if ($p['call_enabled'] || !$m) {
        $m['call'] = ['title' => 'ثبت سفارش و هماهنگی تلفنی', 'desc' => 'کارشناس ما برای تأیید و پرداخت با شما تماس می‌گیرد'];
    }
    return $m;
}

// ---------- customers ----------

function current_customer(): ?array
{
    static $c = false;
    if ($c === false) {
        $c = empty($_SESSION['cid']) ? null : row('SELECT * FROM customers WHERE id = ?', [(int) $_SESSION['cid']]);
    }
    return $c;
}

function is_wholesale(): bool
{
    $c = current_customer();
    return $c && $c['kind'] === 'wholesale' && $c['status'] === 'approved';
}

// ---------- vehicles ----------

function vehicle_label(array $v): string
{
    return $v['model'] . ($v['engine'] !== '' ? ' (' . $v['engine'] . ')' : '');
}

function vehicles_all(): array
{
    static $all = null;
    return $all ??= rows('SELECT * FROM vehicles ORDER BY sort, id');
}

function current_car(): ?array
{
    $id = (int) ($_COOKIE['kn_car'] ?? 0);
    if (!$id) return null;
    foreach (vehicles_all() as $v) if ((int) $v['id'] === $id) return $v;
    return null;
}

// ---------- categories ----------

function categories(bool $onlyActive = true): array
{
    return rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.active = 1) AS n
                 FROM categories c ' . ($onlyActive ? 'WHERE c.active = 1 ' : '') . 'ORDER BY c.sort, c.id');
}

function category_by_slug(string $slug): ?array
{
    return row('SELECT * FROM categories WHERE slug = ? AND active = 1', [$slug]);
}

// ---------- products ----------

function product_decode(array $p): array
{
    $p['images'] = json_decode($p['images'] ?? '[]', true) ?: [];
    $p['specs'] = json_decode($p['specs'] ?? '[]', true) ?: [];
    return $p;
}

function unit_price(array $p): int
{
    if (is_wholesale() && (int) $p['wholesale_price'] > 0) return (int) $p['wholesale_price'];
    return (int) $p['price'];
}

function product_url(array $p): string
{
    return '/p/' . rawurlencode($p['slug']);
}

function product_by_slug(string $slug): ?array
{
    $p = row('SELECT p.*, c.slug AS cat_slug, c.name AS cat_name, c.icon AS cat_icon
              FROM products p LEFT JOIN categories c ON c.id = p.category_id
              WHERE p.slug = ? AND p.active = 1', [$slug]);
    return $p ? product_decode($p) : null;
}

function product_vehicle_ids(int $id): array
{
    return array_map('intval', array_column(rows('SELECT vehicle_id FROM product_vehicles WHERE product_id = ?', [$id]), 'vehicle_id'));
}

function product_vehicles(int $id): array
{
    return rows('SELECT v.* FROM vehicles v JOIN product_vehicles pv ON pv.vehicle_id = v.id WHERE pv.product_id = ? ORDER BY v.sort, v.id', [$id]);
}

/**
 * Storefront listing. Filters: cat (slug), q (text or part number), brand (list), car (vehicle id), instock, sort.
 */
function product_list(array $f, int $page = 1, int $per = 24): array
{
    $where = ['p.active = 1', '(c.id IS NULL OR c.active = 1)'];
    $args = [];
    $order = 'CASE WHEN p.stock > 0 THEN 0 ELSE 1 END, p.featured DESC, p.id DESC';

    if (!empty($f['cat'])) {
        $where[] = 'c.slug = ?';
        $args[] = $f['cat'];
    }
    if (!empty($f['q'])) {
        $tokens = array_slice(array_filter(explode(' ', norm($f['q']))), 0, 6);
        $skuq = sku_norm($f['q']);
        $text = [];
        foreach ($tokens as $t) {
            $text[] = 'p.search LIKE ?';
            $args[] = '%' . $t . '%';
        }
        $cond = $text ? '(' . implode(' AND ', $text) . ')' : '0';
        if (strlen($skuq) >= 3) {
            $cond .= ' OR p.sku_norm LIKE ?';
            $args[] = '%' . $skuq . '%';
            $order = 'CASE WHEN p.sku_norm = ' . db()->quote($skuq) . ' THEN 0 ELSE 1 END, ' . $order;
        }
        $where[] = '(' . $cond . ')';
    }
    if (!empty($f['brand'])) {
        $brands = array_values(array_filter((array) $f['brand'], 'is_string'));
        if ($brands) {
            $where[] = 'p.brand IN (' . implode(',', array_fill(0, count($brands), '?')) . ')';
            array_push($args, ...$brands);
        }
    }
    if (!empty($f['car'])) {
        $where[] = 'EXISTS (SELECT 1 FROM product_vehicles pv WHERE pv.product_id = p.id AND pv.vehicle_id = ?)';
        $args[] = (int) $f['car'];
    }
    if (!empty($f['instock'])) $where[] = 'p.stock > 0';

    $order = match ($f['sort'] ?? '') {
        'cheap' => 'CASE WHEN p.price > 0 THEN 0 ELSE 1 END, p.price ASC',
        'exp' => 'p.price DESC',
        'new' => 'p.id DESC',
        default => $order,
    };

    $from = 'FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where);
    $total = (int) val('SELECT COUNT(*) ' . $from, $args);
    $car = (int) ($f['fits'] ?? 0);
    $items = rows('SELECT p.*, c.slug AS cat_slug, c.name AS cat_name, c.icon AS cat_icon,
                   (SELECT COUNT(*) FROM product_vehicles pv WHERE pv.product_id = p.id) AS fit_count,
                   EXISTS (SELECT 1 FROM product_vehicles pv WHERE pv.product_id = p.id AND pv.vehicle_id = ' . $car . ') AS fits
                   ' . $from . ' ORDER BY ' . $order . ' LIMIT ' . $per . ' OFFSET ' . (max(1, $page) - 1) * $per, $args);
    return ['items' => array_map('product_decode', $items), 'total' => $total, 'pages' => max(1, (int) ceil($total / $per))];
}

function brands_in(?string $catSlug): array
{
    $sql = 'SELECT p.brand, COUNT(*) AS n FROM products p LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.active = 1 AND p.brand <> \'\'' . ($catSlug ? ' AND c.slug = ?' : '') . ' GROUP BY p.brand ORDER BY n DESC, p.brand';
    return rows($sql, $catSlug ? [$catSlug] : []);
}

function category_resolve($v): ?int
{
    if ($v === null || $v === '') return null;
    if (is_numeric($v)) return (int) $v ?: null;
    $n = norm($v);
    foreach (categories(false) as $c) {
        if (norm($c['name']) === $n || $c['slug'] === trim((string) $v)) return (int) $c['id'];
    }
    return null;
}

/** Create or update a product from admin form or spreadsheet row. Throws InvalidArgumentException on bad input. */
function product_save(array $d, ?int $id = null): int
{
    $sku = trim(en_digits((string) ($d['sku'] ?? '')));
    $name = trim((string) ($d['name'] ?? ''));
    if ($sku === '' || mb_strlen($sku) > 60) throw new InvalidArgumentException('کد فنی الزامی است.');
    if ($name === '') throw new InvalidArgumentException('نام محصول الزامی است.');
    // BKR6E-11, bkr6e 11 and BKR6E11 are the same part number.
    $dupe = val('SELECT id FROM products WHERE (sku = ? OR (sku_norm = ? AND sku_norm <> \'\'))' . ($id ? ' AND id <> ' . $id : ''), [$sku, sku_norm($sku)]);
    if ($dupe) throw new InvalidArgumentException('کد فنی «' . $sku . '» برای محصول دیگری ثبت شده است.');

    $images = array_values(array_filter(array_map('strval', (array) ($d['images'] ?? [])),
        fn($u) => str_starts_with($u, '/uploads/') || preg_match('#^https?://#', $u)));
    $specs = [];
    foreach ((array) ($d['specs'] ?? []) as $s) {
        if (is_array($s) && trim((string) ($s[0] ?? '')) !== '' && trim((string) ($s[1] ?? '')) !== '') {
            $specs[] = [trim((string) $s[0]), trim((string) $s[1])];
        }
    }

    $f = [
        'sku' => $sku,
        'sku_norm' => sku_norm($sku),
        'name' => $name,
        'category_id' => category_resolve($d['category_id'] ?? ($d['category'] ?? null)),
        'brand' => trim((string) ($d['brand'] ?? '')),
        'origin' => trim((string) ($d['origin'] ?? '')),
        'price' => max(0, to_int($d['price'] ?? 0)),
        'wholesale_price' => max(0, to_int($d['wholesale_price'] ?? 0)),
        'old_price' => max(0, to_int($d['old_price'] ?? 0)),
        'stock' => max(0, to_int($d['stock'] ?? 0)),
        'weight' => max(0, to_int($d['weight'] ?? 0)),
        'images' => json_encode($images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'specs' => json_encode($specs, JSON_UNESCAPED_UNICODE),
        'description' => trim((string) ($d['description'] ?? '')),
        'active' => empty($d['active']) ? 0 : 1,
        'featured' => empty($d['featured']) ? 0 : 1,
        'updated_at' => time(),
    ];

    return tx(function () use ($f, $id, $d) {
        if ($id) {
            $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
            if (!val('SELECT 1 FROM products WHERE id = ?', [$id])) throw new InvalidArgumentException('محصول پیدا نشد.');
            q("UPDATE products SET $sets WHERE id = ?", [...array_values($f), $id]);
        } else {
            $f['slug'] = 'tmp-' . bin2hex(random_bytes(6));
            q('INSERT INTO products (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
            $id = (int) db()->lastInsertId();
            $base = str_contains(sku_norm($f['name']), $f['sku_norm']) ? $f['name'] : $f['name'] . ' ' . $f['sku'];
            q('UPDATE products SET slug = ? WHERE id = ?', [unique_slug($base, $id), $id]);
        }
        if (array_key_exists('vehicles', $d)) {
            q('DELETE FROM product_vehicles WHERE product_id = ?', [$id]);
            foreach (array_unique(array_map('intval', (array) $d['vehicles'])) as $vid) {
                if ($vid > 0) q('INSERT OR IGNORE INTO product_vehicles(product_id, vehicle_id) SELECT ?, id FROM vehicles WHERE id = ?', [$id, $vid]);
            }
        }
        product_reindex($id);
        return $id;
    });
}

function unique_slug(string $base, int $id): string
{
    $slug = slugify($base) ?: 'p';
    $try = $slug;
    for ($i = 2; val('SELECT 1 FROM products WHERE slug = ? AND id <> ?', [$try, $id]); $i++) $try = $slug . '-' . $i;
    return $try;
}

function product_reindex(int $id): void
{
    $p = row('SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$id]);
    if (!$p) return;
    $parts = [$p['name'], $p['brand'], $p['sku'], $p['sku_norm'], $p['cat_name'] ?? '', $p['origin']];
    foreach (product_vehicles($id) as $v) $parts[] = $v['maker'] . ' ' . $v['model'] . ' ' . $v['engine'];
    foreach (json_decode($p['specs'], true) ?: [] as $s) $parts[] = $s[1];
    q('UPDATE products SET search = ? WHERE id = ?', [norm(implode(' ', $parts)), $id]);
}

// ---------- shipping, cart, orders ----------

function shipping_options(string $province, int $weightG, int $subtotal): array
{
    $s = setting('shipping', default_shipping());
    if (!in_array($province, PROVINCES, true)) return [];
    $zone = min(3, max(1, (int) ($s['zones'][$province] ?? 3))) - 1;
    $kg = max(1, (int) ceil($weightG / 1000));
    $out = [];
    foreach ($s['methods'] as $m) {
        if (empty($m['active'])) continue;
        if (!empty($m['max_kg']) && $kg > (int) $m['max_kg']) continue;
        $cost = 0;
        if (empty($m['cod'])) {
            $cost = (int) ($m['base'][$zone] ?? 0) + (int) ($m['per_kg'][$zone] ?? 0) * ($kg - 1);
            if ((int) $s['free_over'] > 0 && $subtotal >= (int) $s['free_over']) $cost = 0;
        }
        $out[] = ['id' => $m['id'], 'name' => $m['name'], 'eta' => $m['eta'] ?? '', 'cost' => $cost,
                  'cod' => !empty($m['cod']), 'note' => $m['note'] ?? ''];
    }
    return $out;
}

/** Price a cart against the live catalogue. Never trusts client prices. */
function cart_quote(array $items, string $province = '', string $method = ''): array
{
    $qty = [];
    foreach ($items as $it) {
        $id = (int) ($it['id'] ?? 0);
        $n = (int) ($it['qty'] ?? 0);
        if ($id > 0 && $n > 0) $qty[$id] = min(999, ($qty[$id] ?? 0) + $n);
    }
    $qty = array_slice($qty, 0, 100, true);
    $lines = [];
    $subtotal = 0;
    $weight = 0;
    $problems = 0;
    if ($qty) {
        $ph = implode(',', array_fill(0, count($qty), '?'));
        $found = [];
        foreach (rows("SELECT p.*, c.icon AS cat_icon FROM products p LEFT JOIN categories c ON c.id = p.category_id
                       WHERE p.id IN ($ph) AND p.active = 1", array_keys($qty)) as $p) {
            $found[(int) $p['id']] = product_decode($p);
        }
        foreach ($qty as $id => $n) {
            $p = $found[$id] ?? null;
            if (!$p) {
                $lines[] = ['id' => $id, 'gone' => true, 'ok' => false, 'qty' => $n];
                $problems++;
                continue;
            }
            $unit = unit_price($p);
            $ok = $unit > 0 && (int) $p['stock'] >= $n;
            if (!$ok) $problems++;
            $lines[] = [
                'id' => $id, 'name' => $p['name'], 'sku' => $p['sku'], 'brand' => $p['brand'], 'url' => product_url($p),
                'image' => $p['images'][0] ?? null, 'icon' => $p['cat_icon'] ?? 'part',
                'unit' => $unit, 'qty' => $n, 'total' => $unit * $n, 'stock' => (int) $p['stock'], 'ok' => $ok,
            ];
            $subtotal += $unit * $n;
            $weight += ((int) $p['weight'] ?: DEFAULT_WEIGHT) * $n;
        }
    }
    $options = $province !== '' ? shipping_options($province, $weight, $subtotal) : [];
    $chosen = null;
    foreach ($options as $o) if ($o['id'] === $method) $chosen = $o;
    $ship = $chosen['cost'] ?? 0;
    return [
        'lines' => $lines, 'subtotal' => $subtotal, 'weight' => $weight, 'options' => $options,
        'method' => $chosen['id'] ?? null, 'shipping' => $ship, 'total' => $subtotal + $ship,
        'problems' => $problems, 'wholesale' => is_wholesale(),
    ];
}

function order_create(array $in): array
{
    $name = trim(mb_substr((string) ($in['name'] ?? ''), 0, 80));
    $phone = phone_norm($in['phone'] ?? '');
    $province = (string) ($in['province'] ?? '');
    $city = trim(mb_substr((string) ($in['city'] ?? ''), 0, 60));
    $address = trim(mb_substr((string) ($in['address'] ?? ''), 0, 400));
    $postal = preg_replace('/\D/', '', en_digits((string) ($in['postal_code'] ?? '')));
    $note = trim(mb_substr((string) ($in['note'] ?? ''), 0, 500));
    $pay = (string) ($in['payment'] ?? '');

    $errors = [];
    if (mb_strlen($name) < 3) $errors['name'] = 'نام و نام خانوادگی را کامل بنویسید.';
    if (!valid_mobile($phone)) $errors['phone'] = 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.';
    if (!in_array($province, PROVINCES, true)) $errors['province'] = 'استان را انتخاب کنید.';
    if (mb_strlen($city) < 2) $errors['city'] = 'شهر را بنویسید.';
    if (mb_strlen($address) < 10) $errors['address'] = 'نشانی را کامل‌تر بنویسید (خیابان، کوچه، پلاک).';
    if ($postal !== '' && strlen($postal) !== 10) $errors['postal_code'] = 'کد پستی ۱۰ رقم است.';
    if (!isset(payment_methods()[$pay])) $errors['payment'] = 'روش پرداخت را انتخاب کنید.';

    $quote = cart_quote((array) ($in['items'] ?? []), $province, (string) ($in['shipping'] ?? ''));
    if (!$quote['lines']) $errors['cart'] = 'سبد خرید خالی است.';
    elseif ($quote['problems']) $errors['cart'] = 'موجودی یا قیمت برخی اقلام تغییر کرده است. سبد خرید را بررسی کنید.';
    if (!$quote['method'] && in_array($province, PROVINCES, true)) $errors['shipping'] = 'روش ارسال را انتخاب کنید.';
    if ($errors) throw new DomainException(json_encode($errors, JSON_UNESCAPED_UNICODE));

    $items = array_map(fn($l) => ['id' => $l['id'], 'sku' => $l['sku'], 'name' => $l['name'], 'brand' => $l['brand'],
                                  'qty' => $l['qty'], 'unit' => $l['unit'], 'total' => $l['total']], $quote['lines']);
    $token = bin2hex(random_bytes(12));
    $customer = current_customer();
    q('INSERT INTO orders (token, customer_id, name, phone, province, city, address, postal_code, note, items, subtotal,
                           shipping_method, shipping_cost, total, weight, wholesale, payment_method, status)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
        $token, $customer['id'] ?? null, $name, $phone, $province, $city, $address, $postal, $note,
        json_encode($items, JSON_UNESCAPED_UNICODE), $quote['subtotal'], $quote['method'], $quote['shipping'],
        $quote['total'], $quote['weight'], $quote['wholesale'] ? 1 : 0, $pay,
        $pay === 'online' ? 'pending_payment' : 'awaiting_review',
    ]);
    $id = (int) db()->lastInsertId();
    q('UPDATE orders SET code = ? WHERE id = ?', ['KN' . (10000 + $id), $id]);
    return row('SELECT * FROM orders WHERE id = ?', [$id]);
}

function order_url(array $o): string
{
    return '/order/' . $o['code'] . '?t=' . $o['token'];
}

function shipping_name(string $id): string
{
    foreach (setting('shipping', default_shipping())['methods'] as $m) if ($m['id'] === $id) return $m['name'];
    return $id;
}

/** Change order status, deducting stock when it becomes paid and restoring it on cancellation. */
function order_set_status(int $id, string $status, array $extra = []): void
{
    if (!isset(ORDER_STATUS[$status])) throw new InvalidArgumentException('وضعیت نامعتبر است.');
    tx(function () use ($id, $status, $extra) {
        $o = row('SELECT * FROM orders WHERE id = ?', [$id]);
        if (!$o) throw new InvalidArgumentException('سفارش پیدا نشد.');
        $deducted = (int) $o['stock_deducted'];
        $items = json_decode($o['items'], true) ?: [];
        if (in_array($status, PAID_STATUSES, true) && !$deducted) {
            foreach ($items as $it) q('UPDATE products SET stock = MAX(0, stock - ?) WHERE id = ?', [(int) $it['qty'], (int) $it['id']]);
            $deducted = 1;
        } elseif ($status === 'cancelled' && $deducted) {
            foreach ($items as $it) q('UPDATE products SET stock = stock + ? WHERE id = ?', [(int) $it['qty'], (int) $it['id']]);
            $deducted = 0;
        }
        $fields = ['status' => $status, 'stock_deducted' => $deducted, 'updated_at' => time()];
        foreach (['payment_ref', 'payment_authority', 'tracking_code', 'admin_note'] as $k) {
            if (array_key_exists($k, $extra)) $fields[$k] = (string) $extra[$k];
        }
        $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
        q("UPDATE orders SET $sets WHERE id = ?", [...array_values($fields), $id]);
    });
}
