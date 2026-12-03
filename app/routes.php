<?php
declare(strict_types=1);
/** @var string $path @var string $method */

function set_car_cookie(int $id): void
{
    setcookie('kn_car', $id ? (string) $id : '', [
        'expires' => $id ? time() + 31536000 : time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'secure' => is_https(),
    ]);
    $_COOKIE['kn_car'] = $id ? (string) $id : '';
}

function listing(?array $cat): never
{
    // ?car=ID picks a vehicle (remembered in a cookie); ?car=0 forgets it.
    if (isset($_GET['car'])) {
        $id = (int) $_GET['car'];
        set_car_cookie($id && array_filter(vehicles_all(), fn($v) => (int) $v['id'] === $id) ? $id : 0);
        $params = $_GET;
        unset($params['car']);
        if (!$id) unset($params['all']);
        $target = !empty($params['cat']) && !$cat ? '/c/' . rawurlencode((string) $params['cat']) : parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        unset($params['cat']);
        redirect($target . ($params ? '?' . http_build_query($params) : ''));
    }
    if (!$cat && !empty($_GET['cat']) && ($c = category_by_slug((string) $_GET['cat']))) {
        $params = $_GET;
        unset($params['cat']);
        redirect('/c/' . rawurlencode($c['slug']) . ($params ? '?' . http_build_query($params) : ''), 301);
    }

    $car = current_car();
    $q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 80));
    $sort = in_array($_GET['sort'] ?? '', ['cheap', 'exp', 'new'], true) ? $_GET['sort'] : '';
    $instock = !empty($_GET['instock']);
    $selBrands = array_values(array_filter((array) ($_GET['brand'] ?? []), 'is_string'));
    $all = !empty($_GET['all']);
    $carFilter = $car && !$all;
    $page = max(1, (int) ($_GET['page'] ?? 1));

    $res = product_list([
        'cat' => $cat['slug'] ?? null, 'q' => $q, 'brand' => $selBrands, 'instock' => $instock, 'sort' => $sort,
        'car' => $carFilter ? (int) $car['id'] : null, 'fits' => $car ? (int) $car['id'] : 0,
    ], $page);
    if ($page > $res['pages']) $page = $res['pages'];

    $title = $cat ? $cat['name'] : ($q !== '' ? 'نتایج جستجو' : 'همه قطعات');
    if ($carFilter) $title .= ' ' . $car['model'];
    $query = ['q' => $q ?: null, 'brand' => $selBrands ?: null, 'instock' => $instock ? 1 : null, 'sort' => $sort ?: null, 'all' => $all ? 1 : null];
    $canonical = $cat ? '/c/' . $cat['slug'] : '/shop';

    page('listing', [
        'title' => $title, 'intro' => $cat['intro'] ?? '', 'res' => $res, 'page' => $page, 'query' => $query,
        'brands' => brands_in($cat['slug'] ?? null), 'selBrands' => $selBrands, 'car' => $car, 'carFilter' => (bool) $carFilter,
        'cat' => $cat, 'q' => $q, 'sort' => $sort, 'instock' => $instock, 'action' => $canonical,
    ], [
        'title' => $title . ($page > 1 ? ' - صفحه ' . fa($page) : ''),
        'description' => $cat ? $cat['intro'] : '',
        'canonical' => $canonical . ($page > 1 ? '?page=' . $page : ''),
        'noindex' => $q !== '' || $selBrands || $instock || $sort || $car,
    ]);
}

function static_page(string $key): never
{
    $s = site_info();
    $pages = [
        'about' => ['درباره ما', $s['legal_name'] . " (" . $s['name'] . ")\n\n" . $s['about'], false],
        'contact' => ['تماس با ما', 'برای استعلام قیمت، سفارش عمده یا مشاوره فنی پیش از خرید با ما در تماس باشید.', true],
        'terms' => ['قوانین و شرایط', $s['terms'] ?: "سفارش‌ها پس از تأیید پرداخت پردازش و ارسال می‌شوند.\n\nقیمت‌ها به تومان است و ممکن است بدون اطلاع قبلی تغییر کند؛ مبلغ نهایی همان مبلغی است که هنگام ثبت سفارش نمایش داده می‌شود.\n\nدر صورت مغایرت کالای ارسالی با مشخصات درج‌شده در سایت، پس از هماهنگی با پشتیبانی امکان مرجوع کردن کالا وجود دارد. کالا باید سالم، نصب‌نشده و در بسته‌بندی اصلی باشد.\n\nاطلاعات تماس و نشانی مشتریان فقط برای پردازش و ارسال سفارش استفاده می‌شود.", false],
    ];
    [$title, $body, $contact] = $pages[$key];
    page('page', ['title' => $title, 'body' => $body, 'contact' => $contact], ['title' => $title, 'canonical' => '/' . $key]);
}

