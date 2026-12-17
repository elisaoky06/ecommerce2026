<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Inline SVG line icons (24x24, stroke = currentColor).
 *
 *   echo icon('cart');                 // UI icon
 *   echo icon('brake', 'icon-xl');     // category / part icon
 *
 * Icons inherit text colour, so CSS decides whether they are red, white or charcoal.
 */

declare(strict_types=1);

function icon(string $name, string $class = '', string $label = ''): string
{
    static $paths = null;
    $paths ??= icon_paths();
    $body = $paths[$name] ?? $paths['box'];
    $aria = $label !== '' ? 'role="img" aria-label="' . e($label) . '"' : 'aria-hidden="true"';
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" ' . $aria . '>' . $body . '</svg>';
}

/** Icon key for a category (uses categories.icon from the DB). */
function category_icon(?string $key): string
{
    return in_array($key, ['brake', 'suspension', 'engine', 'filter', 'oil', 'battery', 'light', 'tyre', 'cooling', 'interior'], true)
        ? $key : 'box';
}

/** Icon key for a service, chosen from its slug. */
function service_icon(string $slug): string
{
    $map = [
        'brake' => 'brake', 'suspension' => 'suspension', 'diagnostic' => 'engine', 'engine' => 'engine',
        'oil' => 'oil', 'tyre' => 'tyre', 'interior' => 'interior', 'ac-' => 'cooling', 'battery' => 'battery',
        'full' => 'wrench',
    ];
    foreach ($map as $needle => $iconName) {
        if (str_contains($slug, $needle)) {
            return $iconName;
        }
    }
    return 'wrench';
}

/**
 * Photo for a service card: the service's own uploaded image if set,
 * otherwise a matching workshop photo from images/photos.
 */
function service_photo(array $service): string
{
    if (!empty($service['image_path'])) {
        return url($service['image_path']);
    }
    $map = [
        'brake' => 'svc-brakes', 'suspension' => 'svc-suspension', 'diagnostic' => 'svc-diagnostics',
        'engine' => 'svc-diagnostics', 'oil' => 'svc-oil', 'tyre' => 'svc-tyres', 'interior' => 'svc-interior',
        'ac-' => 'svc-ac', 'battery' => 'svc-electrical', 'full' => 'svc-full',
    ];
    foreach ($map as $needle => $file) {
        if (str_contains((string) $service['slug'], $needle)) {
            return asset("images/photos/{$file}.jpg");
        }
    }
    return asset('images/photos/svc-full.jpg');
}

/**
 * Picture for a category tile on the homepage "Spare Parts" grid.
 * Isolated part shots (images/parts) where available, otherwise a product photo.
 */
function category_photo(string $slug): string
{
    $map = [
        'engine-parts'         => 'parts/engine-block.jpg',
        'brakes'               => 'products/tierod-1.jpg',
        'suspension-steering'  => 'products/shock-5.jpg',
        'filters'              => 'products/ofilter-6.jpg',
        'oils-fluids'          => 'photos/svc-oil.jpg',
        'batteries-electrical' => 'products/alt-3.jpg',
        'lighting'             => 'products/lamp-6.jpg',
        'tyres-wheels'         => 'photos/svc-tyres.jpg',
        'cooling-ac'           => 'products/ac-1.jpg',
        'body-interior'        => 'photos/svc-interior.jpg',
    ];
    return asset('images/' . ($map[$slug] ?? 'parts/crankshaft.jpg'));
}

/**
 * Image that rotates on the login/register pages. Save your own picture as
 * images/login-visual.png (or .webp/.jpg), ideally the part on a white
 * background; until then a stand-in part photo is used.
 */
function login_visual(): string
{
    foreach (['png', 'webp', 'jpg'] as $ext) {
        if (is_file(APP_ROOT . "/images/login-visual.{$ext}")) {
            return asset("images/login-visual.{$ext}");
        }
    }
    return asset('images/parts/engine.jpg');
}

/**
 * The AngelMotors mark: a pair of swept angel wings meeting in a point at the
 * bottom centre, each made of four feather bands with thin gaps between them.
 * Uses currentColor so it works on dark and light backgrounds.
 */
