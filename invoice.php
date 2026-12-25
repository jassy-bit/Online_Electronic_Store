<?php
if (!isset($order, $items, $itemSubtotal)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/vendor/autoload.php';
ob_start();
?>
<!doctype html><html><head><meta charset="utf-8"><style>
body{font:11px "DejaVu Sans";color:#203652;margin:26px}
h1{color:#164ba1;font-size:25px}table{width:100%;border-collapse:collapse;margin-top:28px}
th,td{padding:10px 6px;text-align:right;border-bottom:1px solid #dde5ef}
th{background:#164ba1;color:white}th:first-child,td:first-child{text-align:left;width:48%}
tr{page-break-inside:avoid}h2{text-align:right}
</style></head><body>
<h1>ElectroDeals</h1>
<h3>Invoice #<?= e($order['order_number']) ?></h3>
<p>Ordered <?= e($order['created_at']) ?> | Paid via <?= $order['payment_method']==='cod' ? 'cash on delivery' : e($order['payment_method']) ?></p>
<p><?= e($order['shipping_name']) ?><br><?= e($order['shipping_address']) ?></p>
<table><thead><tr><th>Product</th><th>Qty</th><th>Unit (Rs.)</th><th>Amount (Rs.)</th></tr></thead><tbody>
<?php foreach ($items as $line): ?>
<tr><td><?= e($line['product_name'] ?? ('Product #'.$line['product_id'])) ?></td>
<td><?= (int)$line['quantity'] ?></td><td><?= number_format($line['price'],2) ?></td><td><?= number_format($line['subtotal'],2) ?></td></tr>
<?php endforeach; ?>
<tr><td colspan="3">Shipping and adjustments</td><td><?= number_format($order['total_amount']-$itemSubtotal,2) ?></td></tr>
</tbody></table>
<h2>Total paid &nbsp; Rs. <?= number_format($order['total_amount'],2) ?></h2>
</body></html>
<?php
$html = ob_get_clean();
$pdf = new Dompdf\Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
header('Cache-Control: private, no-store');
if (($_GET['invoice'] ?? '') === 'browser') {
    header('Content-Type: application/json');
    echo json_encode(['pdf' => base64_encode($pdf->output())], JSON_THROW_ON_ERROR);
    exit;
}
$pdf->stream('ElectroDeals-' . (int)$orderId . '.pdf');
