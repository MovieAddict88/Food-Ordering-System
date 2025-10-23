<?php
require_once __DIR__ . '/../app/bootstrap.php';

$storeName = Database::fetch('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1', ['store_name'])['value'] ?? APP_NAME;
$categories = Database::fetchAll('SELECT * FROM categories ORDER BY name');
$productsByCat = [];
foreach ($categories as $cat) {
    $productsByCat[$cat['id']] = Database::fetchAll('SELECT * FROM products WHERE is_active = 1 AND category_id = ? ORDER BY name', [$cat['id']]);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($storeName); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="#0d6efd"/>
  <style>
    .product-card img{object-fit:cover;height:160px}
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="#"><?php echo e($storeName); ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link active" href="<?php echo e(base_url('/')); ?>">Menu</a></li>
        <li class="nav-item"><a class="nav-link" href="<?php echo e(base_url('track.php')); ?>">Track Order</a></li>
      </ul>
      <a href="<?php echo e(base_url('cart.php')); ?>" class="btn btn-light">Cart <span id="cart-count" class="badge bg-secondary">0</span></a>
    </div>
  </div>
</nav>

<header class="bg-light py-4">
  <div class="container">
    <h1 class="display-6">Delicious food, fast delivery</h1>
    <p class="lead">Order your favorites and pay via GCash or PayMaya</p>
  </div>
</header>

<main class="container py-4">
  <?php foreach ($categories as $cat): ?>
    <section class="mb-5">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h3 class="mb-0"><?php echo e($cat['name']); ?></h3>
      </div>
      <div class="row g-3">
        <?php foreach ($productsByCat[$cat['id']] as $p): ?>
          <div class="col-6 col-md-4 col-lg-3">
            <div class="card product-card h-100">
              <?php if (!empty($p['image_path'])): ?>
                <img src="<?php echo e(base_url('uploads/' . $p['image_path'])); ?>" class="card-img-top" alt="<?php echo e($p['name']); ?>">
              <?php else: ?>
                <img src="https://picsum.photos/seed/<?php echo e($p['id']); ?>/400/300" class="card-img-top" alt="<?php echo e($p['name']); ?>">
              <?php endif; ?>
              <div class="card-body d-flex flex-column">
                <h5 class="card-title mb-1"><?php echo e($p['name']); ?></h5>
                <small class="text-muted mb-2"><?php echo e(currency_format((float)$p['price'])); ?></small>
                <p class="card-text small flex-grow-1"><?php echo e($p['description']); ?></p>
                <button class="btn btn-primary w-100" data-add-to-cart data-id="<?php echo e($p['id']); ?>" data-name="<?php echo e($p['name']); ?>" data-price="<?php echo e($p['price']); ?>">Add to Cart</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
</main>

<footer class="border-top py-4 text-center small">&copy; <?php echo date('Y'); ?> <?php echo e($storeName); ?></footer>

<script>
const CART_KEY = 'food_cart';
function getCart(){try{return JSON.parse(localStorage.getItem(CART_KEY))||[]}catch(e){return[]}}
function setCart(c){localStorage.setItem(CART_KEY, JSON.stringify(c));updateCartCount()}
function updateCartCount(){const c=getCart();document.getElementById('cart-count').textContent=c.reduce((s,i)=>s+i.qty,0)}
updateCartCount();

document.querySelectorAll('[data-add-to-cart]').forEach(btn=>{
  btn.addEventListener('click',()=>{
    const id=+btn.dataset.id, name=btn.dataset.name, price=parseFloat(btn.dataset.price);
    const cart=getCart();
    const found=cart.find(i=>i.id===id);
    if(found){found.qty+=1}else{cart.push({id,name,price,qty:1})}
    setCart(cart);
    btn.textContent='Added!';
    setTimeout(()=>btn.textContent='Add to Cart',1000);
  });
});

if('serviceWorker' in navigator){
  window.addEventListener('load',()=>{
    navigator.serviceWorker.register('/sw.js').catch(console.error);
  });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
