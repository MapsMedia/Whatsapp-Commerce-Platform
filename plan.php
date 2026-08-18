<?php
require_once __DIR__ . '/config/subscriptions.php';

$businessId = (int)($_GET['business_id'] ?? 0);
if (!$businessId) { http_response_code(422); exit('business_id required'); }
$sub = ensure_business_subscription($businessId);
$plan = business_plan_limits($businessId);
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Your Plan</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f6f3ed;color:#171717;font-family:Arial,sans-serif}.wrap{max-width:900px;margin:40px auto;padding:20px}.hero,.card{background:#fff;border:1px solid #e5e0d7;border-radius:18px;padding:24px;box-shadow:0 15px 45px rgba(0,0,0,.06)}.hero h1{font-size:32px;letter-spacing:-.05em;margin:6px 0}.muted{color:#777;font-size:12px}.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:15px}.card h2{font-size:19px}.price{font-size:28px;font-weight:900}.card ul{padding-left:17px;color:#666;font-size:11px;line-height:1.9}.current{outline:3px solid #d8ef63}.badge{display:inline-block;background:#171717;color:#fff;padding:5px 8px;border-radius:99px;font-size:9px;font-weight:900}.lock{margin-top:20px;background:#171717;color:#fff;border-radius:15px;padding:18px}.lock strong{display:block;margin-bottom:7px}@media(max-width:700px){.cards{grid-template-columns:1fr}}
</style></head><body><main class="wrap">
<section class="hero"><span class="badge">CURRENT PLAN</span><h1><?=htmlspecialchars($sub['plan_name'] ?? 'Free')?></h1><p class="muted"><?=htmlspecialchars($sub['description'] ?? '')?></p></section>
<section class="cards">
<?php
$stmt = $pdo->query("SELECT * FROM subscription_plans WHERE active=1 ORDER BY monthly_price ASC");
while($p=$stmt->fetch(PDO::FETCH_ASSOC)):
?>
<article class="card <?=($p['plan_key']==($sub['plan_key']??'')?'current':'')?>">
<span class="badge"><?=htmlspecialchars($p['name'])?></span>
<h2><?=htmlspecialchars($p['name'])?></h2>
<div class="price">R<?=number_format((float)$p['monthly_price'],2)?><small>/mo</small></div>
<ul>
<li><?=is_null($p['max_products'])?'Unlimited':(int)$p['max_products']?> products</li>
<li><?=is_null($p['max_categories'])?'Unlimited':(int)$p['max_categories']?> categories</li>
<li><?=!empty($p['analytics_enabled'])?'Analytics included':'Basic analytics'?></li>
<li><?=!empty($p['custom_branding_enabled'])?'Custom branding':'Standard branding'?></li>
<li><?=!empty($p['advanced_store_builder_enabled'])?'Advanced builder':'Basic builder'?></li>
</ul>
</article>
<?php endwhile; ?>
</section>
<div class="lock"><strong>Upgrade flow ready — payments are not connected yet.</strong><span class="muted">This version only displays and enforces entitlements. A later payment integration can activate the same subscription records automatically.</span></div>
</main></body></html>
