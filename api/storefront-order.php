<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$data=json_decode(file_get_contents('php://input'),true) ?: [];
$businessId=(int)($data['business_id']??0);
$name=trim((string)($data['name']??''));
$phone=trim((string)($data['phone']??''));
$note=trim((string)($data['note']??''));
$items=$data['items']??[];

if(!$businessId || !$name || !$phone || !is_array($items) || !$items){
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'Please provide your name, WhatsApp number and at least one product.']);
    exit;
}

$stmt=$pdo->prepare("SELECT * FROM businesses WHERE id=? AND status='active' LIMIT 1");
$stmt->execute([$businessId]);
$business=$stmt->fetch(PDO::FETCH_ASSOC);
if(!$business){http_response_code(404);echo json_encode(['success'=>false,'message'=>'Store unavailable.']);exit;}

$ids=array_values(array_unique(array_map(fn($x)=>(int)($x['id']??0),$items)));
$ids=array_filter($ids);
if(!$ids){http_response_code(422);echo json_encode(['success'=>false,'message'=>'Invalid cart.']);exit;}

$place=implode(',',array_fill(0,count($ids),'?'));
$stmt=$pdo->prepare("SELECT id,name,price FROM products WHERE business_id=? AND id IN ($place)");
$stmt->execute(array_merge([$businessId],$ids));
$products=$stmt->fetchAll(PDO::FETCH_ASSOC);
$map=[];
foreach($products as $p)$map[(int)$p['id']=$p;

$clean=[];$subtotal=0;
foreach($items as $item){
    $id=(int)($item['id']??0);$qty=max(1,min(99,(int)($item['qty']??1)));
    if(!isset($map[$id]))continue;
    $p=$map[$id];$line=$qty*(float)$p['price'];$subtotal+=$line;
    $clean[]=['id'=>$id,'name'=>$p['name'],'qty'=>$qty,'price'=>(float)$p['price'],'line'=>$line];
}
if(!$clean){http_response_code(422);echo json_encode(['success'=>false,'message'=>'No valid products remain in the cart.']);exit;}

$ref='WS-'.date('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)),0,8));

$pdo->beginTransaction();
try{
    $stmt=$pdo->prepare("INSERT INTO storefront_orders
        (business_id,order_reference,customer_name,customer_phone,customer_note,subtotal,total,channel,status)
        VALUES (?,?,?,?,?,?,?,'whatsapp','pending')");
    $stmt->execute([$businessId,$ref,$name,$phone,$note,$subtotal,$subtotal]);

    $orderId=(int)$pdo->lastInsertId();
    $ins=$pdo->prepare("INSERT INTO storefront_order_items
        (storefront_order_id,product_id,product_name,quantity,unit_price,line_total)
        VALUES (?,?,?,?,?,?)");
    foreach($clean as $x)$ins->execute([$orderId,$x['id'],$x['name'],$x['qty'],$x['price'],$x['line']]);

    $pdo->commit();
}catch(Throwable $e){
    $pdo->rollBack();http_response_code(500);echo json_encode(['success'=>false,'message'=>'Could not create order.']);exit;
}

$lines=[];
foreach($clean as $x)$lines[]=$x['name'].' × '.$x['qty'].' — R'.number_format($x['line'],2);
$msg="Hello {$business['name']}!%0A%0AI would like to place order {$ref}.%0A%0A".implode("%0A",$lines)."%0A%0ATotal: R".number_format($subtotal,2)."%0A%0ACustomer: {$name}%0AWhatsApp: {$phone}".($note?"%0ANote: {$note}":'');

echo json_encode(['success'=>true,'order_id'=>$orderId,'order_reference'=>$ref,'whatsapp_message'=>$msg]);
