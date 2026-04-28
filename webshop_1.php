<?php
session_start();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$products = [
    1  => ['name' => 'Mini figurák és társasjáték kiegészítők', 'category' => '🎮 Játékok & Figurák',     'price' => 2990,  'material' => 'PLA / Gyanta'],
    2  => ['name' => 'Modern dekor tárgyak és névtáblák',       'category' => '🏠 Lakásdekoráció',         'price' => 3490,  'material' => 'PLA'],
    3  => ['name' => 'Szervezők, tartók és kábelvezető elemek', 'category' => '🔧 Praktikus tárgyak',      'price' => 1990,  'material' => 'PETG / ABS'],
    4  => ['name' => 'Személyre szabható ajándéktárgyak',       'category' => '🎁 Egyedi ajándékok',       'price' => 4490,  'material' => 'PLA'],
    5  => ['name' => '3D puzzle és összeszereható modellek',     'category' => '🧩 Puzzle & Modellek',      'price' => 5990,  'material' => 'PLA'],
    6  => ['name' => 'Egyedi mintás TPU telefontok',             'category' => '📱 Telefontok',             'price' => 2490,  'material' => 'TPU'],
    7  => ['name' => 'Egyedi névvel ellátott kulcstartók',       'category' => '🔑 Kulcstartók',           'price' => 990,   'material' => 'PLA'],
    8  => ['name' => 'Modern geometrikus virágcserepek',         'category' => '🌿 Növénytartók',           'price' => 2190,  'material' => 'PETG'],
    9  => ['name' => 'Áttört mintás asztali lámpaernyők',       'category' => '💡 Lámpák & Ernyők',        'price' => 4990,  'material' => 'PLA'],
    10 => ['name' => 'Geometrikus és mandala fali díszek',       'category' => '🖼️ Fali dekor',            'price' => 3990,  'material' => 'PLA'],
    11 => ['name' => 'Moduláris asztali tolltartó és rendszerező','category' => '🖊️ Íróasztal-szervező',   'price' => 2790,  'material' => 'PETG'],
    12 => ['name' => 'Cosplay kellékek és jelmezdíszek',         'category' => '🎭 Cosplay & Jelmez',      'price' => 3990,  'material' => 'PLA / ABS'],
    13 => ['name' => 'Társasjáték-rendező betétek és tartók',    'category' => '🎲 Társasjáték-tároló',    'price' => 3490,  'material' => 'PLA / PETG'],
    14 => ['name' => 'Miniatűr épület- és városmodellek',        'category' => '🏛️ Épületmodellek',        'price' => 6990,  'material' => 'PLA'],
    15 => ['name' => 'Egyedi 3D nyomtatott ékszerek',            'category' => '💍 Ékszerek & Kiegészítők','price' => 1790,  'material' => 'PLA / Gyanta'],
];

// --- AJAX handlers ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $id     = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($action === 'add' && isset($products[$id])) {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['qty']++;
        } else {
            $_SESSION['cart'][$id] = [
                'name'     => $products[$id]['name'],
                'price'    => $products[$id]['price'],
                'material' => $products[$id]['material'],
                'qty'      => 1,
            ];
        }
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
    } elseif ($action === 'update') {
        $qty = (int)$_POST['qty'];
        if ($qty < 1) {
            unset($_SESSION['cart'][$id]);
        } elseif (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['qty'] = min($qty, 99);
        }
    } elseif ($action === 'cart_data') {
        $total = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $_SESSION['cart']));
        echo json_encode([
            'items' => $_SESSION['cart'],
            'total' => $total,
            'count' => array_sum(array_column($_SESSION['cart'], 'qty')),
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'count'   => array_sum(array_column($_SESSION['cart'], 'qty')),
    ]);
    exit;
}

