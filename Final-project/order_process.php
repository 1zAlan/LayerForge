<?php
session_start();

// Guard: only reachable if we have a completed order in session
if (empty($_SESSION['order'])) {
    header('Location: webshop.php');
    exit;
}

$order    = $_SESSION['order'];
$customer = $order['customer'];
$cart     = $order['cart'];
$total    = $order['total'];
$date     = $order['date'];

// ============================================================
// CONFIG – change these before going live
// ============================================================
$admin_email   = 'tamastelekfalvi@gmail.com';   // your email
$admin_name    = 'LayerForge Admin';
$shop_name     = 'LayerForge';
$shop_email    = 'tamastelekfalvi@gmail.com'; // from address
// ============================================================

// --- Build item table text (for both emails) ---
function build_item_rows(array $cart): string {
    $rows = '';
    foreach ($cart as $item) {
        $subtotal = $item['price'] * $item['qty'];
        $rows .= sprintf(
            "  %-45s %3d db  %10s Ft\n",
            mb_substr($item['name'], 0, 45),
            $item['qty'],
            number_format($subtotal, 0, ',', ' ')
        );
    }
    return $rows;
}

$item_rows = build_item_rows($cart);

// --- EMAIL 1: Admin notification ---
$admin_subject = "[LayerForge] Új rendelés – {$customer['name']} – " . date('Y.m.d H:i', strtotime($date));

$admin_body = <<<BODY
╔══════════════════════════════════════════════════════╗
║          ÚJ RENDELÉS ÉRKEZETT – LayerForge           ║
╚══════════════════════════════════════════════════════╝

Rendelés időpontja: {$date}

──────────────────────────────────────────────────────
VÁSÁRLÓ ADATAI
──────────────────────────────────────────────────────
Név:          {$customer['name']}
E-mail:       {$customer['email']}
Telefon:      {$customer['phone']}
Irányítószám: {$customer['zip']}
Város:        {$customer['city']}
Cím:          {$customer['address']}
Megjegyzés:   {$customer['note']}

──────────────────────────────────────────────────────
RENDELT TERMÉKEK
──────────────────────────────────────────────────────
{$item_rows}
──────────────────────────────────────────────────────
FIZETENDŐ ÖSSZEG:    BODY;

$admin_body .= number_format($total, 0, ',', ' ') . " Ft\n";
$admin_body .= "──────────────────────────────────────────────────────\n\n";
$admin_body .= "Kérlek vedd fel a kapcsolatot a vásárlóval az egyeztetés érdekében.\n\n";
$admin_body .= "— LayerForge Rendeléskezelő Rendszer\n";

// --- EMAIL 2: Customer confirmation ---
$cust_subject = "Köszönjük a rendelést, {$customer['name']}! – LayerForge";

$cust_body = <<<BODY
Kedves {$customer['name']}!

Köszönjük, hogy a LayerForge-nál rendeltél!

Megkaptuk megrendelésedet, és hamarosan felvesszük veled a kapcsolatot
az egyeztetés és fizetés részleteivel kapcsolatban.

──────────────────────────────────────────────────────
RENDELÉS RÉSZLETEI
──────────────────────────────────────────────────────
Rendelés időpontja: {$date}

Szállítási cím:
  {$customer['name']}
  {$customer['zip']} {$customer['city']}
  {$customer['address']}

──────────────────────────────────────────────────────
RENDELT TERMÉKEK
──────────────────────────────────────────────────────
{$item_rows}
──────────────────────────────────────────────────────

BODY;

$cust_body .= "FIZETENDŐ ÖSSZEG: " . number_format($total, 0, ',', ' ') . " Ft\n";
$cust_body .= "──────────────────────────────────────────────────────\n\n";

if (!empty($customer['note'])) {
    $cust_body .= "Megjegyzésed: {$customer['note']}\n\n";
}

$cust_body .= <<<FOOTER
Ha bármilyen kérdésed van, írj nekünk:
E-mail: rendeles@layerforge.hu

A rendelés általában 3–5 munkanapon belül elkészül.

Üdvözlettel,
A LayerForge csapata
https://layerforge.xo.je
FOOTER;

// --- Send emails ---
$headers_base = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];

// Admin email
$admin_headers   = array_merge($headers_base, [
    "From: {$shop_name} <{$shop_email}>",
    "Reply-To: {$customer['name']} <{$customer['email']}>",
    "X-Mailer: LayerForge-PHP",
]);
$admin_sent = mail(
    $admin_email,
    '=?UTF-8?B?' . base64_encode($admin_subject) . '?=',
    $admin_body,
    implode("\r\n", $admin_headers)
);

// Customer email
$cust_headers = array_merge($headers_base, [
    "From: {$shop_name} <{$shop_email}>",
    "Reply-To: {$shop_name} <{$shop_email}>",
    "X-Mailer: LayerForge-PHP",
]);
$cust_sent = mail(
    $customer['email'],
    '=?UTF-8?B?' . base64_encode($cust_subject) . '?=',
    $cust_body,
    implode("\r\n", $cust_headers)
);