// ---------- routes ----------

if ($path === '/' && $method === 'GET') {
    $car = current_car();
    $featured = product_list(['fits' => $car['id'] ?? 0, 'car' => null], 1, 8)['items'];
    usort($featured, fn($a, $b) => $b['featured'] <=> $a['featured']);
    page('home', [
        'cats' => categories(), 'featured' => $featured, 'car' => $car, 'brands' => brands_in(null),
        'productCount' => (int) val('SELECT COUNT(*) FROM products WHERE active = 1'),
    ], ['canonical' => '/', 'page' => 'home']);
}

if ($path === '/shop') listing(null);

if (preg_match('#^/c/([^/]+)$#', $path, $m)) {
    $cat = category_by_slug($m[1]);
    $cat ? listing($cat) : not_found();
}

if (preg_match('#^/p/([^/]+)$#', $path, $m)) {
    $p = product_by_slug($m[1]);
    if (!$p) not_found();
    $car = current_car();
    $related = product_list(['cat' => $p['cat_slug'], 'fits' => $car['id'] ?? 0, 'car' => $car['id'] ?? null], 1, 9)['items'];
    $related = array_slice(array_values(array_filter($related, fn($r) => (int) $r['id'] !== (int) $p['id'])), 0, 8);
    page('product', ['p' => $p, 'vehicles' => product_vehicles((int) $p['id']), 'car' => $car, 'related' => $related], [
        'title' => $p['name'] . ' ' . ($p['brand'] ? '(' . $p['brand'] . ')' : ''),
        'description' => mb_strimwidth($p['name'] . ' - کد فنی ' . $p['sku'] . '. ' . $p['description'], 0, 160, '…'),
        'canonical' => product_url($p), 'og_type' => 'product',
        'image' => $p['images'] ? (str_starts_with($p['images'][0], 'http') ? $p['images'][0] : base_url() . $p['images'][0]) : null,
    ]);
}

if ($path === '/cart') page('cart', [], ['title' => 'سبد خرید', 'noindex' => true]);

if ($path === '/checkout') {
    page('checkout', ['methods' => payment_methods(), 'customer' => current_customer()], ['title' => 'ارسال و پرداخت', 'noindex' => true]);
}

if (preg_match('#^/order/(KN\d+)$#', $path, $m)) {
    $o = row('SELECT * FROM orders WHERE code = ?', [$m[1]]);
    if (!$o || !hash_equals($o['token'], (string) ($_GET['t'] ?? ''))) not_found();
    $fresh = !empty($_SESSION['fresh_order']) && $_SESSION['fresh_order'] === $o['code'];
    unset($_SESSION['fresh_order']);
    $payError = $_SESSION['pay_error'] ?? null;
    unset($_SESSION['pay_error']);
    page('order', ['o' => $o, 'fresh' => $fresh, 'payError' => $payError], ['title' => 'سفارش ' . $o['code'], 'noindex' => true]);
}

if ($path === '/pay/start') {
    $o = row('SELECT * FROM orders WHERE code = ?', [(string) ($_GET['o'] ?? '')]);
    if (!$o || !hash_equals($o['token'], (string) ($_GET['t'] ?? ''))) not_found();
    if ($o['status'] !== 'pending_payment') redirect(order_url($o));
    try {
        redirect(payment_start($o));
    } catch (RuntimeException $e) {
        $_SESSION['pay_error'] = $e->getMessage();
        redirect(order_url($o));
    }
}

if ($path === '/pay/callback') {
    $o = row('SELECT * FROM orders WHERE code = ?', [(string) ($_GET['o'] ?? '')]);
    if (!$o || !hash_equals($o['token'], (string) ($_GET['t'] ?? ''))) not_found();
    if ($o['status'] === 'pending_payment') {
        $ref = payment_verify($o, (string) ($_GET['Authority'] ?? ''), (string) ($_GET['Status'] ?? ''));
        if ($ref !== null) {
            order_set_status((int) $o['id'], 'paid', ['payment_ref' => $ref]);
            $_SESSION['fresh_order'] = $o['code'];
        } else {
            $_SESSION['pay_error'] = 'پرداخت انجام نشد یا لغو شد. اگر مبلغی از حساب شما کسر شده، طی ۷۲ ساعت به حساب برمی‌گردد. می‌توانید دوباره پرداخت کنید.';
        }
    }
    redirect(order_url($o));
}