function brand_mark(string $class = 'brand__mark'): string
{
    return '<svg class="' . e($class) . '" viewBox="0 0 100 44" aria-hidden="true" focusable="false">' . brand_wings_inner('currentColor') . '</svg>';
}

/** Right wing drawn as four feather bands, mirrored for the left wing. */
function brand_wings_inner(string $fill): string
{
    // Each band: starts at the meeting point, top edge sweeps out to the tip,
    // bottom edge curves back in; the next band starts just below.
    $bands = [
        'M51 43 C52 24 66 9 99 4 C96 10 90 11 82 12 C66 14 56 24 53 38 Z',
        'M53.5 40 C56 26 68 15.5 93 13.2 C90 18 84 19.5 76 20.5 C65 22 58 30 55 39 Z',
        'M55.5 39.5 C59 30 68 22.5 86 21.8 C83 26 78 27 71 27.8 C64 28.8 59.5 33 57 38.5 Z',
        'M57.5 39 C61 34 68 29.5 78 29.2 C75 32.5 71 33.5 66 34 C62 34.5 60 36 58.5 38.5 Z',
    ];
    $right = '';
    foreach ($bands as $d) {
        $right .= '<path d="' . $d . '"/>';
    }
    return '<g fill="' . $fill . '">' . $right . '<g transform="translate(100 0) scale(-1 1)">' . $right . '</g></g>';
}

