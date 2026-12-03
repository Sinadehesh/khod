<?php
declare(strict_types=1);

const ICONS = [
    'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    'cart' => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 7H6"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'car' => '<path d="M3 17v-4l2.2-5.2A2 2 0 0 1 7 6.5h10a2 2 0 0 1 1.8 1.3L21 13v4h-2M5 17H3M9 17h6"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M4 12.5h16"/>',
    'truck' => '<path d="M2 6h12v10H2zM14 9h4.5l3.5 3.5V16h-8"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
    'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
    'phone' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2"/>',
    'check' => '<path d="m5 12 5 5 9-10"/>',
    'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'minus' => '<path d="M5 12h14"/>',
    'back' => '<path d="m15 6-6 6 6 6"/>',
    'home' => '<path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/>',
    'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'support' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
    'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
    'bell' => '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 21a2 2 0 0 0 4 0"/>',
    'tag' => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
    'box' => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
    'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
    'sliders' => '<path d="M4 6h9M17 6h3M4 12h3M11 12h9M4 18h11M19 18h1"/><circle cx="15" cy="6" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="18" r="2"/>',
    'pin' => '<path d="M12 21s7-6 7-12a7 7 0 0 0-14 0c0 6 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'insta' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8"/>',
    'telegram' => '<path d="M21 4 3 11l6 2.2L11 20l3.2-4.2L19 19z"/><path d="m9 13.2 7.5-5.7"/>',
    'chat' => '<path d="M4 20l1.4-4.2A8 8 0 1 1 8.6 19z"/><path d="M9 10h6M9 13.5h4"/>',
    'store' => '<path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18"/><path d="M9 20v-6h6v6"/>',
    'logout' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4M6 12h10"/>',
    'arrow' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
];

function icon(string $name, string $cls = ''): string
{
    return '<svg class="ic ' . $cls . '" aria-hidden="true"><use href="#i-' . $name . '"/></svg>';
}

function icon_sprite(): string
{
    $out = '';
    foreach (ICONS as $n => $p) $out .= '<symbol id="i-' . $n . '" viewBox="0 0 24 24">' . $p . '</symbol>';
    return $out;
}

