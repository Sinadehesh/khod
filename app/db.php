<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = (string) cfg('db_path');
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 5000;');
    migrate($pdo);
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s;
}

function rows(string $sql, array $p = []): array
{
    return q($sql, $p)->fetchAll();
}

function row(string $sql, array $p = []): ?array
{
    $r = q($sql, $p)->fetch();
    return $r ?: null;
}

function val(string $sql, array $p = [])
{
    $v = q($sql, $p)->fetchColumn();
    return $v === false ? null : $v;
}

function tx(callable $fn)
{
    $pdo = db();
    if ($pdo->inTransaction()) return $fn(); // nested call joins the outer transaction
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function migrate(PDO $pdo): void
{
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version >= 1) return;

    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT);
    CREATE TABLE IF NOT EXISTS hits (key TEXT, at INTEGER);
    CREATE INDEX IF NOT EXISTS hits_key ON hits(key, at);

    CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY,
        slug TEXT UNIQUE NOT NULL,
        name TEXT NOT NULL,
        icon TEXT NOT NULL DEFAULT 'part',
        intro TEXT NOT NULL DEFAULT '',
        sort INTEGER NOT NULL DEFAULT 0,
        active INTEGER NOT NULL DEFAULT 1
    );

    CREATE TABLE IF NOT EXISTS vehicles (
        id INTEGER PRIMARY KEY,
        maker TEXT NOT NULL,
        model TEXT NOT NULL,
        engine TEXT NOT NULL DEFAULT '',
        sort INTEGER NOT NULL DEFAULT 0,
        UNIQUE(maker, model, engine)
    );

    CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY,
        sku TEXT UNIQUE NOT NULL,
        sku_norm TEXT NOT NULL DEFAULT '',
        slug TEXT UNIQUE NOT NULL,
        name TEXT NOT NULL,
        category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
        brand TEXT NOT NULL DEFAULT '',
        origin TEXT NOT NULL DEFAULT '',
        price INTEGER NOT NULL DEFAULT 0,
        wholesale_price INTEGER NOT NULL DEFAULT 0,
        old_price INTEGER NOT NULL DEFAULT 0,
        stock INTEGER NOT NULL DEFAULT 0,
        weight INTEGER NOT NULL DEFAULT 0,
        images TEXT NOT NULL DEFAULT '[]',
        specs TEXT NOT NULL DEFAULT '[]',
        description TEXT NOT NULL DEFAULT '',
        active INTEGER NOT NULL DEFAULT 1,
        featured INTEGER NOT NULL DEFAULT 0,
        search TEXT NOT NULL DEFAULT '',
        created_at INTEGER NOT NULL DEFAULT (strftime('%s','now')),
        updated_at INTEGER NOT NULL DEFAULT (strftime('%s','now'))
    );
    CREATE INDEX IF NOT EXISTS products_cat ON products(category_id, active);
    CREATE INDEX IF NOT EXISTS products_skun ON products(sku_norm);

    CREATE TABLE IF NOT EXISTS product_vehicles (
        product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
        vehicle_id INTEGER NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
        PRIMARY KEY (product_id, vehicle_id)
    );
    CREATE INDEX IF NOT EXISTS pv_vehicle ON product_vehicles(vehicle_id);

    CREATE TABLE IF NOT EXISTS customers (
        id INTEGER PRIMARY KEY,
        phone TEXT UNIQUE NOT NULL,
        name TEXT NOT NULL DEFAULT '',
        shop TEXT NOT NULL DEFAULT '',
        city TEXT NOT NULL DEFAULT '',
        kind TEXT NOT NULL DEFAULT 'wholesale',
        status TEXT NOT NULL DEFAULT 'pending',
        password_hash TEXT NOT NULL DEFAULT '',
        note TEXT NOT NULL DEFAULT '',
        created_at INTEGER NOT NULL DEFAULT (strftime('%s','now'))
    );

    CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY,
        code TEXT UNIQUE,
        token TEXT NOT NULL,
        customer_id INTEGER REFERENCES customers(id) ON DELETE SET NULL,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        province TEXT NOT NULL,
        city TEXT NOT NULL,
        address TEXT NOT NULL,
        postal_code TEXT NOT NULL DEFAULT '',
        note TEXT NOT NULL DEFAULT '',
        items TEXT NOT NULL,
        subtotal INTEGER NOT NULL,
        shipping_method TEXT NOT NULL,
        shipping_cost INTEGER NOT NULL DEFAULT 0,
        total INTEGER NOT NULL,
        weight INTEGER NOT NULL DEFAULT 0,
        wholesale INTEGER NOT NULL DEFAULT 0,
        payment_method TEXT NOT NULL,
        payment_authority TEXT NOT NULL DEFAULT '',
        payment_ref TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL,
        stock_deducted INTEGER NOT NULL DEFAULT 0,
        tracking_code TEXT NOT NULL DEFAULT '',
        admin_note TEXT NOT NULL DEFAULT '',
        created_at INTEGER NOT NULL DEFAULT (strftime('%s','now')),
        updated_at INTEGER NOT NULL DEFAULT (strftime('%s','now'))
    );
    CREATE INDEX IF NOT EXISTS orders_status ON orders(status, created_at);
    CREATE INDEX IF NOT EXISTS orders_phone ON orders(phone);

    CREATE TABLE IF NOT EXISTS stock_alerts (
        id INTEGER PRIMARY KEY,
        product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
        phone TEXT NOT NULL,
        done INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT (strftime('%s','now')),
        UNIQUE(product_id, phone)
    );
    SQL);

    seed_base($pdo);
    $pdo->exec('PRAGMA user_version = 1');
    if (cfg('demo_data')) {
        require_once __DIR__ . '/seed.php';
        seed_demo();
    }
}