// Clear order from session after processing
unset($_SESSION['order']);

?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sikeres rendelés | LayerForge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Mono:ital,wght@0,400;0,700;1,400&family=Syne:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #080810; color: #e0e0f0; font-family: 'Syne', sans-serif; min-height: 100vh; display: flex; flex-direction: column; }

        .confirm-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6rem 1.5rem 4rem;
        }

        .confirm-card {
            background: #0e0e1a;
            border: 1px solid #2a2a3a;
            border-radius: 20px;
            padding: 3rem 2.5rem;
            max-width: 640px;
            width: 100%;
            text-align: center;
        }

        .confirm-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            display: block;
            animation: pop .5s cubic-bezier(.34,1.56,.64,1) both;
        }
        @keyframes pop {
            from { transform: scale(0); opacity: 0; }
            to   { transform: scale(1); opacity: 1; }
        }

        .confirm-card h1 {
            font-size: clamp(1.5rem, 3vw, 2rem);
            margin-bottom: .5rem;
            background: linear-gradient(135deg, #a259ff, #5eead4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .confirm-card .sub {
            font-family: 'Space Mono', monospace;
            font-size: .8rem;
            color: #777;
            margin-bottom: 2rem;
        }

        .confirm-total {
            background: #0a0a14;
            border: 2px solid #a259ff33;
            border-radius: 14px;
            padding: 1.25rem 2rem;
            margin: 1.5rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .confirm-total-label {
            font-family: 'Space Mono', monospace;
            font-size: .8rem;
            color: #888;
        }
        .confirm-total-val {
            font-size: 1.8rem;
            font-weight: 800;
            color: #a259ff;
        }

        .order-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.5rem 0;
            text-align: left;
        }
        .order-table th {
            font-family: 'Space Mono', monospace;
            font-size: .7rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: .05em;
            padding: .5rem .75rem;
            border-bottom: 1px solid #2a2a3a;
        }
        .order-table td {
            padding: .65rem .75rem;
            border-bottom: 1px solid #1a1a2a;
            font-size: .88rem;
            color: #ccc;
        }
        .order-table td.price {
            font-family: 'Space Mono', monospace;
            color: #a259ff;
            text-align: right;
            white-space: nowrap;
        }
        .order-table td.qty {
            color: #666;
            font-family: 'Space Mono', monospace;
            font-size: .8rem;
        }

        .info-note {
            background: #0a1a0a;
            border: 1px solid #22c55e33;
            border-radius: 10px;
            padding: .9rem 1.2rem;
            font-family: 'Space Mono', monospace;
            font-size: .75rem;
            color: #86efac;
            line-height: 1.6;
            text-align: left;
            margin-top: 1.5rem;
        }

        .back-shop {
            display: inline-block;
            margin-top: 2rem;
            background: #a259ff;
            color: #fff;
            border-radius: 10px;
            padding: .8rem 1.8rem;
            font-family: 'Syne', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            text-decoration: none;
            transition: background .2s;
        }
        .back-shop:hover { background: #8b3fff; }
    </style>
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="webshop.php">Layer<br>Forge</a>
    </div>
</header>

<div class="confirm-wrap">
    <div class="confirm-card">
        <span class="confirm-icon">✅</span>
        <h1>Rendelés sikeresen elküldve!</h1>
        <p class="sub">Köszönjük, <?= htmlspecialchars($customer['name']) ?>! Hamarosan felvesszük veled a kapcsolatot.</p>

        <div class="confirm-total">
            <span class="confirm-total-label">Fizetendő összeg:</span>
            <span class="confirm-total-val"><?= number_format($total, 0, ',', ' ') ?> Ft</span>
        </div>

        <table class="order-table">
            <thead>
                <tr>
                    <th>Termék</th>
                    <th class="qty">Db</th>
                    <th class="price">Összeg</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td class="qty"><?= (int)$item['qty'] ?></td>
                    <td class="price"><?= number_format($item['price'] * $item['qty'], 0, ',', ' ') ?> Ft</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="info-note">
            📧 Megerősítő e-mailt küldtünk: <strong><?= htmlspecialchars($customer['email']) ?></strong><br>
            📦 Szállítási cím: <?= htmlspecialchars($customer['zip'] . ' ' . $customer['city'] . ', ' . $customer['address']) ?><br>
            ⏱ Várható elkészülési idő: 3–5 munkanap
            <?php if (!$cust_sent || !$admin_sent): ?>
            <br><br>⚠️ Az e-mail küldés nem sikerült. Kérlek vedd fel velünk a kapcsolatot: rendeles@layerforge.hu
            <?php endif; ?>
        </div>

        <a href="webshop.php" class="back-shop">← Vissza a webshopba</a>
    </div>
</div>

<script src="index.js"></script>
</body>
</html>