function icon_paths(): array
{
    return [
        // ---------------- UI ----------------
        'trash'    => '<path d="M4 7h16M9 7V4.5h6V7M6 7l1 13h10l1-13M10 11v5.5M14 11v5.5"/>',
        'lock'     => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
        'home'     => '<path d="M4 11l8-7 8 7"/><path d="M6 9.5V20h4.5v-6h3v6H18V9.5"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4.5 4.5"/>',
        'cart'     => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.5L21 8H6.2"/><circle cx="10" cy="20.5" r="1.2"/><circle cx="17" cy="20.5" r="1.2"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'phone'    => '<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'pin'      => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-left'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'check'    => '<path d="m5 12.5 4.5 4.5L19 7"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5-6"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'alert'    => '<path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/>',
        'star'     => '<path d="m12 3 2.7 5.6 6.1.8-4.5 4.2 1.1 6.1L12 16.8l-5.4 2.9 1.1-6.1-4.5-4.2 6.1-.8L12 3z"/>',
        'filter-lines' => '<path d="M4 6h16M7 12h10M10 18h4"/>',
        'logout'   => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
        'chart'    => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M7 15l3.5-4 3 2.5L17 9"/>',
        'trend-up' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'trend-down' => '<path d="M3 7l6 6 4-4 8 8"/><path d="M15 17h6v-6"/>',
        'dots'     => '<circle cx="12" cy="5" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="12" cy="19" r="1.2"/>',
        'chevron-left' => '<path d="M15 6l-6 6 6 6"/>',
        'chevron-right' => '<path d="M9 6l6 6-6 6"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'list'     => '<path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'car'      => '<path d="M5 17H3v-4.5L5 7h14l2 5.5V17h-2"/><path d="M3 12.5h18"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M9.5 17h5"/>',
        'box'      => '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9z"/><path d="m3 7.5 9 4.5 9-4.5M12 12v9"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
        'layers'   => '<path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 13 9 5 9-5"/>',
        'eye'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'truck'    => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'store'    => '<path d="M4 10v10h16V10M3 4h18l-1 6H4L3 4z"/><path d="M10 20v-5h4v5"/>',
        'whatsapp' => '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.7L4 20z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-2-2l.8-1-1-2L9 9.5z"/>',
        'facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v7h4v-7h3l1-4h-4V8z"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6"/>',
        'linkedin' => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10.5V17M8 7.2v.1M12 17v-6.5M12 13.5a2.5 2.5 0 0 1 5 0V17"/>',
        'tiktok'   => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.6 2.4 4.5 5 4.8"/>',

        // ---------------- Trust ("why choose us") ----------------
        'shield'   => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'tag'      => '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'bolt'     => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/>',
        'award'    => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14 7 22l5-3 5 3-1.5-8"/>',
        'card'     => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19M6 15h4"/>',
        'momo'     => '<rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18.5h3"/><path d="M9 11l1.5-3 1.5 3 1.5-3 1.5 3"/>',
        'refresh'  => '<path d="M4 12a8 8 0 0 1 14-5.3L20 9"/><path d="M20 4v5h-5"/><path d="M20 12a8 8 0 0 1-14 5.3L4 15"/><path d="M4 20v-5h5"/>',
        'wrench'   => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3.5 17.5l3 3 5.8-5.8a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5z"/>',

        // ---------------- Parts / categories ----------------
        'brake'      => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="3"/><circle cx="12" cy="6.5" r=".6"/><circle cx="17.5" cy="12" r=".6"/><circle cx="12" cy="17.5" r=".6"/><circle cx="6.5" cy="12" r=".6"/><path d="M15.5 2.8a10 10 0 0 1 5.7 5.7l-2.6 1a7.2 7.2 0 0 0-4.1-4.1l1-2.6z"/>',
        'suspension' => '<path d="M9 2.5h6M12 2.5V5"/><path d="M8 6.5l8 2-8 2 8 2-8 2 8 2"/><path d="M12 17v2.5M9 21.5h6"/>',
        'engine'     => '<path d="M4 10h2V8h3V6h6v2h2l2 2h2v6h-2l-2 2H9l-2-2H4v-6z"/><path d="M2 11.5v3M9 3.5h6M12 3.5V6"/>',
        'filter'     => '<path d="M6 3h12v2.5H6zM7 5.5h10V20a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V5.5z"/><path d="M10 9v8M12 9v8M14 9v8"/>',
        'oil'        => '<path d="M9 3h6v3l2 2v12a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V8l2-2V3z"/><path d="M7 12h10"/><path d="M12 14.5s-1.5 1.7-1.5 2.7a1.5 1.5 0 0 0 3 0c0-1-1.5-2.7-1.5-2.7z"/>',
        'battery'    => '<rect x="3" y="7" width="18" height="13" rx="1.5"/><path d="M6 7V5h3v2M15 7V5h3v2M6.5 13.5h3M15 12v3M13.5 13.5h3"/>',
        'light'      => '<path d="M14 5c4 0 7 3 7 7s-3 7-7 7h-2V5h2z"/><path d="M3 8h6M3 12h6M3 16h6"/>',
        'tyre'       => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.3"/><path d="M12 7v3.7M16.8 10.5l-3.5 1.1M15 16l-2.2-3M9 16l2.2-3M7.2 10.5l3.5 1.1"/>',
        'cooling'    => '<path d="M12 2v20M3.5 7l17 10M20.5 7l-17 10"/><path d="m9.5 3.5 2.5 2 2.5-2M9.5 20.5l2.5-2 2.5 2"/>',
        'interior'   => '<path d="M8 3h3.5a2 2 0 0 1 2 2v8H17a2 2 0 0 1 2 2v2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M9 17v4M16 17v4"/>',
    ];
}

/**
 * Font links for the logo. Blore is a paid font: if its web font is saved as
 * fonts/Blore.woff2 (or .woff) it is used for the tagline; otherwise
 * the free Gloock serif is used.
 */
function brand_font_tags(): string
{
    $html = '<link href="https://fonts.googleapis.com/css2?family=Michroma&family=Gloock&display=swap" rel="stylesheet">';
    foreach (['woff2', 'woff'] as $ext) {
        if (is_file(APP_ROOT . "/fonts/Blore.{$ext}")) {
            $html .= '<style>@font-face{font-family:"Blore";src:url("' . e(asset("fonts/Blore.{$ext}")) . '") format("' . $ext . '");font-display:swap;}</style>';
            break;
        }
    }
    return $html;
}

/** Browser-tab icon: the mark in white on charcoal. */
function favicon_svg(): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#1F2227"/>'
        . '<g transform="translate(3 19) scale(.58)">' . brand_wings_inner('#ffffff') . '</g></svg>';
}