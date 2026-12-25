<?php
use Shuchkin\SimpleXLSXGen;
if (!isset($forecast, $columns)) exit;
require_once __DIR__ . '/../vendor/autoload.php';
header('Cache-Control: private, no-store');
$file = 'ElectroDeals-forecast-' . date('Y-m-d');
function browser_export(string $bytes): void
{
    header('Content-Type: application/json');
    echo json_encode(['data' => base64_encode($bytes)], JSON_THROW_ON_ERROR);
    exit;
}
if ($_GET['export'] === 'xlsx') {
    $sheet = [$columns];
    foreach ($forecast as $row) {
        $row[0] = SimpleXLSXGen::raw($row[0]);
        $sheet[] = $row;
    }
    $book = SimpleXLSXGen::fromArray($sheet, 'Sales forecast');
    $book->addSheet([
        ['As of', date('Y-m-d')],
        ['Source', 'Gross delivered product sales, including demo data, before refunds, excluding shipping'],
        ['Method', '30-day moving average including today, multiplied by 7'],
        ['ABC', 'Ranked by sales value. Starting cumulative shares below 80% = A, below 95% = B, remainder or zero = C.']
    ], 'Method');
    if (isset($_GET['browser'])) browser_export((string)$book);
    $book->downloadAs($file . '.xlsx');
    exit;
}
if ($_GET['export'] !== 'pdf') {
    http_response_code(400);
    exit;
}
ob_start();
?>
<!doctype html><meta charset="utf-8">
<style>
body{font:10px "DejaVu Sans";color:#27354a}
h1{color:#ae4800} table{width:100%;border-collapse:collapse}
th,td{padding:6px;text-align:right;border-bottom:1px solid #ddd}
th{background:#a74200;color:white}td:first-child,th:first-child{text-align:left;width:30%}
tr{page-break-inside:avoid}
</style>
<h1>ElectroDeals | Sales forecast &amp; ABC inventory</h1>
<p><?= date('d M Y') ?> &middot; 30-day daily average including today, projected over 7 days. Gross delivered product sales including demo data, before refunds and excluding shipping.</p>
<p>A covers the first 80% of sales, B the next 15%, C the rest and zero sales. Products stay in their starting group.</p>
<?php
require __DIR__ . '/forecast_table.php';
$html = ob_get_clean();
$pdf = new Dompdf\Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4', 'landscape');
$pdf->render();
if (isset($_GET['browser'])) browser_export($pdf->output());
$pdf->stream($file . '.pdf');
