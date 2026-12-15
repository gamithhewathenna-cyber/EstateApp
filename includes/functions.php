<?php
function money($amount) {
    return 'Rs. ' . number_format((float)$amount, 2);
}

function moneyShort($amount) {
    if ($amount >= 1000000) return 'Rs. ' . number_format($amount/1000000, 1) . 'M';
    if ($amount >= 1000)    return 'Rs. ' . number_format($amount/1000, 1) . 'K';
    return 'Rs. ' . number_format($amount, 0);
}

function kg($amount) {
    return number_format((float)$amount, 1) . ' kg';
}

function fmtDate($date) {
    return date('d M Y', strtotime($date));
}

function today() {
    return date('Y-m-d');
}

function currentMonth() {
    return date('Y-m');
}

function currentYear() {
    return date('Y');
}

function sanitize($val) {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function redirect($url) {
    header('Location: ' . BASE_URL . $url);
    exit;
}

function flash($key, $msg = null) {
    if ($msg === null) {
        $val = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $val;
    }
    $_SESSION['flash'][$key] = $msg;
}

function pill($text, $type = 'default') {
    $classes = [
        'active'   => 'pill-green',
        'inactive' => 'pill-gray',
        'admin'    => 'pill-blue',
        'supervisor' => 'pill-teal',
        'default'  => 'pill-gray',
    ];
    $cls = $classes[$type] ?? 'pill-gray';
    return '<span class="pill ' . $cls . '">' . sanitize($text) . '</span>';
}

function initials($name) {
    $parts = explode(' ', trim($name));
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) $ini .= strtoupper($p[0]);
    return $ini;
}

function daysUntil($date) {
    $diff = (strtotime($date) - strtotime(today())) / 86400;
    return (int)round($diff);
}

// ── Factory revenue (Good Leaf / Normal Leaf) ────────────────
// Single source of truth for "how much is a factory delivery worth", used
// by Factory Management, the Dashboard and Reports so they never disagree.

// True once install/migration_factory_leaf_grades.sql has been run. Until
// then every caller falls back to the original single-price formula.
function factoryLeafGradesReady() {
    static $ready = null;
    if ($ready === null) {
        try {
            DB::fetchOne("SELECT good_leaf_weight FROM factory_deliveries LIMIT 1", []);
            DB::fetchOne("SELECT good_leaf_price_per_kg FROM factory_prices LIMIT 1", []);
            $ready = true;
        } catch (Exception $e) {
            $ready = false;
        }
    }
    return $ready;
}

// SQL expression for one delivery's revenue. $fd / $fp are the aliases of
// factory_deliveries / factory_prices in the calling query. Unsplit
// deliveries (good_leaf_weight NULL) and months without a good-leaf price
// both reduce to factory_weight * price_per_kg.
function factoryRevenueSql($fd = 'fd', $fp = 'fp') {
    if (!factoryLeafGradesReady()) return "($fd.factory_weight * $fp.price_per_kg)";
    return "(($fd.factory_weight - COALESCE($fd.good_leaf_weight,0)) * $fp.price_per_kg"
         . " + COALESCE($fd.good_leaf_weight,0) * COALESCE($fp.good_leaf_price_per_kg, $fp.price_per_kg))";
}

// PHP twin of factoryRevenueSql() that also returns the breakdown for
// display. Returns null when there's no confirmed weight or no price yet.
function factoryDeliveryRevenue($weight, $goodWeight, $normalPrice, $goodPrice) {
    if ($weight === null || $weight === '' || $normalPrice === null || $normalPrice === '') return null;
    $weight      = (float)$weight;
    $goodKg      = ($goodWeight === null || $goodWeight === '') ? 0.0 : (float)$goodWeight;
    $normalKg    = $weight - $goodKg;
    $normalPrice = (float)$normalPrice;
    $goodPriceEff = ($goodPrice === null || $goodPrice === '') ? $normalPrice : (float)$goodPrice;
    $goodValue   = $goodKg * $goodPriceEff;
    $normalValue = $normalKg * $normalPrice;
    return [
        'split'        => $goodWeight !== null && $goodWeight !== '',
        'good_kg'      => $goodKg,
        'normal_kg'    => $normalKg,
        'good_price'   => $goodPriceEff,
        'normal_price' => $normalPrice,
        'good_value'   => $goodValue,
        'normal_value' => $normalValue,
        'total'        => $goodValue + $normalValue,
    ];
}