function seed_base(PDO $pdo): void
{
    $cats = [
        ['brake-pads', 'لنت ترمز', 'brake', 'لنت ترمز جلو و عقب برای خودروهای ایرانی و چینی؛ سرامیکی و نیمه‌فلزی، با تضمین اصالت.', 1],
        ['spark-plugs', 'شمع خودرو', 'plug', 'شمع موتور نیکل، پلاتینیوم و ایریدیوم از برندهای معتبر، مطابق کد فنی خودروی شما.', 2],
        ['spark-plug-wires', 'وایر شمع', 'wire', 'وایر شمع سیلیکونی با عایق مقاوم در برابر حرارت، برای جرقه‌ی پایدار و استارت مطمئن.', 3],
        ['filters', 'فیلتر', 'filter', 'فیلتر روغن، هوا، بنزین و کابین برای سرویس دوره‌ای خودرو.', 4],
    ];
    $st = $pdo->prepare('INSERT OR IGNORE INTO categories(slug, name, icon, intro, sort) VALUES (?,?,?,?,?)');
    foreach ($cats as $c) $st->execute($c);

    $vehicles = [
        'ایران‌خودرو' => [['پژو ۴۰۵', 'XU7'], ['پژو پارس', 'XU7'], ['پژو ۲۰۶', 'TU3'], ['پژو ۲۰۶', 'TU5'], ['پژو ۲۰۷', 'TU5'], ['سمند', 'XU7'], ['سمند', 'EF7'], ['دنا', 'EF7'], ['رانا', 'TU5'], ['تارا', 'TU5P']],
        'سایپا' => [['پراید', ''], ['تیبا', ''], ['ساینا', ''], ['کوییک', ''], ['شاهین', '']],
        'ام‌وی‌ام' => [['MVM X22', ''], ['MVM X33', ''], ['MVM 315', ''], ['MVM X55', '']],
        'چری' => [['تیگو ۵', ''], ['تیگو ۷', ''], ['تیگو ۸', ''], ['آریزو ۵', '']],
        'جک' => [['جک S5', ''], ['جک J4', ''], ['جک S3', '']],
        'لیفان' => [['لیفان X60', ''], ['لیفان ۶۲۰', '']],
        'برلیانس' => [['برلیانس H330', ''], ['برلیانس V5', '']],
    ];
    $st = $pdo->prepare('INSERT OR IGNORE INTO vehicles(maker, model, engine, sort) VALUES (?,?,?,?)');
    $i = 0;
    foreach ($vehicles as $maker => $models) {
        foreach ($models as [$model, $engine]) $st->execute([$maker, $model, $engine, ++$i]);
    }

    $set = $pdo->prepare('INSERT OR IGNORE INTO settings(key, value) VALUES (?, ?)');
    $set->execute(['shipping', json_encode(default_shipping(), JSON_UNESCAPED_UNICODE)]);
}