/** Illustrations used when a product has no photo, and on category tiles. */
function art_sprite(): string
{
    return <<<SVG
<linearGradient id="g-metal" x1="0" x2="1"><stop offset="0" stop-color="#7b8496"/><stop offset=".45" stop-color="#e9edf3"/><stop offset="1" stop-color="#6b7486"/></linearGradient>
<linearGradient id="g-fire" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffb01f"/><stop offset="1" stop-color="#ff4d1f"/></linearGradient>
<linearGradient id="g-volt" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7aa2ff"/><stop offset="1" stop-color="#3a5cff"/></linearGradient>
<radialGradient id="g-disc" cx=".5" cy=".5" r=".5"><stop offset=".55" stop-color="#d9dee7"/><stop offset=".8" stop-color="#9ba5b5"/><stop offset="1" stop-color="#6b7486"/></radialGradient>
<symbol id="a-plug" viewBox="0 0 200 200"><g transform="rotate(38 100 100)">
  <rect x="92" y="14" width="16" height="16" rx="4" fill="#8f99aa"/><rect x="96" y="28" width="8" height="10" fill="#5b6476"/>
  <path d="M84 38h32l-4 54H88z" fill="#f8fafc" stroke="#cdd5e1" stroke-width="2"/>
  <path d="M87 50h26M87.6 60h24.8M88.2 70h23.6M88.8 80h22.4" stroke="#d8dfea" stroke-width="3"/>
  <path d="M78 92h44v12l-5 6v8H83v-8l-5-6z" fill="url(#g-metal)"/>
  <rect x="87" y="118" width="26" height="36" rx="2" fill="url(#g-metal)"/>
  <path d="M87 123l26 4M87 130l26 4M87 137l26 4M87 144l26 4" stroke="#5b6476" stroke-width="2"/>
  <path d="M100 154v12h12" stroke="#475569" stroke-width="5" fill="none" stroke-linecap="round"/>
  <path class="spark" d="M108 172l7 9-6 1 8 11" stroke="url(#g-fire)" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
</g></symbol>
<symbol id="a-brake" viewBox="0 0 200 200">
  <circle cx="100" cy="104" r="74" fill="url(#g-disc)"/>
  <circle cx="100" cy="104" r="74" fill="none" stroke="#5f687a" stroke-width="2"/>
  <g fill="#6b7486">
    <circle cx="100" cy="46" r="4"/><circle cx="141" cy="63" r="4"/><circle cx="158" cy="104" r="4"/><circle cx="141" cy="145" r="4"/>
    <circle cx="100" cy="162" r="4"/><circle cx="59" cy="145" r="4"/><circle cx="42" cy="104" r="4"/><circle cx="59" cy="63" r="4"/>
  </g>
  <circle cx="100" cy="104" r="34" fill="#4b5465"/><circle cx="100" cy="104" r="12" fill="#2b3240"/>
  <g fill="#c3cad6"><circle cx="100" cy="84" r="4.5"/><circle cx="119" cy="98" r="4.5"/><circle cx="112" cy="120" r="4.5"/><circle cx="88" cy="120" r="4.5"/><circle cx="81" cy="98" r="4.5"/></g>
  <path d="M122 22c34 8 58 38 58 76l-26 4c0-26-16-48-40-56z" fill="url(#g-fire)"/>
  <path d="M128 36c22 8 38 30 40 56" stroke="#fff" stroke-opacity=".55" stroke-width="5" fill="none" stroke-linecap="round"/>
</symbol>
<symbol id="a-wire" viewBox="0 0 200 200">
  <path d="M30 150c30-90 70-40 90-80s30-40 50-30" stroke="#1f2937" stroke-width="10" fill="none" stroke-linecap="round"/>
  <path d="M30 165c40-70 80-20 105-60s25-35 45-25" stroke="url(#g-volt)" stroke-width="10" fill="none" stroke-linecap="round"/>
  <path d="M38 175c45-55 85-5 110-40" stroke="url(#g-fire)" stroke-width="10" fill="none" stroke-linecap="round"/>
  <rect x="160" y="28" width="22" height="34" rx="9" fill="#111827" transform="rotate(30 171 45)"/>
  <rect x="166" y="70" width="22" height="34" rx="9" fill="#3a5cff" transform="rotate(30 177 87)"/>
  <rect x="16" y="140" width="22" height="34" rx="9" fill="#ff5b1f" transform="rotate(-20 27 157)"/>
</symbol>
<symbol id="a-filter" viewBox="0 0 200 200">
  <ellipse cx="100" cy="160" rx="52" ry="14" fill="#0b1220" opacity=".12"/>
  <path d="M50 58v90c0 9 22 16 50 16s50-7 50-16V58z" fill="url(#g-volt)"/>
  <path d="M60 64v86M72 66v92M84 67v94M96 68v95M108 68v95M120 67v94M132 66v92M142 64v86" stroke="#fff" stroke-opacity=".18" stroke-width="3"/>
  <ellipse cx="100" cy="58" rx="50" ry="16" fill="#e7ecf5"/><ellipse cx="100" cy="58" rx="22" ry="7" fill="#9aa5b8"/>
  <path d="M50 120c20 8 80 8 100 0" stroke="url(#g-fire)" stroke-width="10"/>
</symbol>
<symbol id="a-part" viewBox="0 0 200 200">
  <path d="M100 30l12 2 4 16 14 6 14-8 9 8-8 14 6 14 16 4 2 12-2 12-16 4-6 14 8 14-9 9-14-8-14 6-4 16-12 2-12-2-4-16-14-6-14 8-9-9 8-14-6-14-16-4-2-12 2-12 16-4 6-14-8-14 9-8 14 8 14-6 4-16z" fill="url(#g-metal)"/>
  <circle cx="100" cy="100" r="26" fill="url(#g-fire)"/>
</symbol>
SVG;
}

function art(string $icon, string $cls = 'art'): string
{
    $id = in_array($icon, ['plug', 'brake', 'wire', 'filter'], true) ? $icon : 'part';
    return '<svg class="' . $cls . '" viewBox="0 0 200 200" aria-hidden="true"><use href="#a-' . $id . '"/></svg>';
}

function logo_mark(int $size = 36): string
{
    return '<svg class="mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 40 40" aria-hidden="true">'
        . '<rect width="40" height="40" rx="11" fill="url(#g-fire)"/>'
        . '<circle cx="20" cy="20" r="11.5" fill="none" stroke="#fff" stroke-width="2.6" stroke-dasharray="54 18" stroke-linecap="round" transform="rotate(-50 20 20)"/>'
        . '<path d="M21.6 11.2 15 21.6h4.7l-1.4 7.2 6.8-10.4h-4.8z" fill="#fff"/></svg>';
}

function product_image(array $p, string $cls = 'pimg', bool $lazy = true): string
{
    $img = $p['images'][0] ?? null;
    if ($img) {
        return '<img class="' . $cls . '" src="' . e($img) . '" alt="' . e($p['name']) . '"' . ($lazy ? ' loading="lazy" decoding="async"' : '') . ' width="400" height="400">';
    }
    return art($p['cat_icon'] ?? 'part', $cls . ' art');
}