$cart_count = array_sum(array_column($_SESSION['cart'], 'qty'));
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Webshop | LayerForge</title>
    <meta name="description" content="3D nyomtatott termékek webshopja – figurák, dekoráció, ajándékok és praktikus tárgyak.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="style.css">
    <style>
        /* === CART FAB === */
        .cart-fab {
            position: fixed;
            bottom: 2rem; right: 2rem;
            z-index: 900;
            background: #a259ff;
            color: #fff;
            border: none;
            border-radius: 50px;
            padding: .85rem 1.4rem;
            font-family: 'Space Mono', monospace;
            font-size: .9rem;
            cursor: pointer;
            box-shadow: 0 4px 24px #a259ff55;
            display: flex;
            align-items: center;
            gap: .6rem;
            transition: transform .2s, box-shadow .2s;
        }
        .cart-fab:hover { transform: translateY(-2px); box-shadow: 0 8px 32px #a259ff77; }
        .cart-fab .badge {
            background: #fff;
            color: #a259ff;
            border-radius: 50%;
            width: 1.4rem; height: 1.4rem;
            font-size: .75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        /* === CART DRAWER === */
        .cart-drawer {
            position: fixed;
            inset: 0;
            z-index: 1000;
            pointer-events: none;
        }
        .cart-drawer.open { pointer-events: all; }
        .cart-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,.55);
            opacity: 0;
            transition: opacity .3s;
        }
        .cart-drawer.open .cart-backdrop { opacity: 1; }
        .cart-panel {
            position: absolute;
            right: 0; top: 0; bottom: 0;
            width: min(480px, 100vw);
            background: #0e0e14;
            border-left: 1px solid #2a2a3a;
            transform: translateX(100%);
            transition: transform .35s cubic-bezier(.25,.46,.45,.94);
            display: flex;
            flex-direction: column;
        }
        .cart-drawer.open .cart-panel { transform: translateX(0); }

        .cart-header {
            padding: 1.5rem 1.5rem 1rem;
            border-bottom: 1px solid #2a2a3a;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .cart-header h2 { font-size: 1.25rem; margin: 0; }
        .cart-close {
            background: none;
            border: 1px solid #3a3a4a;
            color: #aaa;
            width: 2rem; height: 2rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: border-color .2s, color .2s;
        }
        .cart-close:hover { border-color: #a259ff; color: #fff; }

        .cart-items {
            flex: 1;
            overflow-y: auto;
            padding: 1rem 1.5rem;
        }
        .cart-empty {
            text-align: center;
            color: #666;
            padding: 3rem 1rem;
            font-family: 'Space Mono', monospace;
            font-size: .85rem;
        }
        .cart-item {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: .5rem;
            padding: 1rem 0;
            border-bottom: 1px solid #1a1a2a;
        }
        .cart-item-name { font-size: .9rem; color: #e0e0f0; margin-bottom: .25rem; }
        .cart-item-meta { font-family: 'Space Mono', monospace; font-size: .72rem; color: #666; }
        .cart-item-right { text-align: right; }
        .cart-item-price {
            font-family: 'Space Mono', monospace;
            font-size: .85rem;
            color: #a259ff;
            margin-bottom: .4rem;
        }
        .qty-ctrl { display: flex; align-items: center; gap: .4rem; justify-content: flex-end; }
        .qty-ctrl button {
            background: #1a1a2a;
            border: 1px solid #3a3a4a;
            color: #ccc;
            width: 1.6rem; height: 1.6rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: .9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: border-color .2s;
        }
        .qty-ctrl button:hover { border-color: #a259ff; color: #fff; }
        .qty-ctrl span {
            font-family: 'Space Mono', monospace;
            font-size: .8rem;
            min-width: 1.2rem;
            text-align: center;
        }
        .cart-remove {
            background: none;
            border: none;
            color: #555;
            cursor: pointer;
            font-size: .8rem;
            margin-top: .2rem;
            font-family: 'Space Mono', monospace;
            padding: 0;
            transition: color .2s;
        }
        .cart-remove:hover { color: #ff5555; }

        .cart-footer {
            padding: 1.25rem 1.5rem;
            border-top: 1px solid #2a2a3a;
            background: #0a0a10;
        }
        .cart-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .cart-total-label { font-family: 'Space Mono', monospace; font-size: .8rem; color: #888; }
        .cart-total-val { font-size: 1.4rem; font-weight: 700; color: #a259ff; }
        .cart-checkout-btn {
            display: block;
            width: 100%;
            background: #a259ff;
            color: #fff;
            border-radius: 10px;
            padding: .9rem;
            font-family: 'Syne', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            transition: background .2s, transform .15s;
        }
        .cart-checkout-btn:hover { background: #8b3fff; transform: translateY(-1px); }

        /* === PRODUCT CARD === */
        .btn-addcart {
            background: transparent;
            border: 1.5px solid #a259ff;
            color: #a259ff;
            border-radius: 8px;
            padding: .5rem 1rem;
            font-family: 'Space Mono', monospace;
            font-size: .78rem;
            cursor: pointer;
            transition: background .2s, color .2s, transform .15s;
            white-space: nowrap;
        }
        .btn-addcart:hover { background: #a259ff; color: #fff; transform: translateY(-1px); }
        .btn-addcart.added { background: #22c55e; border-color: #22c55e; color: #fff; }

        /* === TOAST === */
        .toast {
            position: fixed;
            bottom: 6rem; right: 2rem;
            background: #1a1a2a;
            border: 1px solid #a259ff44;
            color: #e0e0f0;
            padding: .75rem 1.2rem;
            border-radius: 10px;
            font-family: 'Space Mono', monospace;
            font-size: .8rem;
            z-index: 9999;
            transform: translateY(20px);
            opacity: 0;
            transition: opacity .3s, transform .3s;
            pointer-events: none;
        }
        .toast.show { opacity: 1; transform: translateY(0); }
    </style>
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.html">Layer<br>Forge</a>
        <button id="menuToggle" class="hamburger" aria-label="Menü megnyitása" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <nav id="siteNav" class="site-nav" aria-label="Fő navigáció">
            <ul>
                <li><a href="index.html">Főoldal</a></li>
                <li class="dropdown">
                    <a href="basics.html">3D nyomtatás alapjai</a>
                    <div class="mega-menu"><div class="submenu">
                        <h3>Alapok</h3>
                        <ul>
                            <li><a href="basics.html#what-is-3d">Mi a 3D nyomtatás?</a></li>
                            <li><a href="basics.html#how-it-works">Hogyan működik?</a></li>
                            <li><a href="basics.html#technologies">Technológiák</a></li>
                        </ul>
                    </div></div>
                </li>
                <li class="dropdown">
                    <a href="printers.html">3D nyomtatók</a>
                    <div class="mega-menu"><div class="submenu">
                        <h3>Printerek</h3>
                        <ul>
                            <li><a href="printers.html#beginner-printers">Ajánlott modellek</a></li>
                            <li><a href="printers.html#types">Típusok</a></li>
                            <li><a href="printers.html#settings">Beállítások</a></li>
                        </ul>
                    </div></div>
                </li>
                <li class="dropdown">
                    <a href="materials.html">Anyagok</a>
                    <div class="mega-menu"><div class="submenu">
                        <h3>Anyagok</h3>
                        <ul>
                            <li><a href="materials.html#pla">PLA</a></li>
                            <li><a href="materials.html#petg">PETG</a></li>
                            <li><a href="materials.html#abs">ABS</a></li>
                            <li><a href="materials.html#tpu">TPU</a></li>
                        </ul>
                    </div></div>
                </li>
                <li class="dropdown">
                    <a href="guides.html">Útmutatók / Blog</a>
                    <div class="mega-menu"><div class="submenu">
                        <h3>Útmutatók</h3>
                        <ul>
                            <li><a href="guides.html#tips">Hogyan működik a 3D nyomtatás?</a></li>
                            <li><a href="guides.html#fix-errors">Gyakori nyomtatási hibák</a></li>
                            <li><a href="guides.html#setup-guides">PLA vs PETG</a></li>
                        </ul>
                    </div></div>
                </li>
                <li class="dropdown">
                    <a href="gallery.html">Galéria</a>
                    <div class="mega-menu"><div class="submenu">
                        <h3>Galéria</h3>
                        <ul>
                            <li><a href="gallery.html#printed-items">Saját nyomtatott tárgyak</a></li>
                            <li><a href="gallery.html#projects">Projektek</a></li>
                            <li><a href="gallery.html#references">Referenciák</a></li>
                        </ul>
                    </div></div>
                </li>
                <li><a href="custom-order.html">Egyedi rendelés</a></li>
            </ul>
            <div class="menu-footer">
                <a href="contact.html" class="btn">Kapcsolat</a>
                <a href="webshop.php" class="btn btn-secondary">Webshop</a>
            </div>
        </nav>
    </div>
</header>

<main id="webshop">
    <section class="page-hero">
        <div class="container">
            <p class="section-kicker">Webshop</p>
            <h1>Rendelj <em>kész terméket</em> közvetlenül</h1>
            <p class="hero-desc">Válassz a kész termékkategóriák közül, vagy adj le egyedi megrendelést. Minden tárgy PLA, PETG vagy ABS anyagból, igény szerint személyre szabható.</p>
            <div style="display:flex;gap:1rem;flex-wrap:wrap">
                <a href="#products" class="btn">Termékek böngészése →</a>
                <a href="custom-order.html" class="btn-ghost">Egyedi rendelés</a>
            </div>
        </div>
    </section>

    <section class="shop-section" id="products">
        <div class="container">
            <p class="section-kicker">Termékek</p>
            <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:2rem;flex-wrap:wrap;gap:1rem">
                <h2 style="font-size:clamp(1.7rem,3vw,2.8rem);margin:0">Nézd meg, mit tudsz rendelni</h2>
            </div>
            <div class="product-grid">
                <?php foreach ($products as $id => $p): ?>
                <article class="shop-card">
                    <div class="shop-img">
                        <div class="ph" style="position:relative;height:200px;overflow:hidden;border-radius:12px 12px 0 0;background:#0e0e1a;display:flex;align-items:center;justify-content:center;">
                            <span style="font-size:3rem;opacity:.4"><?= mb_substr($p['category'], 0, 2) ?></span>
                        </div>
                    </div>
                    <div class="shop-body">
                        <div class="shop-cat"><?= htmlspecialchars($p['category']) ?></div>
                        <h3><?= htmlspecialchars($p['name']) ?></h3>
                        <div class="shop-meta">
                            <span class="shop-pill"><?= htmlspecialchars($p['material']) ?></span>
                        </div>
                        <div class="shop-footer">
                            <div>
                                <span class="shop-from">ártól</span>
                                <span class="shop-price"><?= number_format($p['price'], 0, ',', ' ') ?> Ft</span>
                            </div>
                            <button class="btn-addcart" onclick="addToCart(<?= $id ?>, this)">
                                Kosárba →
                            </button>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="shop-section alt">
        <div class="container">
            <p class="section-kicker">Miért tőlünk?</p>
            <h2 style="font-size:clamp(1.7rem,3vw,2.8rem);margin-bottom:2rem">Gyors, megbízható, személyes</h2>
            <div class="info-row">
                <div class="info-box"><span class="info-icon">🚀</span><div class="info-title">Gyors átfutás</div><p class="info-desc">3–5 munkanapon belül készül el és kerül feladásra.</p></div>
                <div class="info-box"><span class="info-icon">🎨</span><div class="info-title">Egyedi szín</div><p class="info-desc">Széles filamentpalettából választhatsz.</p></div>
                <div class="info-box"><span class="info-icon">📦</span><div class="info-title">Gondos csomagolás</div><p class="info-desc">Buborékfóliában és stabil dobozban érkezik.</p></div>
                <div class="info-box"><span class="info-icon">💬</span><div class="info-title">Személyes egyeztetés</div><p class="info-desc">Ha valami nem stimmel, azonnal jelezzük.</p></div>
            </div>
        </div>
    </section>

    <section class="cta-band">
        <div class="container">
            <p class="section-kicker" style="justify-content:center">Nem találtad meg?</p>
            <h2>Adj le egyedi megrendelést!</h2>
            <p>Ha nem találtad pontosan, amit keresel, küldj egy STL fájlt vagy írd le az elképzelésedet.</p>
            <div class="cta-btns">
                <a href="custom-order.html" class="btn">Egyedi rendelés →</a>
                <a href="gallery.html" class="btn-ghost">Galéria megtekintése</a>
            </div>
        </div>
    </section>
</main>

<footer id="footer" class="site-footer">
    <div class="container footer-grid">
        <div>
            <h3>LayerForge</h3>
            <p>3D nyomtatás alapok, útmutatók, webshop és egyedi gyártás modern technológiai stílusban.</p>
        </div>
        <div>
            <h4>Gyorslinkek</h4>
            <ul>
                <li><a href="guides.html">Blog</a></li>
                <li><a href="gallery.html">Galéria</a></li>
                <li><a href="webshop.php">Webshop</a></li>
                <li><a href="custom-order.html">Ajánlatkérés</a></li>
            </ul>
        </div>
        <div>
            <h4>Jövőbeli bővítések</h4>
            <ul>
                <li>STL fájl letöltések</li>
                <li>3D model marketplace</li>
                <li>Nyomtatási szolgáltatás</li>
                <li>Oktató videók</li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <small>© 2026 LayerForge — 3D nyomtatás, edukáció és egyedi rendelések.</small>
    </div>
</footer>

<!-- Floating cart button -->
<button class="cart-fab" onclick="openCart()" id="cartFab">
    🛒 Kosár
    <span class="badge" id="cartBadge"><?= $cart_count ?></span>
</button>

<!-- Cart drawer -->
<div class="cart-drawer" id="cartDrawer">
    <div class="cart-backdrop" onclick="closeCart()"></div>
    <div class="cart-panel">
        <div class="cart-header">
            <h2>🛒 Kosár</h2>
            <button class="cart-close" onclick="closeCart()">✕</button>
        </div>
        <div class="cart-items" id="cartItems">
            <div class="cart-empty">A kosár üres.</div>
        </div>
        <div class="cart-footer" id="cartFooter" style="display:none">
            <div class="cart-total-row">
                <span class="cart-total-label">Összesen:</span>
                <span class="cart-total-val" id="cartTotal">0 Ft</span>
            </div>
            <a href="checkout.php" class="cart-checkout-btn">Megrendelés befejezése →</a>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script src="index.js"></script>
<script>
function escHtml(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function openCart()  { document.getElementById('cartDrawer').classList.add('open'); loadCart(); }
function closeCart() { document.getElementById('cartDrawer').classList.remove('open'); }

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2200);
}

function updateBadge(count) {
    document.getElementById('cartBadge').textContent = count;
}

async function cartPost(data) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(data)) fd.append(k, v);
    const res = await fetch('webshop.php', { method: 'POST', body: fd });
    return res.json();
}

async function addToCart(id, btn) {
    const data = await cartPost({ action: 'add', product_id: id });
    if (data.success) {
        updateBadge(data.count);
        btn.textContent = '✓ Hozzáadva';
        btn.classList.add('added');
        setTimeout(() => { btn.textContent = 'Kosárba →'; btn.classList.remove('added'); }, 1500);
        showToast('Termék a kosárba kerütt!');
    }
}

async function removeFromCart(id) {
    const data = await cartPost({ action: 'remove', product_id: id });
    updateBadge(data.count);
    loadCart();
}

async function updateQty(id, qty) {
    const data = await cartPost({ action: 'update', product_id: id, qty });
    updateBadge(data.count);
    loadCart();
}

async function loadCart() {
    const data = await cartPost({ action: 'cart_data' });
    const container = document.getElementById('cartItems');
    const footer    = document.getElementById('cartFooter');

    if (!data.items || Object.keys(data.items).length === 0) {
        container.innerHTML = '<div class="cart-empty">A kosár üres.</div>';
        footer.style.display = 'none';
        return;
    }

    footer.style.display = 'block';
    document.getElementById('cartTotal').textContent = data.total.toLocaleString('hu-HU') + ' Ft';

    container.innerHTML = Object.entries(data.items).map(([id, item]) => `
        <div class="cart-item">
            <div>
                <div class="cart-item-name">${escHtml(item.name)}</div>
                <div class="cart-item-meta">${escHtml(item.material)}</div>
                <button class="cart-remove" onclick="removeFromCart(${id})">✕ Eltávolít</button>
            </div>
            <div class="cart-item-right">
                <div class="cart-item-price">${(item.price * item.qty).toLocaleString('hu-HU')} Ft</div>
                <div class="qty-ctrl">
                    <button onclick="updateQty(${id}, ${item.qty - 1})">−</button>
                    <span>${item.qty}</span>
                    <button onclick="updateQty(${id}, ${item.qty + 1})">+</button>
                </div>
            </div>
        </div>`).join('');
}
</script>
</body>
</html>