if ($path === '/track') {
    $error = null;
    if ($method === 'POST') {
        require_csrf();
        if (!rate_limit('track', 20, 600)) {
            $error = 'تعداد درخواست‌ها زیاد است. چند دقیقه بعد دوباره تلاش کنید.';
        } else {
            $o = row('SELECT * FROM orders WHERE code = ? AND phone = ?', [strtoupper(trim(en_digits((string) ($_POST['code'] ?? '')))), phone_norm($_POST['phone'] ?? '')]);
            if ($o) redirect(order_url($o));
            $error = 'سفارشی با این کد و شماره موبایل پیدا نشد.';
        }
    }
    page('track', ['error' => $error], ['title' => 'پیگیری سفارش', 'canonical' => '/track']);
}

if ($path === '/wholesale') {
    $errors = [];
    $old = [];
    $done = false;
    if ($method === 'POST') {
        require_csrf();
        $old = ['name' => trim((string) ($_POST['name'] ?? '')), 'shop' => trim((string) ($_POST['shop'] ?? '')),
                'city' => trim((string) ($_POST['city'] ?? '')), 'phone' => phone_norm($_POST['phone'] ?? '')];
        $pass = (string) ($_POST['password'] ?? '');
        if (mb_strlen($old['name']) < 3) $errors['name'] = 'نام را کامل بنویسید.';
        if (mb_strlen($old['shop']) < 2) $errors['shop'] = 'نام فروشگاه یا تعمیرگاه را بنویسید.';
        if (mb_strlen($old['city']) < 2) $errors['city'] = 'شهر را بنویسید.';
        if (!valid_mobile($old['phone'])) $errors['phone'] = 'شماره موبایل معتبر نیست.';
        elseif (val('SELECT 1 FROM customers WHERE phone = ?', [$old['phone']])) $errors['phone'] = 'با این شماره قبلاً درخواست ثبت شده است. وارد شوید.';
        if (mb_strlen($pass) < 6) $errors['password'] = 'رمز عبور حداقل ۶ کاراکتر باشد.';
        if (!$errors && !rate_limit('apply', 5, 3600)) $errors['_'] = 'تعداد درخواست‌ها زیاد است. بعداً تلاش کنید.';
        if (!$errors) {
            q('INSERT INTO customers (phone, name, shop, city, password_hash) VALUES (?,?,?,?,?)',
                [$old['phone'], $old['name'], $old['shop'], $old['city'], password_hash($pass, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['cid'] = (int) db()->lastInsertId();
            $done = true;
        }
    }
    page('wholesale', ['errors' => $errors, 'done' => $done, 'old' => $old], [
        'title' => 'خرید عمده و همکاری', 'canonical' => '/wholesale',
        'description' => 'خرید عمده قطعات یدکی خودرو برای تعمیرگاه‌ها و فروشگاه‌ها با قیمت همکار.',
    ]);
}

if ($path === '/login') {
    $error = null;
    if ($method === 'POST') {
        require_csrf();
        if (!rate_limit('login', 10, 900)) {
            $error = 'تلاش‌های ناموفق زیاد بود. ۱۵ دقیقه بعد دوباره امتحان کنید.';
        } else {
            $c = row('SELECT * FROM customers WHERE phone = ?', [phone_norm($_POST['phone'] ?? '')]);
            if ($c && password_verify((string) ($_POST['password'] ?? ''), $c['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['cid'] = (int) $c['id'];
                redirect('/account');
            }
            $error = 'شماره موبایل یا رمز عبور درست نیست.';
        }
    }
    page('login', ['error' => $error], ['title' => 'ورود همکاران', 'noindex' => true]);
}

if ($path === '/logout' && $method === 'POST') {
    require_csrf();
    unset($_SESSION['cid']);
    session_regenerate_id(true);
    redirect('/');
}

if ($path === '/account') {
    $c = current_customer();
    if (!$c) redirect('/login');
    $orders = rows('SELECT * FROM orders WHERE customer_id = ? OR phone = ? ORDER BY id DESC LIMIT 50', [$c['id'], $c['phone']]);
    page('account', ['c' => $c, 'orders' => $orders], ['title' => 'حساب من', 'noindex' => true]);
}

if (in_array($path, ['/about', '/contact', '/terms'], true)) static_page(substr($path, 1));

if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /cart\nDisallow: /checkout\nDisallow: /order/\nDisallow: /api/\nSitemap: " . base_url() . "/sitemap.xml\n";
    exit;
}

if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $b = base_url();
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (['/', '/shop', '/wholesale', '/about', '/contact'] as $u) echo '<url><loc>' . e($b . $u) . '</loc></url>';
    foreach (categories() as $c) echo '<url><loc>' . e($b . '/c/' . rawurlencode($c['slug'])) . '</loc></url>';
    foreach (rows('SELECT slug, updated_at FROM products WHERE active = 1') as $p) {
        echo '<url><loc>' . e($b . '/p/' . rawurlencode($p['slug'])) . '</loc><lastmod>' . date('Y-m-d', (int) $p['updated_at']) . '</lastmod></url>';
    }
    echo '</urlset>';
    exit;
}

not_found();
