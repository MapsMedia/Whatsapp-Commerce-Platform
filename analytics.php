<?php
require_once __DIR__ . '/config/subscriptions.php';
$businessId=(int)($_GET['business_id']??0);
if(!$businessId){http_response_code(422);exit('business_id required');}
$plan=business_plan_limits($businessId);
if(empty($plan['analytics_enabled'])){ ?>
<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Analytics Locked</title>
<style>body{font-family:Arial;background:#f6f3ed;margin:0}.wrap{max-width:620px;margin:80px auto;padding:24px}.box{background:#171717;color:#fff;border-radius:20px;padding:32px}button{border:0;border-radius:10px;padding:12px 16px;font-weight:700}</style></head>
<body><main class="wrap"><div class="box"><small>PRO FEATURE</small><h1>Store Analytics</h1><p>Analytics are available on Pro and Premium plans. Upgrade your plan to unlock traffic, sales and product insights.</p><button onclick="location.href='plan.php?business_id=<?=urlencode($businessId)?>'">View plans</button></div></main></body></html>
<?php exit; } ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Store Analytics</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f6f3ed;color:#171717;font-family:Arial,sans-serif}.wrap{max-width:1100px;margin:0 auto;padding:28px 18px}.top{display:flex;justify-content:space-between;align-items:end;gap:20px;margin-bottom:20px}.eyebrow{font-size:9px;letter-spacing:.14em;color:#888;font-weight:800}.top h1{margin:5px 0;font-size:34px;letter-spacing:-.05em}.muted{font-size:11px;color:#777}.select{border:1px solid #ddd6cb;border-radius:10px;padding:10px;background:#fff}.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.stat,.panel{background:#fff;border:1px solid #e5e0d7;border-radius:16px}.stat{padding:18px}.stat span{font-size:10px;color:#888}.stat strong{display:block;font-size:25px;margin-top:8px;letter-spacing:-.04em}.panel{margin-top:12px;padding:18px}.panel h2{font-size:16px;margin:0 0 14px}.chart{height:220px;display:flex;align-items:end;gap:6px;border-bottom:1px solid #ddd;padding:10px 0}.bar{flex:1;min-width:5px;background:#171717;border-radius:4px 4px 0 0}.legend{font-size:9px;color:#888;margin-top:8px}.products{width:100%;border-collapse:collapse;font-size:11px}.products th,.products td{text-align:left;padding:10px;border-bottom:1px solid #eee}.products th{font-size:9px;color:#888;text-transform:uppercase}@media(max-width:800px){.grid{grid-template-columns:1fr 1fr}.top{align-items:start;flex-direction:column}}@media(max-width:480px){.grid{grid-template-columns:1fr}}
</style></head><body><main class="wrap">
<header class="top"><div><span class="eyebrow">STORE PERFORMANCE</span><h1>Analytics</h1><p class="muted">Traffic, orders and product performance.</p></div><select id="days" class="select"><option value="7">Last 7 days</option><option value="30" selected>Last 30 days</option><option value="90">Last 90 days</option></select></header>
<section class="grid">
<div class="stat"><span>Storefront views</span><strong id="views">—</strong></div>
<div class="stat"><span>Unique visitors</span><strong id="visitors">—</strong></div>
<div class="stat"><span>Orders</span><strong id="orders">—</strong></div>
<div class="stat"><span>Revenue</span><strong id="revenue">—</strong></div>
</section>
<section class="grid" style="margin-top:12px">
<div class="stat"><span>Products sold</span><strong id="sold">—</strong></div>
<div class="stat"><span>Average order</span><strong id="avg">—</strong></div>
<div class="stat"><span>WhatsApp clicks</span><strong id="wa">—</strong></div>
<div class="stat"><span>Add to cart</span><strong id="cart">—</strong></div>
</section>
<section class="panel"><h2>Store traffic</h2><div class="chart" id="chart"></div><div class="legend">Daily storefront views</div></section>
<section class="panel"><h2>Top products</h2><table class="products"><thead><tr><th>Product</th><th>Units sold</th><th>Sales value</th></tr></thead><tbody id="products"></tbody></table></section>
</main>
<script>
const businessId=<?=json_encode($businessId)?>;
const money=n=>new Intl.NumberFormat('en-ZA',{style:'currency',currency:'ZAR'}).format(Number(n||0));
const esc=s=>String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
async function load(){
 const days=document.querySelector('#days').value;
 const r=await fetch(`api/analytics.php?business_id=${encodeURIComponent(businessId)}&days=${days}`);
 const d=await r.json();
 if(!d.success){alert(d.message||'Analytics unavailable');return}
 document.querySelector('#views').textContent=d.traffic.storefront_views.toLocaleString();
 document.querySelector('#visitors').textContent=d.traffic.unique_visitors.toLocaleString();
 document.querySelector('#orders').textContent=d.sales.orders.toLocaleString();
 document.querySelector('#revenue').textContent=money(d.sales.revenue);
 document.querySelector('#sold').textContent=d.sales.products_sold.toLocaleString();
 document.querySelector('#avg').textContent=money(d.sales.average_order);
 document.querySelector('#wa').textContent=d.traffic.whatsapp_clicks.toLocaleString();
 document.querySelector('#cart').textContent=d.traffic.add_to_cart.toLocaleString();
 const series=d.series||[], max=Math.max(1,...series.map(x=>Number(x.views||0)));
 document.querySelector('#chart').innerHTML=series.length?series.map(x=>`<div class="bar" title="${esc(x.metric_date)}: ${esc(x.views)} views" style="height:${Math.max(3,Number(x.views||0)/max*100)}%"></div>`).join(''):'<span class="muted">No traffic data yet.</span>';
 document.querySelector('#products').innerHTML=(d.top_products||[]).length?d.top_products.map(p=>`<tr><td>${esc(p.name)}</td><td>${Number(p.units_sold).toLocaleString()}</td><td>${money(p.sales_value)}</td></tr>`).join(''):'<tr><td colspan="3">No product sales yet.</td></tr>';
}
document.querySelector('#days').addEventListener('change',load);load();
</script></body></html>