function price_block(array $p): string
{
    $unit = unit_price($p);
    if ($unit <= 0) return '<div class="price ask">استعلام قیمت</div>';
    $html = '<div class="price">';
    $was = (int) $p['old_price'];
    if (is_wholesale() && (int) $p['wholesale_price'] > 0) $was = (int) $p['price'];
    if ($was > $unit) $html .= '<s>' . money($was, false) . '</s>';
    return $html . '<b>' . money($unit, false) . '</b><small>تومان</small></div>';
}

function product_card(array $p, ?array $car = null): string
{
    $url = e(product_url($p));
    $in = (int) $p['stock'] > 0 && unit_price($p) > 0;
    $off = (int) $p['old_price'] > (int) $p['price'] && (int) $p['price'] > 0
        ? (int) round(100 - $p['price'] * 100 / $p['old_price']) : 0;
    $badges = '';
    if ($off > 0) $badges .= '<span class="badge hot">' . fa($off) . '٪ تخفیف</span>';
    if ((int) $p['stock'] <= 0) $badges .= '<span class="badge mute">ناموجود</span>';
    elseif ((int) $p['stock'] <= 5) $badges .= '<span class="badge warn">فقط ' . fa($p['stock']) . ' عدد</span>';

    $fit = '';
    if ($car && isset($p['fits'])) {
        if ((int) $p['fits']) $fit = '<span class="fit ok">' . icon('check') . 'مناسب ' . e($car['model']) . '</span>';
        elseif ((int) ($p['fit_count'] ?? 0) > 0) $fit = '<span class="fit no">برای ' . e($car['model']) . ' نیست</span>';
    }

    $btn = $in
        ? '<button class="add" type="button" data-add="' . (int) $p['id'] . '" aria-label="افزودن ' . e($p['name']) . ' به سبد">' . icon('plus') . '<span>افزودن</span></button>'
        : '<a class="add ghost" href="' . $url . '#notify" aria-label="خبرم کن">' . icon('bell') . '</a>';

    return '<article class="pc' . ($in ? '' : ' out') . '">'
        . '<a class="pc-img" href="' . $url . '" tabindex="-1" aria-hidden="true">' . product_image($p) . '<span class="badges">' . $badges . '</span></a>'
        . '<div class="pc-body">'
        . '<div class="pc-meta"><span class="brand">' . e($p['brand']) . '</span><span class="sku" dir="ltr">' . e($p['sku']) . '</span></div>'
        . '<h3><a href="' . $url . '">' . e($p['name']) . '</a></h3>' . $fit
        . '<div class="pc-foot">' . price_block($p) . $btn . '</div>'
        . '</div></article>';
}

function pager(int $page, int $pages, array $query): string
{
    if ($pages <= 1) return '';
    $out = '<nav class="pager" aria-label="صفحه‌ها">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 9 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 1) {
            if ($i === 3 || $i === $pages - 2) $out .= '<span>…</span>';
            continue;
        }
        $q = http_build_query(['page' => $i > 1 ? $i : null] + $query);
        $out .= $i === $page ? '<b aria-current="page">' . fa($i) . '</b>' : '<a href="?' . e($q) . '">' . fa($i) . '</a>';
    }
    return $out . '</nav>';
}

/** Vehicle finder: one grouped native select (fast on phones) plus optional part type. Works without JavaScript. */
function carpick(?array $car, bool $withCat = true, string $cls = ''): string
{
    $groups = [];
    foreach (vehicles_all() as $v) $groups[$v['maker']][] = $v;
    $sel = '<option value="">مدل خودرو را انتخاب کنید…</option>';
    foreach ($groups as $maker => $list) {
        $sel .= '<optgroup label="' . e($maker) . '">';
        foreach ($list as $v) {
            $sel .= '<option value="' . (int) $v['id'] . '"' . ($car && (int) $car['id'] === (int) $v['id'] ? ' selected' : '') . '>'
                . e(vehicle_label($v)) . '</option>';
        }
        $sel .= '</optgroup>';
    }
    $uid = 'cp' . bin2hex(random_bytes(3));
    $html = '<form class="carpick ' . e($cls) . '" action="/shop" method="get">'
        . '<label class="fld" for="' . $uid . 'a"><span>خودرو</span><select id="' . $uid . 'a" name="car" required>' . $sel . '</select></label>';
    if ($withCat) {
        $html .= '<label class="fld" for="' . $uid . 'b"><span>قطعه</span><select id="' . $uid . 'b" name="cat"><option value="">همه قطعات</option>';
        foreach (categories() as $c) $html .= '<option value="' . e($c['slug']) . '">' . e($c['name']) . '</option>';
        $html .= '</select></label>';
    }
    return $html . '<button class="btn fire" type="submit">' . icon('search') . 'نمایش قطعات سازگار</button></form>';
}
