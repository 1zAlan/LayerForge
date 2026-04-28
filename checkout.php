<?php
session_start();

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: webshop.php');
    exit;
}

// Calculate totals
$cart  = $_SESSION['cart'];
$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['qty'];
}

$errors = [];
$old    = [];

// --- Form submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Sanitize inputs
    $fields = ['name','email','phone','address','city','zip','note'];
    foreach ($fields as $f) {
        $old[$f] = isset($_POST[$f]) ? trim($_POST[$f]) : '';
    }

    // Validate
    if (mb_strlen($old['name']) < 3) {
        $errors['name'] = 'A név legalább 3 karakter legyen.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Érvényes e-mail cím szükséges.';
    }
    if (!preg_match('/^[0-9\+\-\s]{6,20}$/', $old['phone'])) {
        $errors['phone'] = 'Érvényes telefonszámot adj meg.';
    }
    if (mb_strlen($old['address']) < 5) {
        $errors['address'] = 'Kérlek add meg a pontos utcát, házszámot.';
    }
    if (mb_strlen($old['city']) < 2) {
        $errors['city'] = 'Add meg a várost.';
    }
    if (!preg_match('/^\d{4}$/', $old['zip'])) {
        $errors['zip'] = 'Az irányítószám 4 jegyű szám legyen.';
    }

    if (empty($errors)) {
        // Store order in session for confirmation page
        $_SESSION['order'] = [
            'customer' => $old,
            'cart'     => $cart,
            'total'    => $total,
            'date'     => date('Y-m-d H:i:s'),
        ];

        // Clear cart
        $_SESSION['cart'] = [];

        // Send emails & redirect
        header('Location: order_process.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Megrendelés befejezése | LayerForge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Mono:ital,wght@0,400;0,700;1,400&family=Syne:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #080810; color: #e0e0f0; font-family: 'Syne', sans-serif; }

        .checkout-wrap {
            max-width: 960px;
            margin: 0 auto;
            padding: 6rem 1.5rem 4rem;
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2.5rem;
            align-items: start;
        }
        @media (max-width: 720px) {
            .checkout-wrap { grid-template-columns: 1fr; padding-top: 5rem; }
        }

        .checkout-form-col h1 {
            font-size: clamp(1.6rem, 3vw, 2.2rem);
            margin-bottom: .4rem;
        }
        .checkout-form-col .sub {
            font-family: 'Space Mono', monospace;
            font-size: .78rem;
            color: #888;
            margin-bottom: 2rem;
        }

        .form-group { margin-bottom: 1.25rem; }
        .form-group label {
            display: block;
            font-family: 'Space Mono', monospace;
            font-size: .72rem;
            color: #888;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: .4rem;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            background: #0e0e1a;
            border: 1.5px solid #2a2a3a;
            border-radius: 10px;
            padding: .75rem 1rem;
            color: #e0e0f0;
            font-family: 'Syne', sans-serif;
            font-size: .95rem;
            outline: none;
            transition: border-color .2s;
            box-sizing: border-box;
        }
        .form-group input:focus,
        .form-group textarea:focus { border-color: #a259ff; }
        .form-group.error input,
        .form-group.error textarea { border-color: #ff5555; }
        .form-error {
            font-family: 'Space Mono', monospace;
            font-size: .72rem;
            color: #ff5555;
            margin-top: .35rem;
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        @media (max-width: 480px) { .form-row { grid-template-columns: 1fr; } }

        .submit-btn {
            width: 100%;
            background: #a259ff;
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 1rem;
            font-family: 'Syne', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: .5rem;
            transition: background .2s, transform .15s;
        }
        .submit-btn:hover { background: #8b3fff; transform: translateY(-1px); }

        /* Order summary */
        .order-summary {
            background: #0e0e1a;
            border: 1px solid #2a2a3a;
            border-radius: 16px;
            padding: 1.5rem;
            position: sticky;
            top: 2rem;
        }
        .order-summary h2 {
            font-size: 1.1rem;
            margin-bottom: 1.2rem;
            padding-bottom: .75rem;
            border-bottom: 1px solid #2a2a3a;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: .6rem 0;
            border-bottom: 1px solid #1a1a2a;
            font-size: .88rem;
        }
        .summary-item-name { color: #ccc; flex: 1; }
        .summary-item-qty { font-family: 'Space Mono', monospace; color: #666; font-size: .8rem; }
        .summary-item-price { font-family: 'Space Mono', monospace; color: #a259ff; white-space: nowrap; }
        .summary-total {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
            padding-top: .75rem;
            border-top: 2px solid #a259ff33;
        }
        .summary-total-label { font-family: 'Space Mono', monospace; font-size: .8rem; color: #888; }
        .summary-total-val { font-size: 1.3rem; font-weight: 700; color: #a259ff; }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            font-family: 'Space Mono', monospace;
            font-size: .78rem;
            color: #666;
            text-decoration: none;
            margin-bottom: 1.5rem;
            transition: color .2s;
        }
        .back-link:hover { color: #a259ff; }
    </style>
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="webshop.php">Layer<br>Forge</a>
    </div>
</header>

<div class="checkout-wrap">
    <div class="checkout-form-col">
        <a href="webshop.php" class="back-link">← Vissza a webshopba</a>
        <h1>Szállítási adatok</h1>
        <p class="sub">Töltsd ki az adataidat a megrendelés elküldéséhez.</p>

        <?php if (!empty($errors)): ?>
            <div style="background:#1a0a0a;border:1px solid #ff5555;border-radius:10px;padding:1rem;margin-bottom:1.5rem;font-family:'Space Mono',monospace;font-size:.8rem;color:#ff9999;">
                Kérlek javítsd a kijelölt mezőket, majd próbáld újra.
            </div>
        <?php endif; ?>

        <form method="POST" action="checkout.php" novalidate>
            <div class="form-group <?= isset($errors['name']) ? 'error' : '' ?>">
                <label for="name">Teljes név *</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($old['name'] ?? '') ?>" placeholder="Kovács János" autocomplete="name">
                <?php if (isset($errors['name'])): ?><div class="form-error"><?= htmlspecialchars($errors['name']) ?></div><?php endif; ?>
            </div>

            <div class="form-row">
                <div class="form-group <?= isset($errors['email']) ? 'error' : '' ?>">
                    <label for="email">E-mail cím *</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" placeholder="kovacs@example.hu" autocomplete="email">
                    <?php if (isset($errors['email'])): ?><div class="form-error"><?= htmlspecialchars($errors['email']) ?></div><?php endif; ?>
                </div>
                <div class="form-group <?= isset($errors['phone']) ? 'error' : '' ?>">
                    <label for="phone">Telefonszám *</label>
                    <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($old['phone'] ?? '') ?>" placeholder="+36 30 123 4567" autocomplete="tel">
                    <?php if (isset($errors['phone'])): ?><div class="form-error"><?= htmlspecialchars($errors['phone']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group <?= isset($errors['zip']) ? 'error' : '' ?>">
                    <label for="zip">Irányítószám *</label>
                    <input type="text" id="zip" name="zip" value="<?= htmlspecialchars($old['zip'] ?? '') ?>" placeholder="1234" maxlength="4" autocomplete="postal-code">
                    <?php if (isset($errors['zip'])): ?><div class="form-error"><?= htmlspecialchars($errors['zip']) ?></div><?php endif; ?>
                </div>
                <div class="form-group <?= isset($errors['city']) ? 'error' : '' ?>">
                    <label for="city">Város *</label>
                    <input type="text" id="city" name="city" value="<?= htmlspecialchars($old['city'] ?? '') ?>" placeholder="Budapest" autocomplete="address-level2">
                    <?php if (isset($errors['city'])): ?><div class="form-error"><?= htmlspecialchars($errors['city']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="form-group <?= isset($errors['address']) ? 'error' : '' ?>">
                <label for="address">Utca, házszám *</label>
                <input type="text" id="address" name="address" value="<?= htmlspecialchars($old['address'] ?? '') ?>" placeholder="Fő utca 12. / 3." autocomplete="street-address">
                <?php if (isset($errors['address'])): ?><div class="form-error"><?= htmlspecialchars($errors['address']) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="note">Megjegyzés (opcionális)</label>
                <textarea id="note" name="note" rows="3" placeholder="Pl. szín, méret, egyedi kérések..."><?= htmlspecialchars($old['note'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="submit-btn">Megrendelés elküldése →</button>
        </form>
    </div>

    <!-- ORDER SUMMARY -->
    <div>
        <div class="order-summary">
            <h2>📦 Rendelés összegzése</h2>
            <?php foreach ($cart as $id => $item): ?>
            <div class="summary-item">
                <div>
                    <div class="summary-item-name"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="summary-item-qty"><?= (int)$item['qty'] ?> db × <?= number_format($item['price'], 0, ',', ' ') ?> Ft</div>
                </div>
                <div class="summary-item-price"><?= number_format($item['price'] * $item['qty'], 0, ',', ' ') ?> Ft</div>
            </div>
            <?php endforeach; ?>
            <div class="summary-total">
                <span class="summary-total-label">Összesen:</span>
                <span class="summary-total-val"><?= number_format($total, 0, ',', ' ') ?> Ft</span>
            </div>
            <p style="font-family:'Space Mono',monospace;font-size:.7rem;color:#555;margin-top:1rem;line-height:1.5;">
                * Az ár az alapárat tartalmazza. Egyedi opciókért (szín, felirat) felvesszük veled a kapcsolatot.
            </p>
        </div>
    </div>
</div>

<script src="index.js"></script>
</body>
</html>
