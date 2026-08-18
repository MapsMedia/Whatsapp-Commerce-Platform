<?php
require_once __DIR__ . '/../config/db.php';

$slug = trim($_GET['store'] ?? '');
if ($slug === '') { http_response_code(400); exit('Store slug required.'); }

$stmt = $pdo->prepare("SELECT * FROM businesses WHERE slug=? LIMIT 1");
$stmt->execute([$slug]);
$business = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$business || (isset($business['status']) && $business['status'] !== 'active')) {
    http_response_code(404); exit('Store not found or unavailable.');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE business_id=? ORDER BY id DESC");
$stmt->execute([(int)$business['id']]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM categories WHERE business_id=? ORDER BY id ASC");
$stmt->execute([(int)$business['id']]);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$businessId = (int)$business['id'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=htmlspecialchars($business['name'])?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f5f3ee;color:#171717;font-family:Arial,sans-serif}.wrap{max-width:1180px;margin:auto;padding:22px 16px 100px}.hero{background:#171717;color:#fff;border-radius:24px;padding:28px;display:flex;justify-content:space-between;gap:20px;align-items:end}.eyebrow{font-size:9px;letter-spacing:.16em;color:#aaa;font-weight:800}.hero h1{font-size:38px;letter-spacing:-.06em;margin:6px 0}.hero p{color:#bbb;font-size:12px;max-width:560px}.cart-btn{border:0;border-radius:12px;padding:13px 17px;font-weight:800;cursor:pointer}.tools{display:flex;gap:10px;margin:18px 0}.search{flex:1;border:1px solid #ddd5ca;border-radius:12px;padding:13px;background:#fff}.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:13px}.product{background:#fff;border:1px solid #e5dfd5;border-radius:17px;padding:13px;overflow:hidden}.product-image{height:170px;border-radius:12px;background:#eeeae2;display:flex;align-items:center;justify-content:center;overflow:hidden}.product-image img{width:100%;height:100%;object-fit:cover}.product h3{font-size:14px;margin:13px 0 6px}.price{font-weight:900;font-size:17px}.muted{font-size:10px;color:#888}.add{margin-top:11px;width:100%;border:0;border-radius:10px;padding:11px;background:#171717;color:#fff;font-weight:800;cursor:pointer}.drawer{position:fixed;right:0;top:0;height:100%;width:min(420px,100%);background:#fff;box-shadow:-20px 0 50px #0002;transform:translateX(100%);transition:.25s;z-index:5;padding:20px;overflow:auto}.drawer.open{transform:none}.drawer-head{display:flex;justify-content:space-between;align-items:center}.close{border:0;background:#eee;border-radius:9px;padding:8px}.cart-item{display:flex;justify-content:space-between;gap:10px;border-bottom:1px solid #eee;padding:12px 0;font-size:12px}.qty button{border:1px solid #ddd;background:#fff;border-radius:6px}.total{font-size:21px;font-weight:900;margin:18px 0}.form input,.form textarea{width:100%;padding:11px;margin:5px 0 8px;border:1px solid #ddd5ca;border-radius:9px}.checkout{width:100%;padding:13px;border:0;border-radius:11px;background:#171717;color:#fff;font-weight:900}.empty{padding:30px;text-align:center;color:#888}.toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#171717;color:#fff;padding:11px 16px;border-radius:10px;display:none;z-index:10;font-size:11px}@media(max-width:900px){.grid{grid-template-columns:repeat(3,1fr)}}@media(max-width:650px){.grid{grid-template-columns:repeat(2,1fr)}.hero{display:block}.hero h1{font-size:30px}}@media(max-width:430px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<main class="wrap">
<section class="hero">
<div><span class="eyebrow">ONLINE STORE</span><h1><?=htmlspecialchars($business['name'])?></h1><p><?=htmlspecialchars($business['description'] ?? 'Order directly from this business via WhatsApp.')?></p></div>
<button class="cart-btn" onclick="toggleCart()">Cart <span id="cartCount">0</span></button>
</section>
<div class="tools"><input id="search" class="search" placeholder="Search products..." autocomplete="off"></div>
<section id="products" class="grid"></section>
</main>

<aside id="drawer" class="drawer">
<div class="drawer-head"><h2>Your cart</h2><button class="close" onclick="toggleCart()">✕</button></div>
<div id="cartItems"></div>
<div class="total" id="cartTotal">R0.00</div>
<form class="form" id="checkoutForm">
<input name="name" placeholder="Your name" required>
<input name="phone" placeholder="WhatsApp number" required>
<textarea name="note" rows="3" placeholder="Order note (optional)"></textarea>
<button class="checkout">Continue to WhatsApp</button>
</form>
</aside>
<div id="toast" class="toast"></div>

<script>
const BUSINESS_ID=<?=json_encode($businessId)?>;
const BUSINESS_NAME=<?=json_encode($business['name'])?>;
const WHATSAPP=<?=json_encode($business['whatsapp'] ?? $business['phone'] ?? '')?>;
const PRODUCTS=<?=json_encode($products)?>;
const SESSION_KEY=localStorage.getItem('ws_session') || ('s_'+Date.now()+'_'+Math.random().toString(36).slice(2));
localStorage.setItem('ws_session',SESSION_KEY);
let cart=JSON.parse(localStorage.getItem('cart_'+BUSINESS_ID)||'[]');

const money=n=>new Intl.NumberFormat('en-ZA',{style:'currency',currency:'ZAR'}).format(Number(n||0));
const esc=s=>String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
function toast(t){const e=document.querySelector('#toast');e.textContent=t;e.style.display='block';setTimeout(()=>e.style.display='none',1800)}
function save(){localStorage.setItem('cart_'+BUSINESS_ID,JSON.stringify(cart));renderCart()}
function renderProducts(){
 const q=document.querySelector('#search').value.toLowerCase();
 const list=PRODUCTS.filter(p=>(p.name||'').toLowerCase().includes(q));
 document.querySelector('#products').innerHTML=list.length?list.map(p=>`
 <article class="product">
 <div class="product-image">${p.image?`<img src="${esc(p.image)}" alt="">`:'<span class="muted">No image</span>'}</div>
 <h3>${esc(p.name)}</h3><div class="price">${money(p.price)}</div>
 <div class="muted">${esc(p.description||'')}</div>
 <button class="add" onclick="add(${Number(p.id)})">Add to cart</button>
 </article>`).join(''):'<div class="empty">No products found.</div>';
}
function add(id){
 const p=PRODUCTS.find(x=>Number(x.id)===id); if(!p)return;
 const item=cart.find(x=>Number(x.id)===id);
 if(item)item.qty++;
 else cart.push({id:Number(p.id),name:p.name,price:Number(p.price),qty:1});
 save();toast('Added to cart'); track('add_to_cart',id);
}
function change(id,delta){
 const i=cart.findIndex(x=>x.id===id);if(i<0)return;
 cart[i].qty+=delta;if(cart[i].qty<=0)cart.splice(i,1);save();
}
function renderCart(){
 document.querySelector('#cartCount').textContent=cart.reduce((a,x)=>a+x.qty,0);
 document.querySelector('#cartItems').innerHTML=cart.length?cart.map(x=>`
 <div class="cart-item"><div><b>${esc(x.name)}</b><div>${money(x.price)} × ${x.qty}</div></div>
 <div class="qty"><button onclick="change(${x.id},-1)">−</button> ${x.qty} <button onclick="change(${x.id},1)">+</button></div></div>`).join(''):'<div class="empty">Your cart is empty.</div>';
 document.querySelector('#cartTotal').textContent=money(cart.reduce((a,x)=>a+x.price*x.qty,0));
}
function toggleCart(){document.querySelector('#drawer').classList.toggle('open')}
async function track(type,productId=null){
 try{await fetch('../api/analytics-event.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({business_id:BUSINESS_ID,event_type:type,session_key:SESSION_KEY,product_id:productId})})}catch(e){}
}
document.querySelector('#search').addEventListener('input',renderProducts);
document.querySelector('#checkoutForm').addEventListener('submit',async e=>{
 e.preventDefault(); if(!cart.length){toast('Your cart is empty');return}
 const f=new FormData(e.target);
 const payload={business_id:BUSINESS_ID,session_key:SESSION_KEY,name:f.get('name'),phone:f.get('phone'),note:f.get('note'),items:cart};
 const r=await fetch('../api/storefront-order.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
 const d=await r.json();
 if(!d.success){toast(d.message||'Could not create order');return}
 cart=[];save();
 const url='https://wa.me/'+String(WHATSAPP).replace(/\D/g,'')+'?text='+encodeURIComponent(d.whatsapp_message);
 track('whatsapp_click');
 window.open(url,'_blank');
});
renderProducts();renderCart();track('storefront_view');
</script>
</body></html>
