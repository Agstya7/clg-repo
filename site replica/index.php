<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
$pdo = db();
$route = $route ?? basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');
if ($route === 'index') $route = 'home';

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function cash(mixed $value): string { return '₹' . number_format((float)$value, 2); }
function token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return (string)$_SESSION['csrf'];
}
function check_token(): void {
    $known = (string)($_SESSION['csrf'] ?? '');
    $sent = (string)($_POST['csrf'] ?? '');
    if ($known === '' || $sent === '' || !hash_equals($known, $sent)) {
        http_response_code(400); exit('Form expired. Refresh the page and try again.');
    }
}
function note(string $message, string $kind='success'): void { $_SESSION['notice'] = ['message'=>$message, 'kind'=>$kind]; }
function go(string $url): void { header('Location: '.$url, true, 303); exit; }
function cart_rows(PDO $pdo): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart) || !$cart) return [];
    $ids = array_values(array_filter(array_map('strval', array_keys($cart))));
    if (!$ids) return [];
    $q = $pdo->prepare('SELECT id,name,price,category,tag,description,image_url FROM products WHERE id IN ('.implode(',', array_fill(0,count($ids),'?')).')');
    $q->execute($ids); $byId = [];
    foreach ($q->fetchAll() as $row) $byId[$row['id']] = $row;
    $rows = [];
    foreach ($ids as $id) if (isset($byId[$id])) {
        $byId[$id]['quantity'] = max(1,min(99,(int)($cart[$id] ?? 1)));
        $byId[$id]['line_total'] = (float)$byId[$id]['price'] * $byId[$id]['quantity'];
        $rows[] = $byId[$id];
    }
    return $rows;
}
function card(array $p): void {
    $url = 'product.php?id='.rawurlencode((string)$p['id']);
    echo '<article class="product-card"><a class="product-image-wrap" href="'.e($url).'"><img src="'.e($p['image_url']).'" alt="'.e($p['name']).'" loading="lazy">';
    if ($p['tag'] !== '') echo '<span class="product-tag">'.e($p['tag']).'</span>';
    echo '</a><div class="product-info"><p class="product-category">'.e($p['category']).'</p><h3><a href="'.e($url).'">'.e($p['name']).'</a></h3>';
    echo '<p class="description">'.e($p['description']).'</p><div class="product-card-bottom"><span class="product-price">'.e(cash($p['price'])).'</span>';
    echo '<form method="post" action="cart.php"><input type="hidden" name="csrf" value="'.e(token()).'"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="'.e($p['id']).'"><input type="hidden" name="quantity" value="1"><button class="add-button" type="submit">+ Add to cart</button></form></div></div></article>';
}

