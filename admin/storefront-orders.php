<?php
require_once __DIR__ . '/../config/db.php';
$businessId=(int)($_GET['business_id']??0);
if(!$businessId){http_response_code(422);exit('business_id required');}
$stmt=$pdo->prepare("SELECT * FROM storefront_orders WHERE business_id=? ORDER BY created_at DESC LIMIT 100");
$stmt->execute([$businessId]);$orders=$stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Storefront Orders</title>
<style>body{font-family:Arial;background:#f5f3ee;margin:0}.wrap{max-width:1000px;margin:auto;padding:24px}.box{background:#fff;border:1px solid #e4ddd3;border-radius:15px;padding:15px;margin:10px 0}.top{display:flex;justify-content:space-between;gap:12px}.ref{font-weight:900}.status{font-size:10px;text-transform:uppercase;padding:5px 8px;border-radius:99px;background:#eee}.meta{font-size:11px;color:#777;line-height:1.7}</style></head><body><main class="wrap"><h1>Storefront Orders</h1>
<?php foreach($orders as $o): ?><article class="box"><div class="top"><span class="ref"><?=htmlspecialchars($o['order_reference'])?></span><span class="status"><?=htmlspecialchars($o['status'])?></span></div><div class="meta"><?=htmlspecialchars($o['customer_name'])?> · <?=htmlspecialchars($o['customer_phone'])?> · <?=htmlspecialchars($o['created_at'])?><br>Total: <b>R<?=number_format((float)$o['total'],2)?></b></div></article><?php endforeach; if(!$orders): ?><p>No orders yet.</p><?php endif; ?></main></body></html>
