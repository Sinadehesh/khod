<?php
declare(strict_types=1);
/** @var string $path @var string $method */

header('X-Robots-Tag: noindex');

function admin_hash(): string
{
    return (string) (setting('admin', [])['hash'] ?? '');
}

function is_admin(): bool
{
    return !empty($_SESSION['admin']) && admin_hash() !== '';
}

function admin_page(string $mode, ?string $error = null): never
{
    $s = site_info();
    $token = csrf_token();
    ?><!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>پنل مدیریت | <?= e($s['name']) ?></title>
<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>"></head>
<body class="<?= $mode === 'app' ? 'app' : 'gate' ?>">
<?php if ($mode === 'app'): ?>
  <div id="app"></div>
  <script type="application/json" id="admin-data"><?= json_encode(['csrf' => $token, 'site' => $s['name']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  <script src="<?= asset('vendor/xlsx.mini.min.js') ?>" defer></script>
  <script src="<?= asset('js/admin.js') ?>" defer></script>
<?php else: ?>
  <form class="gate-card" method="post" action="/admin/<?= $mode ?>">
    <img src="/assets/img/favicon.svg" alt="" width="56" height="56">
    <h1><?= $mode === 'setup' ? 'ساخت رمز مدیر' : 'ورود به پنل مدیریت' ?></h1>
    <?php if ($mode === 'setup'): ?><p>اولین ورود است. یک رمز قوی (حداقل ۸ کاراکتر) برای مدیر سایت انتخاب کنید.</p><?php endif ?>
    <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
    <?php if ($mode === 'setup' && cfg('setup_key')): ?><label>کلید نصب<input name="key" required></label><?php endif ?>
    <label>رمز عبور<input type="password" name="password" required autocomplete="<?= $mode === 'setup' ? 'new-password' : 'current-password' ?>" autofocus></label>
    <?php if ($mode === 'setup'): ?><label>تکرار رمز<input type="password" name="password2" required autocomplete="new-password"></label><?php endif ?>
    <button type="submit"><?= $mode === 'setup' ? 'ذخیره و ورود' : 'ورود' ?></button>
  </form>
<?php endif ?>
</body></html><?php
    exit;
}

// ---------- gate ----------

if ($path === '/admin/setup' && $method === 'POST') {
    require_csrf();
    if (admin_hash() !== '') redirect('/admin');
    $pw = (string) ($_POST['password'] ?? '');
    if (cfg('setup_key') && !hash_equals((string) cfg('setup_key'), (string) ($_POST['key'] ?? ''))) admin_page('setup', 'کلید نصب درست نیست.');
    if (mb_strlen($pw) < 8) admin_page('setup', 'رمز باید حداقل ۸ کاراکتر باشد.');
    if ($pw !== ($_POST['password2'] ?? '')) admin_page('setup', 'تکرار رمز یکسان نیست.');
    save_setting('admin', ['hash' => password_hash($pw, PASSWORD_DEFAULT)]);
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    redirect('/admin');
}

if ($path === '/admin/login' && $method === 'POST') {
    require_csrf();
    if (!rate_limit('admin', 8, 900)) admin_page('login', 'تلاش‌های ناموفق زیاد بود. ۱۵ دقیقه بعد دوباره امتحان کنید.');
    if (admin_hash() !== '' && password_verify((string) ($_POST['password'] ?? ''), admin_hash())) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        redirect('/admin');
    }
    admin_page('login', 'رمز عبور درست نیست.');
}

if ($path === '/admin/logout' && $method === 'POST') {
    require_csrf();
    unset($_SESSION['admin']);
    session_regenerate_id(true);
    redirect('/admin');
}

if (!is_admin()) {
    if (str_starts_with($path, '/admin/api/')) json_error('وارد نشده‌اید.', 401);
    admin_page(admin_hash() === '' ? 'setup' : 'login');
}

if ($path === '/admin' || $path === '/admin/') admin_page('app');

if (preg_match('#^/admin/invoice/(\d+)$#', $path, $m)) {
    $o = row('SELECT * FROM orders WHERE id = ?', [(int) $m[1]]);
    if (!$o) not_found();
    echo view('invoice', ['o' => $o]);
    exit;
}

if (!str_starts_with($path, '/admin/api/')) not_found();

// ---------- JSON API ----------

$action = substr($path, strlen('/admin/api/'));
if ($method === 'POST') require_csrf();
$in = $method === 'POST' ? read_json() : $_GET;

function admin_product_row(array $p): array
{
    $img = json_decode($p['images'], true)[0] ?? null;
    return [
        'id' => (int) $p['id'], 'sku' => $p['sku'], 'name' => $p['name'], 'brand' => $p['brand'], 'category' => $p['cat_name'] ?? '',
        'price' => (int) $p['price'], 'wholesale_price' => (int) $p['wholesale_price'], 'stock' => (int) $p['stock'],
        'active' => (bool) $p['active'], 'featured' => (bool) $p['featured'], 'image' => $img, 'slug' => $p['slug'],
    ];
}

function admin_save_upload(string $dataUrl): string
{
    if (!preg_match('#^data:image/(jpeg|png|webp|gif);base64,#', $dataUrl, $m)) throw new InvalidArgumentException('فرمت تصویر پشتیبانی نمی‌شود.');
    $bin = base64_decode(substr($dataUrl, strlen($m[0])), true);
    if ($bin === false || strlen($bin) > 4 * 1024 * 1024) throw new InvalidArgumentException('تصویر خراب است یا حجمش بیش از ۴ مگابایت است.');
    $info = @getimagesizefromstring($bin);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$info[2] ?? 0] ?? null;
    if (!$ext) throw new InvalidArgumentException('فایل تصویر معتبر نیست.');
    $dir = '/uploads/products/' . date('Ym');
    if (!is_dir(ROOT . $dir)) mkdir(ROOT . $dir, 0775, true);
    $name = $dir . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
    file_put_contents(ROOT . $name, $bin);
    return $name;
}

