<?php
require_once __DIR__ . '/../app/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cart - <?php echo e(APP_NAME); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="<?php echo e(base_url('/')); ?>"><?php echo e(APP_NAME); ?></a>
    <a href="<?php echo e(base_url('track.php')); ?>" class="btn btn-light ms-auto">Track Order</a>
  </div>
</nav>
<main class="container py-4">
  <h3>Your Cart</h3>
  <div id="cart-container"></div>
  <div class="mt-3">
    <a href="<?php echo e(base_url('/')); ?>" class="btn btn-secondary">Continue Shopping</a>
    <a href="<?php echo e(base_url('checkout.php')); ?>" class="btn btn-success" id="checkout-btn" disabled>Checkout</a>
  </div>
</main>
<script>
const CART_KEY='food_cart';
function getCart(){try{return JSON.parse(localStorage.getItem(CART_KEY))||[]}catch(e){return[]}}
function setCart(c){localStorage.setItem(CART_KEY, JSON.stringify(c));renderCart()}
function renderCart(){
  const cart=getCart();
  const container=document.getElementById('cart-container');
  const checkout=document.getElementById('checkout-btn');
  if(cart.length===0){
    container.innerHTML='<div class="alert alert-info">Your cart is empty.</div>';
    checkout.disabled=true;return;
  }
  let html='<div class="table-responsive"><table class="table"><thead><tr><th>Item</th><th>Price</th><th style="width:140px">Qty</th><th>Total</th><th></th></tr></thead><tbody>';
  let grand=0;
  cart.forEach((i,idx)=>{
    const total=i.price*i.qty;grand+=total;
    html+=`<tr>
      <td>${i.name}</td>
      <td>₱${i.price.toFixed(2)}</td>
      <td><div class="input-group input-group-sm"><button class="btn btn-outline-secondary" data-dec="${idx}">-</button><input class="form-control text-center" value="${i.qty}" disabled><button class="btn btn-outline-secondary" data-inc="${idx}">+</button></div></td>
      <td>₱${total.toFixed(2)}</td>
      <td><button class="btn btn-sm btn-danger" data-remove="${idx}">Remove</button></td>
    </tr>`;
  });
  html+=`</tbody></table></div><div class="text-end fs-5">Grand Total: <strong>₱${grand.toFixed(2)}</strong></div>`;
  container.innerHTML=html;checkout.disabled=false;
  container.querySelectorAll('[data-inc]').forEach(b=>b.onclick=()=>{const c=getCart();c[b.dataset.inc].qty++;setCart(c)});
  container.querySelectorAll('[data-dec]').forEach(b=>b.onclick=()=>{const c=getCart();c[b.dataset.dec].qty=Math.max(1,c[b.dataset.dec].qty-1);setCart(c)});
  container.querySelectorAll('[data-remove]').forEach(b=>b.onclick=()=>{const c=getCart();c.splice(b.dataset.remove,1);setCart(c)});
}
renderCart();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