$errors = [];
$values = ['name'=>'','email'=>'','subject'=>'','message'=>'','mobile'=>'','address'=>''];
$submittedProduct = [];
$loggedIn = !empty($_SESSION['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    $action = (string)($_POST['action'] ?? '');
    if ($route === 'cart') {
        $id = trim((string)($_POST['product_id'] ?? ''));
        $cart = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
        if ($action === 'add') {
            $qty = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
            $q = $pdo->prepare('SELECT id FROM products WHERE id=?'); $q->execute([$id]);
            if (!$q->fetch()) note('That product is unavailable.', 'error');
            elseif ($qty === false || $qty < 1 || $qty > 99) note('Choose a quantity from 1 to 99.', 'error');
            else { $cart[$id] = min(99,(int)($cart[$id] ?? 0)+(int)$qty); $_SESSION['cart']=$cart; note('Added to your cart.'); }
        } elseif ($action === 'update') {
            $qty = filter_var($_POST['quantity'] ?? 0, FILTER_VALIDATE_INT);
            if ($qty !== false && $qty >= 1 && $qty <= 99 && isset($cart[$id])) { $cart[$id]=(int)$qty; $_SESSION['cart']=$cart; note('Cart updated.'); }
            else note('Enter a quantity from 1 to 99.', 'error');
        } elseif ($action === 'remove') { unset($cart[$id]); $_SESSION['cart']=$cart; note('Item removed.'); }
        go('cart.php');
    }
    if ($route === 'contact') {
        foreach (['name','email','subject','message'] as $key) $values[$key] = trim((string)($_POST[$key] ?? ''));
        if ($values['name']==='' || mb_strlen($values['name'])>100) $errors[]='Enter your name (up to 100 characters).';
        if (!filter_var($values['email'],FILTER_VALIDATE_EMAIL) || mb_strlen($values['email'])>190) $errors[]='Enter a valid email address.';
        if ($values['subject']==='' || mb_strlen($values['subject'])>150) $errors[]='Enter a subject (up to 150 characters).';
        if ($values['message']==='' || mb_strlen($values['message'])>5000) $errors[]='Enter a message (up to 5,000 characters).';
        if (!$errors) {
            $q=$pdo->prepare('INSERT INTO contact_messages(name,email,subject,message) VALUES(?,?,?,?)');
            $q->execute([$values['name'],$values['email'],$values['subject'],$values['message']]);
            note('Thanks! Your message has been saved.'); go('contact.php');
        }
    }
    if ($route === 'checkout') {
        foreach (['name','email','mobile','address'] as $key) $values[$key]=trim((string)($_POST[$key] ?? ''));
        if ($values['name']==='' || mb_strlen($values['name'])>120) $errors[]='Enter your name.';
        if (!filter_var($values['email'],FILTER_VALIDATE_EMAIL)) $errors[]='Enter a valid email address.';
        if (!preg_match('/^[0-9+\s().-]{8,20}$/',$values['mobile'])) $errors[]='Enter a valid mobile number.';
        if ($values['address']==='' || mb_strlen($values['address'])>1000) $errors[]='Enter your delivery address.';
        $rows=cart_rows($pdo); if (!$rows) $errors[]='Your cart is empty.';
        if (!$errors) {
            $total=array_sum(array_column($rows,'line_total'));
            try {
                $pdo->beginTransaction();
                $q=$pdo->prepare('INSERT INTO orders(customer_name,email,mobile,address,total_amount) VALUES(?,?,?,?,?)');
                $q->execute([$values['name'],$values['email'],$values['mobile'],$values['address'],number_format($total,2,'.','')]);
                $orderId=(int)$pdo->lastInsertId();
                $itemQ=$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,unit_price,quantity) VALUES(?,?,?,?,?)');
                foreach($rows as $row) $itemQ->execute([$orderId,$row['id'],$row['name'],$row['price'],$row['quantity']]);
                $pdo->commit(); $_SESSION['cart']=[]; $_SESSION['last_order']=$orderId; go('checkout.php?success=1');
            } catch(Throwable $error) {
                if($pdo->inTransaction()) $pdo->rollBack();
                error_log($error->getMessage()); $errors[]='The order could not be saved. Please try again.';
            }
        }
    }
    if ($route === 'admin_products') {
        if ($action === 'login') {
            $password=getenv('ADMIN_PASSWORD');
            if ($password===false || $password==='') note('Set ADMIN_PASSWORD before starting the PHP server. See README.md.','error');
            elseif (hash_equals((string)$password,(string)($_POST['password'] ?? ''))) { session_regenerate_id(true); $_SESSION['admin']=true; note('Signed in.'); }
            else note('The password did not match.','error');
            go('admin_products.php');
        }
        if ($action === 'logout') { unset($_SESSION['admin']); session_regenerate_id(true); note('Signed out.'); go('admin_products.php'); }
        if (!$loggedIn) { http_response_code(403); exit('Sign in before managing products.'); }
        if ($action === 'delete') {
            $q=$pdo->prepare('DELETE FROM products WHERE id=?'); $q->execute([(string)($_POST['id'] ?? '')]);
            note('Product deleted.'); go('admin_products.php');
        }
        if ($action === 'save') {
            $submittedProduct=[
                'id'=>strtolower(trim((string)($_POST['id'] ?? ''))),'name'=>trim((string)($_POST['name'] ?? '')),
                'category'=>trim((string)($_POST['category'] ?? '')),'tag'=>trim((string)($_POST['tag'] ?? '')),
                'price'=>trim((string)($_POST['price'] ?? '')),'description'=>trim((string)($_POST['description'] ?? '')),
                'image_url'=>trim((string)($_POST['image_url'] ?? ''))
            ];
            $editing=(string)($_POST['editing'] ?? '')==='1';
            if (!$editing && !preg_match('/^[a-z0-9-]{2,50}$/',$submittedProduct['id'])) $errors[]='Product ID must use 2-50 lowercase letters, numbers, or hyphens.';
            if ($submittedProduct['name']==='' || mb_strlen($submittedProduct['name'])>120) $errors[]='Enter a product name.';
            if ($submittedProduct['category']==='' || mb_strlen($submittedProduct['category'])>80) $errors[]='Enter a category.';
            if (!is_numeric($submittedProduct['price']) || (float)$submittedProduct['price']<0) $errors[]='Enter a valid price.';
            if ($submittedProduct['description']==='' || mb_strlen($submittedProduct['description'])>2000) $errors[]='Enter a description.';
            if ($submittedProduct['image_url']!=='' && (!filter_var($submittedProduct['image_url'],FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($submittedProduct['image_url'],PHP_URL_SCHEME)),['http','https'],true))) $errors[]='Image URL must start with http or https.';
            if (!$errors) {
                try {
                    if ($editing) {
                        $q=$pdo->prepare('UPDATE products SET name=?,category=?,tag=?,price=?,description=?,image_url=? WHERE id=?');
                        $q->execute([$submittedProduct['name'],$submittedProduct['category'],$submittedProduct['tag'],number_format((float)$submittedProduct['price'],2,'.',''),$submittedProduct['description'],$submittedProduct['image_url'],$submittedProduct['id']]);
                        note('Product updated.');
                    } else {
                        $q=$pdo->prepare('INSERT INTO products(id,name,category,tag,price,description,image_url) VALUES(?,?,?,?,?,?,?)');
                        $q->execute([$submittedProduct['id'],$submittedProduct['name'],$submittedProduct['category'],$submittedProduct['tag'],number_format((float)$submittedProduct['price'],2,'.',''),$submittedProduct['description'],$submittedProduct['image_url']]);
                        note('Product added.');
                    }
                    go('admin_products.php');
                } catch(PDOException $error) { error_log($error->getMessage()); $errors[]='Could not save product. Check that its ID is unique.'; }
            }
        }
    }
}