/** Map spreadsheet cell text to vehicle ids; unknown names are created under «سایر». */
function admin_match_vehicles(string $text, array &$warnings, bool $create): array
{
    $ids = [];
    foreach (preg_split('/[،,;|\n]+/u', $text) as $tok) {
        $n = norm($tok);
        if ($n === '') continue;
        $hit = [];
        foreach (vehicles_all() as $v) {
            $cands = [norm($v['model']), norm($v['model'] . ' ' . $v['engine']), norm($v['maker'] . ' ' . $v['model']), norm($v['maker'] . ' ' . $v['model'] . ' ' . $v['engine'])];
            if (in_array($n, $cands, true)) $hit[] = (int) $v['id'];
        }
        // Prefer exact engine match when the model has several engines.
        if (count($hit) > 1) {
            $exact = array_values(array_filter($hit, fn($id) => in_array($n, [norm(vehicle_label(row('SELECT * FROM vehicles WHERE id = ?', [$id])))], true)));
            if ($exact) $hit = $exact;
        }
        if (!$hit) {
            $warnings[] = 'خودروی «' . trim($tok) . '» در فهرست نبود' . ($create ? ' و با سازنده «سایر» اضافه شد.' : ' و ساخته خواهد شد.');
            if ($create) {
                q('INSERT OR IGNORE INTO vehicles (maker, model, engine, sort) VALUES (?, ?, \'\', 999)', ['سایر', trim($tok)]);
                $hit[] = (int) val('SELECT id FROM vehicles WHERE maker = ? AND model = ? AND engine = \'\'', ['سایر', trim($tok)]);
            }
        }
        array_push($ids, ...$hit);
    }
    return array_values(array_unique($ids));
}

function admin_parse_specs(string $text): array
{
    $out = [];
    foreach (preg_split('/[|\n]+/u', $text) as $part) {
        $kv = preg_split('/[:：]/u', $part, 2);
        if (count($kv) === 2 && trim($kv[0]) !== '' && trim($kv[1]) !== '') $out[] = [trim($kv[0]), trim($kv[1])];
    }
    return $out;
}

function admin_bool($v): bool
{
    $s = norm((string) $v);
    return !in_array($s, ['0', 'خیر', 'نه', 'no', 'false', 'غیرفعال', 'غیر فعال'], true);
}