$notice=$_SESSION['notice'] ?? null; unset($_SESSION['notice']);
$pageTitles=['home'=>'Home','products'=>'Shop','product'=>'Product','about'=>'About','contact'=>'Contact','cart'=>'Your Cart','checkout'=>'Checkout','admin_products'=>'Product Management'];
$title=($pageTitles[$route] ?? 'Page not found').' | UrbanBasket';
$active=$route==='home'?'home':(in_array($route,['products','product'],true)?'shop':($route==='about'?'about':($route==='contact'?'contact':($route==='cart'||$route==='checkout'?'cart':''))));
$count=array_sum(array_map('intval',is_array($_SESSION['cart'] ?? null)?$_SESSION['cart']:[]));
$rows=[]; $subtotal=0.0; $product=null; $products=[]; $queryText=trim((string)($_GET['q'] ?? ''));
if ($route==='home') $products=$pdo->query('SELECT * FROM products ORDER BY created_at DESC LIMIT 3')->fetchAll();
if ($route==='products') {
    if ($queryText==='') $products=$pdo->query('SELECT * FROM products ORDER BY name')->fetchAll();
    else { $q=$pdo->prepare('SELECT * FROM products WHERE name LIKE ? OR category LIKE ? OR description LIKE ? ORDER BY name'); $term='%'.$queryText.'%'; $q->execute([$term,$term,$term]); $products=$q->fetchAll(); }
}
if ($route==='product') { $q=$pdo->prepare('SELECT * FROM products WHERE id=?'); $q->execute([(string)($_GET['id'] ?? '')]); $product=$q->fetch(); if(!$product) http_response_code(404); }
if (in_array($route,['cart','checkout'],true)) { $rows=cart_rows($pdo); $subtotal=array_sum(array_column($rows,'line_total')); }
if ($route==='checkout' && empty($_GET['success']) && !$rows && $_SERVER['REQUEST_METHOD']!=='POST') go('cart.php');
$successOrder = $route==='checkout' && isset($_GET['success']) ? (int)($_SESSION['last_order'] ?? 0) : 0;
$edit=null;
if ($route==='admin_products' && $loggedIn && isset($_GET['edit'])) { $q=$pdo->prepare('SELECT * FROM products WHERE id=?'); $q->execute([(string)$_GET['edit']]); $edit=$q->fetch() ?: null; }
$form=$submittedProduct ?: ($edit ?: ['id'=>'','name'=>'','category'=>'','tag'=>'','price'=>'','description'=>'','image_url'=>'']);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($title)?></title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="php.css"></head><body>
<header class="site-header"><nav class="navbar container">
<a class="logo" href="index.php">UrbanBasket<span>.</span></a>
<div class="nav-links"><a class="<?=$active==='home'?'active':''?>" href="index.php">Home</a><a class="<?=$active==='shop'?'active':''?>" href="products.php">Shop</a><a class="<?=$active==='about'?'active':''?>" href="about.php">About</a><a class="<?=$active==='contact'?'active':''?>" href="contact.php">Contact</a></div>
<div class="nav-actions"><form class="nav-search" action="products.php" method="get"><label class="sr-only" for="nav-search">Search products</label><input id="nav-search" name="q" type="search" placeholder="Search"><button type="submit">⌕</button></form><button id="dark-mode-toggle" class="dark-mode-btn" type="button">🌙 Dark Mode</button><a class="cart-button" href="cart.php">🛒 Cart (<?=$count?>)</a></div>
</nav></header>
<?php if($notice): ?><div class="flash <?=$notice['kind']==='error'?'error':''?>" role="status"><?=e($notice['message'])?></div><?php endif; ?>
<?php if($route==='home'): ?>
<main><section class="hero container"><div class="hero-content"><p class="eyebrow">EVERYDAY FINDS, BETTER LIVING</p><h1>Good things.<br><span>Great everyday.</span></h1><p>Thoughtfully picked essentials for your style, your space, and your daily routine.</p><a class="btn" href="products.php">Shop the collection →</a></div><div class="hero-visual"><img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1100&q=85" alt="Shop interior"></div></section><section class="section container"><div class="section-heading"><div><p class="eyebrow">HAND-PICKED FOR YOU</p><h2>Popular right now</h2></div><a class="text-link" href="products.php">View all →</a></div><div class="product-grid"><?php foreach($products as $p) card($p); ?></div></section></main>
<?php elseif($route==='products'): ?>
<main><section class="page-banner"><p class="eyebrow">THE URBANBASKET EDIT</p><h1>Find your everyday favourite.</h1><p>Explore practical pieces with a little extra personality.</p></section><section class="section container"><div class="shop-toolbar"><p><?=count($products)?> products found</p><form action="products.php" method="get" class="search-label"><label for="product-search">Search products</label><input id="product-search" name="q" type="search" value="<?=e($queryText)?>" placeholder="Try sneakers"><button class="btn" type="submit">Search</button></form></div><?php if($products): ?><div class="product-grid"><?php foreach($products as $p) card($p); ?></div><?php else: ?><p class="empty-state">No products match your search.</p><?php endif; ?></section></main>
<?php elseif($route==='product'): ?>
<main class="container section"><?php if(!$product): ?><div class="empty-state"><h1>Product not found</h1><a class="btn" href="products.php">Back to the shop</a></div><?php else: ?><div class="product-details"><img src="<?=e($product['image_url'])?>" alt="<?=e($product['name'])?>"><div><p class="eyebrow"><?=e($product['category'])?></p><h1><?=e($product['name'])?></h1><p><?=e($product['description'])?></p><p class="product-price"><?=e(cash($product['price']))?></p><form class="inline-form" method="post" action="cart.php"><input type="hidden" name="csrf" value="<?=e(token())?>"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?=e($product['id'])?>"><label for="quantity">Quantity</label><input id="quantity" name="quantity" type="number" min="1" max="99" value="1"><button class="btn" type="submit">Add to cart</button></form></div></div><?php endif; ?></main>
<?php elseif($route==='about'): ?>
<main><section class="page-banner"><p class="eyebrow">A LITTLE ABOUT US</p><h1>Good finds. No fuss.</h1><p>Everyday essentials, picked with people and practicality in mind.</p></section><section class="section container about-content"><p class="eyebrow">OUR IDEA</p><h2>Shopping should feel simple.</h2><p>UrbanBasket is a student-friendly demo storefront built around useful products, clear information, and a shopping experience that is easy to navigate.</p><p>Our fictional collection brings everyday finds into one place.</p><div class="value-grid"><article class="value-card"><h3>Thoughtful picks</h3><p>A curated collection designed to be easy to browse.</p></article><article class="value-card"><h3>Simple experience</h3><p>Clear product cards, easy cart controls, and a clean layout.</p></article><article class="value-card"><h3>Always learning</h3><p>A small project built to grow with new features.</p></article></div><p class="about-cta"><a class="btn" href="products.php">Browse the shop →</a></p></section></main>
<?php elseif($route==='contact'): ?>
<main><section class="page-banner"><p class="eyebrow">WE'RE HERE TO HELP</p><h1>Let's talk.</h1><p>Have a question or an idea? Send us a message.</p></section><section class="section container"><div class="contact-container"><div class="contact-info"><p class="eyebrow">GET IN TOUCH</p><h2>We'd love to hear from you.</h2><p>Share a question, feedback, or suggestion about this demo store.</p><p><strong>Email:</strong> hello@urbanbasket.example</p><p>Messages are stored in MySQL.</p></div><form class="contact-form" method="post" action="contact.php"><h2>Send a message</h2><input type="hidden" name="csrf" value="<?=e(token())?>"><?php if($errors): ?><div class="form-errors"><ul><?php foreach($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div><?php endif; ?><label for="name">Your name</label><input id="name" name="name" maxlength="100" value="<?=e($values['name'])?>" required><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="190" value="<?=e($values['email'])?>" required><label for="subject">Subject</label><input id="subject" name="subject" maxlength="150" value="<?=e($values['subject'])?>" required><label for="message">Message</label><textarea id="message" name="message" maxlength="5000" required><?=e($values['message'])?></textarea><button class="btn" type="submit">Send message →</button></form></div></section></main>
<?php elseif($route==='cart'): ?>
<main class="container cart-section"><div class="page-title"><p class="eyebrow">JUST A FEW GOOD FINDS</p><h1>Your shopping cart</h1><p>Review your picks before checking out.</p></div><div class="cart-layout"><section class="cart-main"><?php if(!$rows): ?><div class="empty-state"><h2>Your cart is empty</h2><p>Looks like you haven't added anything just yet.</p><a class="btn" href="products.php">Explore the shop →</a></div><?php else: ?><div class="cart-products"><?php foreach($rows as $item): ?><article class="cart-item"><img src="<?=e($item['image_url'])?>" alt="<?=e($item['name'])?>"><div class="cart-item-details"><h3><?=e($item['name'])?></h3><p><?=e($item['category'])?></p><p class="item-price"><?=e(cash($item['price']))?> each</p><form class="quantity-control" method="post" action="cart.php"><input type="hidden" name="csrf" value="<?=e(token())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?=e($item['id'])?>"><label for="qty-<?=e($item['id'])?>">Qty</label><input id="qty-<?=e($item['id'])?>" name="quantity" type="number" min="1" max="99" value="<?=$item['quantity']?>"><button class="btn btn-small" type="submit">Update</button></form><form method="post" action="cart.php"><input type="hidden" name="csrf" value="<?=e(token())?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?=e($item['id'])?>"><button class="remove-btn" type="submit">Remove</button></form></div><strong><?=e(cash($item['line_total']))?></strong></article><?php endforeach; ?></div><?php endif; ?><a class="text-link" href="products.php">← Continue shopping</a></section><aside class="cart-summary"><h2>Order summary</h2><div class="summary-row"><span>Subtotal</span><span><?=e(cash($subtotal))?></span></div><div class="summary-row"><span>Delivery</span><span>Free</span></div><div class="summary-row summary-total"><strong>Total</strong><strong><?=e(cash($subtotal))?></strong></div><?php if($rows): ?><a class="btn checkout-btn" href="checkout.php">Proceed to checkout →</a><?php endif; ?><p class="secure-note">Demo checkout — no payment is collected.</p></aside></div></main>
<?php elseif($route==='checkout'): ?>
<main class="container section"><?php if($successOrder): ?><div class="success-panel"><p class="eyebrow">ORDER RECEIVED</p><h1>Thank you for your order.</h1><p>Your order number is <strong>#<?=$successOrder?></strong>. No payment is collected.</p><a class="btn" href="products.php">Continue shopping</a></div><?php else: ?><p class="eyebrow">ALMOST THERE</p><h1>Checkout</h1><div class="checkout-layout"><form class="contact-form" method="post" action="checkout.php"><h2>Delivery details</h2><input type="hidden" name="csrf" value="<?=e(token())?>"><?php if($errors): ?><div class="form-errors"><ul><?php foreach($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div><?php endif; ?><label for="name">Your name</label><input id="name" name="name" maxlength="120" value="<?=e($values['name'])?>" required><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="190" value="<?=e($values['email'])?>" required><label for="mobile">Mobile number</label><input id="mobile" name="mobile" type="tel" maxlength="20" value="<?=e($values['mobile'])?>" required><label for="address">Delivery address</label><textarea id="address" name="address" maxlength="1000" required><?=e($values['address'])?></textarea><button class="btn" type="submit">Place demo order</button></form><aside class="cart-summary"><h2>Your order</h2><?php foreach($rows as $item): ?><div class="summary-row"><span><?=e($item['name'])?> × <?=$item['quantity']?></span><span><?=e(cash($item['line_total']))?></span></div><?php endforeach; ?><div class="summary-row"><span>Delivery</span><span>Free</span></div><div class="summary-row summary-total"><strong>Total</strong><strong><?=e(cash($subtotal))?></strong></div><p class="secure-note">The order is stored in MySQL. No payment is collected.</p></aside></div><?php endif; ?></main>
<?php elseif($route==='admin_products'): ?>
<main class="container section admin-page"><p class="eyebrow">STORE ADMIN</p><h1>Product management</h1><?php if(!$loggedIn): ?><section class="contact-form admin-form"><h2>Sign in</h2><?php if(getenv('ADMIN_PASSWORD')===false || getenv('ADMIN_PASSWORD')===''): ?><p class="form-errors">Set ADMIN_PASSWORD before starting the PHP server. See README.md.</p><?php endif; ?><form method="post" action="admin_products.php"><input type="hidden" name="csrf" value="<?=e(token())?>"><input type="hidden" name="action" value="login"><label for="password">Admin password</label><input id="password" name="password" type="password" required><button class="btn">Sign in</button></form></section><?php else: ?><form class="admin-logout" method="post" action="admin_products.php"><input type="hidden" name="csrf" value="<?=e(token())?>"><input type="hidden" name="action" value="logout"><button class="btn btn-light">Sign out</button></form><section class="contact-form admin-form"><h2><?=$edit?'Edit product':'Add a product'?></h2><?php if($errors): ?><div class="form-errors"><ul><?php foreach($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div><?php endif; ?><form method="post" action="admin_products.php"><input type="hidden" name="csrf" value="<?=e(token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="editing" value="<?=$edit?'1':'0'?>"><label for="id">Product ID</label><?php if($edit): ?><input id="id" value="<?=e($form['id'])?>" disabled><input type="hidden" name="id" value="<?=e($form['id'])?>"><?php else: ?><input id="id" name="id" pattern="[a-z0-9-]{2,50}" value="<?=e($form['id'])?>" required><?php endif; ?><label for="pname">Name</label><input id="pname" name="name" maxlength="120" value="<?=e($form['name'])?>" required><label for="category">Category</label><input id="category" name="category" maxlength="80" value="<?=e($form['category'])?>" required><label for="tag">Tag</label><input id="tag" name="tag" maxlength="50" value="<?=e($form['tag'])?>"><label for="price">Price (₹)</label><input id="price" name="price" type="number" min="0" step="0.01" value="<?=e($form['price'])?>" required><label for="image">Image URL</label><input id="image" name="image_url" type="url" maxlength="500" value="<?=e($form['image_url'])?>"><label for="description">Description</label><textarea id="description" name="description" maxlength="2000" required><?=e($form['description'])?></textarea><button class="btn"><?=$edit?'Save changes':'Add product'?></button><?php if($edit): ?><a href="admin_products.php">Cancel edit</a><?php endif; ?></form></section><section class="admin-list"><h2>Products in the catalog</h2><div class="table-wrap"><table><thead><tr><th>ID</th><th>Product</th><th>Category</th><th>Price</th><th>Actions</th></tr></thead><tbody><?php foreach($pdo->query('SELECT id,name,category,price FROM products ORDER BY name')->fetchAll() as $p): ?><tr><td><?=e($p['id'])?></td><td><?=e($p['name'])?></td><td><?=e($p['category'])?></td><td><?=e(cash($p['price']))?></td><td class="admin-actions"><a href="admin_products.php?edit=<?=rawurlencode($p['id'])?>">Edit</a><form method="post" action="admin_products.php" data-confirm="Delete this product?"><input type="hidden" name="csrf" value="<?=e(token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=e($p['id'])?>"><button class="remove-btn">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?></main>
<?php else: ?><main class="container section"><div class="empty-state"><h1>Page not found</h1><a class="btn" href="index.php">Home</a></div></main><?php endif; ?>
<footer class="site-footer"><div class="container footer-inner"><a class="logo footer-logo" href="index.php">UrbanBasket<span>.</span></a><p>Good finds for everyday living.</p><p>© 2026 UrbanBasket. All rights reserved.</p></div></footer><script src="php.js" defer></script></body></html>