switch ($action) {
    case 'dashboard':
        $paid = "'" . implode("','", PAID_STATUSES) . "'";
        json_out([
            'today' => (int) val('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [strtotime('today')]),
            'revenue30' => (int) val("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ($paid) AND created_at >= ?", [time() - 30 * 86400]),
            'toHandle' => (int) val("SELECT COUNT(*) FROM orders WHERE status IN ('awaiting_review','paid','processing')"),
            'wholesalePending' => (int) val("SELECT COUNT(*) FROM customers WHERE status = 'pending'"),
            'alerts' => (int) val('SELECT COUNT(*) FROM stock_alerts WHERE done = 0'),
            'products' => (int) val('SELECT COUNT(*) FROM products'),
            'outOfStock' => (int) val('SELECT COUNT(*) FROM products WHERE active = 1 AND stock <= 0'),
            'low' => array_map('admin_product_row', rows('SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
                     WHERE p.active = 1 AND p.stock <= 5 ORDER BY p.stock, p.name LIMIT 10')),
            'recent' => array_map(fn($o) => ['id' => (int) $o['id'], 'code' => $o['code'], 'name' => $o['name'], 'total' => (int) $o['total'],
                     'status' => $o['status'], 'date' => jdate($o['created_at'], true)], rows('SELECT * FROM orders ORDER BY id DESC LIMIT 8')),
        ]);

    case 'meta':
        json_out([
            'categories' => categories(false),
            'vehicles' => array_map(fn($v) => $v + ['label' => vehicle_label($v)], vehicles_all()),
            'brands' => array_column(rows("SELECT DISTINCT brand FROM products WHERE brand <> '' ORDER BY brand"), 'brand'),
            'statuses' => ORDER_STATUS, 'provinces' => PROVINCES,
        ]);

    case 'products':
        $where = ['1'];
        $args = [];
        if (($qq = trim((string) ($in['q'] ?? ''))) !== '') {
            $where[] = sku_norm($qq) !== '' ? '(p.search LIKE ? OR p.sku_norm LIKE ?)' : 'p.search LIKE ?';
            $args[] = '%' . norm($qq) . '%';
            if (sku_norm($qq) !== '') $args[] = '%' . sku_norm($qq) . '%';
        }
        if (!empty($in['cat'])) { $where[] = 'p.category_id = ?'; $args[] = (int) $in['cat']; }
        if (($in['stock'] ?? '') === 'out') $where[] = 'p.stock <= 0';
        if (($in['stock'] ?? '') === 'low') $where[] = 'p.stock BETWEEN 1 AND 5';
        if (($in['state'] ?? '') === 'off') $where[] = 'p.active = 0';
        if (($in['state'] ?? '') === 'noimg') $where[] = "p.images = '[]'";
        $per = 50;
        $page = max(1, (int) ($in['page'] ?? 1));
        $from = 'FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where);
        json_out([
            'total' => (int) val("SELECT COUNT(*) $from", $args), 'per' => $per, 'page' => $page,
            'items' => array_map('admin_product_row', rows("SELECT p.*, c.name AS cat_name $from ORDER BY p.id DESC LIMIT $per OFFSET " . ($page - 1) * $per, $args)),
        ]);

    case 'product':
        $p = row('SELECT * FROM products WHERE id = ?', [(int) ($in['id'] ?? 0)]);
        if (!$p) json_error('محصول پیدا نشد.', 404);
        $p = product_decode($p);
        $p['vehicles'] = product_vehicle_ids((int) $p['id']);
        json_out($p);

    case 'product_save':
        try {
            $id = product_save($in, !empty($in['id']) ? (int) $in['id'] : null);
        } catch (InvalidArgumentException $e) {
            json_error($e->getMessage(), 422);
        }
        json_out(['ok' => true, 'id' => $id]);

    case 'product_patch':
        $field = (string) ($in['field'] ?? '');
        $id = (int) ($in['id'] ?? 0);
        if (!in_array($field, ['price', 'wholesale_price', 'old_price', 'stock', 'active', 'featured'], true)) json_error('فیلد نامعتبر است.');
        $v = in_array($field, ['active', 'featured'], true) ? (int) !empty($in['value']) : max(0, to_int($in['value'] ?? 0));
        q("UPDATE products SET $field = ?, updated_at = ? WHERE id = ?", [$v, time(), $id]);
        json_out(['ok' => true, 'value' => $v]);

    case 'products_bulk':
        $ids = array_values(array_filter(array_map('intval', (array) ($in['ids'] ?? []))));
        if (!$ids) json_error('موردی انتخاب نشده است.');
        $ph = implode(',', array_fill(0, count($ids), '?'));
        match ($in['op'] ?? '') {
            'activate' => q("UPDATE products SET active = 1, updated_at = " . time() . " WHERE id IN ($ph)", $ids),
            'deactivate' => q("UPDATE products SET active = 0, updated_at = " . time() . " WHERE id IN ($ph)", $ids),
            'delete' => q("DELETE FROM products WHERE id IN ($ph)", $ids),
            default => json_error('عملیات نامعتبر است.'),
        };
        json_out(['ok' => true, 'count' => count($ids)]);

    case 'price_adjust':
        $fields = match ($in['field'] ?? 'both') { 'price' => ['price'], 'wholesale_price' => ['wholesale_price'], default => ['price', 'wholesale_price', 'old_price'] };
        $value = (float) en_digits((string) ($in['value'] ?? 0));
        $round = max(1, (int) ($in['round'] ?? 1000));
        $where = ['1'];
        $args = [];
        if (($in['scope'] ?? '') === 'category') { $where[] = 'category_id = ?'; $args[] = (int) $in['category_id']; }
        if (($in['scope'] ?? '') === 'brand') { $where[] = 'brand = ?'; $args[] = (string) $in['brand']; }
        if (($in['scope'] ?? '') === 'ids') {
            $ids = array_values(array_filter(array_map('intval', (array) ($in['ids'] ?? []))));
            if (!$ids) json_error('موردی انتخاب نشده است.');
            $where[] = 'id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            array_push($args, ...$ids);
        }
        if (!$value) json_error('مقدار تغییر را وارد کنید.');
        $sets = [];
        foreach ($fields as $f) {
            $expr = ($in['mode'] ?? 'percent') === 'percent' ? "$f * (1 + $value / 100.0)" : "$f + $value";
            $sets[] = "$f = CASE WHEN $f > 0 THEN MAX(0, CAST(ROUND(($expr) / $round) AS INTEGER) * $round) ELSE $f END";
        }
        $n = q('UPDATE products SET ' . implode(', ', $sets) . ', updated_at = ' . time() . ' WHERE ' . implode(' AND ', $where), $args)->rowCount();
        json_out(['ok' => true, 'count' => $n]);

    case 'upload':
        try {
            json_out(['ok' => true, 'url' => admin_save_upload((string) ($in['data'] ?? ''))]);
        } catch (InvalidArgumentException $e) {
            json_error($e->getMessage(), 422);
        }

    case 'attach_image':
        // Bulk photo upload: file name = part number (e.g. BKR6E-11.jpg, BKR6E-11-2.jpg).
        $base = preg_replace('/([-_ ]\d{1,2})?\.[a-z0-9]+$/i', '', (string) ($in['filename'] ?? ''));
        $p = row('SELECT id, images FROM products WHERE sku_norm = ?', [sku_norm($base)])
            ?? row('SELECT id, images FROM products WHERE sku_norm = ?', [sku_norm(preg_replace('/\.[a-z0-9]+$/i', '', (string) ($in['filename'] ?? '')))]);
        if (!$p) json_error('محصولی با کد فنی «' . $base . '» پیدا نشد.', 404);
        $imgs = json_decode($p['images'], true) ?: [];
        $imgs[] = (string) $in['url'];
        q('UPDATE products SET images = ?, updated_at = ? WHERE id = ?', [json_encode(array_values(array_unique($imgs)), JSON_UNESCAPED_SLASHES), time(), $p['id']]);
        json_out(['ok' => true, 'id' => (int) $p['id']]);

    case 'import':
        $rows = (array) ($in['rows'] ?? []);
        $commit = !empty($in['commit']);
        if (count($rows) > 5000) json_error('حداکثر ۵۰۰۰ ردیف در هر بار.');
        $report = [];
        $counts = ['create' => 0, 'update' => 0, 'error' => 0];
        $run = function () use ($rows, $commit, &$report, &$counts) {
            $seen = [];
            foreach ($rows as $i => $r) {
                $r = array_map(fn($v) => is_string($v) ? trim($v) : $v, (array) $r);
                $sku = trim(en_digits((string) ($r['sku'] ?? '')));
                $warn = [];
                $err = [];
                if ($sku === '') $err[] = 'کد فنی خالی است.';
                elseif (isset($seen[sku_norm($sku)])) $err[] = 'کد فنی در فایل تکراری است (ردیف ' . fa($seen[sku_norm($sku)]) . ').';
                $seen[sku_norm($sku)] = $i + 2;
                $existing = $sku === '' ? null
                    : (row('SELECT * FROM products WHERE sku = ?', [$sku])
                        ?? (sku_norm($sku) !== '' ? row('SELECT * FROM products WHERE sku_norm = ?', [sku_norm($sku)]) : null));
                $data = $existing ? product_decode($existing) : ['active' => 1];
                if ($existing) $data['vehicles'] = product_vehicle_ids((int) $existing['id']);
                $has = fn($k) => array_key_exists($k, $r) && $r[$k] !== '' && $r[$k] !== null;
                foreach (['name', 'brand', 'origin', 'description'] as $k) if ($has($k)) $data[$k] = (string) $r[$k];
                foreach (['price', 'wholesale_price', 'old_price', 'stock', 'weight'] as $k) {
                    if (!$has($k)) continue;
                    if (!preg_match('/\d/', en_digits((string) $r[$k]))) $err[] = 'مقدار «' . $r[$k] . '» برای ' . $k . ' عدد نیست.';
                    $data[$k] = to_int($r[$k]);
                }
                if ($has('category')) {
                    $cid = category_resolve($r['category']);
                    if (!$cid) $err[] = 'دسته‌بندی «' . $r['category'] . '» وجود ندارد.';
                    $data['category_id'] = $cid;
                } elseif (!$existing) $warn[] = 'دسته‌بندی ندارد.';
                if ($has('vehicles')) $data['vehicles'] = admin_match_vehicles((string) $r['vehicles'], $warn, $commit);
                if ($has('specs')) $data['specs'] = admin_parse_specs((string) $r['specs']);
                if ($has('images')) {
                    $imgs = [];
                    foreach (preg_split('/[،,\s]+/u', (string) $r['images']) as $im) {
                        if ($im === '') continue;
                        if (preg_match('#^https?://#', $im) || str_starts_with($im, '/uploads/')) $imgs[] = $im;
                        else $warn[] = 'تصویر «' . $im . '» نشانی کامل نیست؛ از «بارگذاری گروهی تصاویر» استفاده کنید.';
                    }
                    if ($imgs) $data['images'] = $imgs;
                }
                if ($has('active')) $data['active'] = admin_bool($r['active']);
                if ($has('featured')) $data['featured'] = admin_bool($r['featured']);
                $data['sku'] = $existing['sku'] ?? $sku;
                if (!$existing && empty($data['name'])) $err[] = 'نام محصول برای کالای جدید الزامی است.';
                if (!$existing && empty($data['price'])) $warn[] = 'قیمت ندارد؛ «استعلام قیمت» نمایش داده می‌شود.';

                $action = $err ? 'error' : ($existing ? 'update' : 'create');
                if (!$err && $commit) {
                    try {
                        product_save($data, $existing ? (int) $existing['id'] : null);
                    } catch (InvalidArgumentException $e) {
                        $err[] = $e->getMessage();
                        $action = 'error';
                    }
                }
                $counts[$action]++;
                if ($err || $warn || count($report) < 300) {
                    $report[] = ['row' => $i + 2, 'sku' => $sku, 'name' => $data['name'] ?? '', 'action' => $action, 'errors' => $err, 'warnings' => $warn];
                }
            }
        };
        $commit ? tx($run) : $run();
        json_out(['ok' => true, 'committed' => $commit, 'counts' => $counts, 'report' => $report]);

    case 'export':
        $cats = array_column(categories(false), 'name', 'id');
        $out = [];
        foreach (rows('SELECT * FROM products ORDER BY id') as $p) {
            $vs = array_map('vehicle_label', product_vehicles((int) $p['id']));
            $specs = json_decode($p['specs'], true) ?: [];
            $out[] = [
                'sku' => $p['sku'], 'name' => $p['name'], 'category' => $cats[$p['category_id']] ?? '', 'brand' => $p['brand'], 'origin' => $p['origin'],
                'price' => (int) $p['price'], 'wholesale_price' => (int) $p['wholesale_price'], 'old_price' => (int) $p['old_price'],
                'stock' => (int) $p['stock'], 'weight' => (int) $p['weight'], 'vehicles' => implode('، ', $vs),
                'specs' => implode(' | ', array_map(fn($s) => $s[0] . ': ' . $s[1], $specs)), 'description' => $p['description'],
                'images' => implode(', ', json_decode($p['images'], true) ?: []), 'active' => $p['active'] ? 'بله' : 'خیر', 'featured' => $p['featured'] ? 'بله' : 'خیر',
            ];
        }
        json_out(['rows' => $out]);

    case 'orders':
        $where = ['1'];
        $args = [];
        if (!empty($in['status'])) { $where[] = 'status = ?'; $args[] = (string) $in['status']; }
        if (($qq = trim(en_digits((string) ($in['q'] ?? '')))) !== '') {
            $where[] = '(code LIKE ? OR phone LIKE ? OR name LIKE ?)';
            array_push($args, '%' . strtoupper($qq) . '%', '%' . $qq . '%', '%' . $qq . '%');
        }
        $per = 30;
        $page = max(1, (int) ($in['page'] ?? 1));
        $w = implode(' AND ', $where);
        json_out([
            'total' => (int) val("SELECT COUNT(*) FROM orders WHERE $w", $args), 'per' => $per, 'page' => $page,
            'counts' => array_column(rows('SELECT status, COUNT(*) AS n FROM orders GROUP BY status'), 'n', 'status'),
            'items' => array_map(fn($o) => ['id' => (int) $o['id'], 'code' => $o['code'], 'name' => $o['name'], 'phone' => $o['phone'],
                'province' => $o['province'], 'total' => (int) $o['total'], 'status' => $o['status'], 'payment' => $o['payment_method'],
                'wholesale' => (bool) $o['wholesale'], 'date' => jdate($o['created_at'], true)],
                rows("SELECT * FROM orders WHERE $w ORDER BY id DESC LIMIT $per OFFSET " . ($page - 1) * $per, $args)),
        ]);

    case 'order':
        $o = row('SELECT * FROM orders WHERE id = ?', [(int) ($in['id'] ?? 0)]);
        if (!$o) json_error('سفارش پیدا نشد.', 404);
        $o['items'] = json_decode($o['items'], true);
        $o['date'] = jdate($o['created_at'], true);
        $o['shipping_name'] = shipping_name($o['shipping_method']);
        $o['url'] = order_url($o);
        json_out($o);

    case 'order_status':
        try {
            order_set_status((int) ($in['id'] ?? 0), (string) ($in['status'] ?? ''), array_intersect_key($in, array_flip(['tracking_code', 'admin_note'])));
        } catch (InvalidArgumentException $e) {
            json_error($e->getMessage(), 422);
        }
        json_out(['ok' => true]);

    case 'customers':
        json_out(rows('SELECT id, phone, name, shop, city, status, created_at FROM customers ORDER BY CASE status WHEN \'pending\' THEN 0 ELSE 1 END, id DESC'));

    case 'customer_status':
        if (!in_array($in['status'] ?? '', ['approved', 'rejected', 'pending'], true)) json_error('وضعیت نامعتبر است.');
        q('UPDATE customers SET status = ? WHERE id = ?', [$in['status'], (int) $in['id']]);
        json_out(['ok' => true]);

    case 'alerts':
        json_out(rows('SELECT a.id, a.phone, a.done, a.created_at, p.name, p.sku, p.stock, p.id AS product_id FROM stock_alerts a
                       JOIN products p ON p.id = a.product_id ORDER BY a.done, (p.stock > 0) DESC, a.id DESC LIMIT 500'));

    case 'alert_done':
        q('UPDATE stock_alerts SET done = 1 WHERE id = ?', [(int) $in['id']]);
        json_out(['ok' => true]);

    case 'category_save':
        $slug = trim((string) ($in['slug'] ?? '')) ?: slugify($in['name'] ?? '');
        if (trim((string) ($in['name'] ?? '')) === '' || !preg_match('/^[\p{L}\p{N}-]+$/u', $slug)) json_error('نام و نامک (فقط حروف، عدد و خط تیره) الزامی است.');
        $f = [$slug, trim($in['name']), (string) ($in['icon'] ?? 'part'), (string) ($in['intro'] ?? ''), (int) ($in['sort'] ?? 0), empty($in['active']) ? 0 : 1];
        try {
            if (!empty($in['id'])) q('UPDATE categories SET slug = ?, name = ?, icon = ?, intro = ?, sort = ?, active = ? WHERE id = ?', [...$f, (int) $in['id']]);
            else q('INSERT INTO categories (slug, name, icon, intro, sort, active) VALUES (?,?,?,?,?,?)', $f);
        } catch (PDOException $e) {
            json_error('این نامک قبلاً استفاده شده است.');
        }
        json_out(['ok' => true]);

    case 'category_delete':
        if (val('SELECT COUNT(*) FROM products WHERE category_id = ?', [(int) $in['id']])) json_error('این دسته محصول دارد. ابتدا محصولات را به دسته دیگری منتقل کنید یا دسته را غیرفعال کنید.');
        q('DELETE FROM categories WHERE id = ?', [(int) $in['id']]);
        json_out(['ok' => true]);

    case 'vehicle_save':
        $f = [trim((string) ($in['maker'] ?? '')), trim((string) ($in['model'] ?? '')), trim((string) ($in['engine'] ?? '')), (int) ($in['sort'] ?? 0)];
        if ($f[0] === '' || $f[1] === '') json_error('سازنده و مدل الزامی است.');
        try {
            if (!empty($in['id'])) q('UPDATE vehicles SET maker = ?, model = ?, engine = ?, sort = ? WHERE id = ?', [...$f, (int) $in['id']]);
            else q('INSERT INTO vehicles (maker, model, engine, sort) VALUES (?,?,?,?)', $f);
        } catch (PDOException $e) {
            json_error('این خودرو قبلاً ثبت شده است.');
        }
        if (!empty($in['id'])) foreach (rows('SELECT product_id FROM product_vehicles WHERE vehicle_id = ?', [(int) $in['id']]) as $r) product_reindex((int) $r['product_id']);
        json_out(['ok' => true]);

    case 'vehicle_delete':
        q('DELETE FROM vehicles WHERE id = ?', [(int) $in['id']]);
        json_out(['ok' => true]);

    case 'settings':
        json_out(['site' => site_info(), 'payment' => payment_settings(), 'shipping' => setting('shipping', default_shipping()), 'provinces' => PROVINCES]);

    case 'settings_save':
        if (isset($in['site'])) {
            $cur = site_info();
            foreach ($cur as $k => $_) if (array_key_exists($k, $in['site'])) $cur[$k] = trim((string) $in['site'][$k]);
            save_setting('site', $cur);
        }
        if (isset($in['payment'])) {
            $p = $in['payment'];
            save_setting('payment', [
                'zarinpal_merchant' => trim((string) ($p['zarinpal_merchant'] ?? '')), 'zarinpal_sandbox' => !empty($p['zarinpal_sandbox']),
                'card_enabled' => !empty($p['card_enabled']), 'call_enabled' => !empty($p['call_enabled']),
            ]);
        }
        if (isset($in['shipping'])) {
            $sh = $in['shipping'];
            $methods = [];
            foreach ((array) ($sh['methods'] ?? []) as $m) {
                $id = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($m['id'] ?? ''))) ?: 'm' . count($methods);
                $methods[] = [
                    'id' => $id, 'name' => trim((string) ($m['name'] ?? $id)), 'eta' => trim((string) ($m['eta'] ?? '')), 'note' => trim((string) ($m['note'] ?? '')),
                    'active' => !empty($m['active']), 'cod' => !empty($m['cod']), 'max_kg' => max(0, to_int($m['max_kg'] ?? 0)),
                    'base' => array_map(fn($v) => max(0, to_int($v)), array_pad(array_slice((array) ($m['base'] ?? []), 0, 3), 3, 0)),
                    'per_kg' => array_map(fn($v) => max(0, to_int($v)), array_pad(array_slice((array) ($m['per_kg'] ?? []), 0, 3), 3, 0)),
                ];
            }
            $zones = [];
            foreach (PROVINCES as $pr) $zones[$pr] = min(3, max(1, (int) ($sh['zones'][$pr] ?? 3)));
            save_setting('shipping', ['free_over' => max(0, to_int($sh['free_over'] ?? 0)), 'zones' => $zones, 'methods' => $methods]);
        }
        json_out(['ok' => true]);

    case 'password':
        if (!password_verify((string) ($in['current'] ?? ''), admin_hash())) json_error('رمز فعلی درست نیست.', 422);
        if (mb_strlen((string) ($in['new'] ?? '')) < 8) json_error('رمز جدید حداقل ۸ کاراکتر باشد.', 422);
        save_setting('admin', ['hash' => password_hash((string) $in['new'], PASSWORD_DEFAULT)]);
        json_out(['ok' => true]);
}

json_error('یافت نشد.', 404);
