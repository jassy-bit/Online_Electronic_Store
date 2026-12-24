<?php
$discountRows = inventory_discount_suggestions($inventory);
?>
<section class="report-box section-gap" id="discounts">
    <h3>Automated discount recommendations</h3>
    <p>Products listed for at least 30 days with 10 or more units in stock are suggested for 15% off after zero sales, 10% after one or two sales, and 5% after three to five sales. Suggestions use delivered units from the last 30 calendar days. Review the proposed price before applying it.</p>
    <?php if ($discountMessage): ?>
        <p class="report-notice <?= report_e($discountMessage[0]) ?>" role="status"><?= report_e($discountMessage[1]) ?></p>
    <?php endif; ?>
    <?php if ($discountRows): ?>
        <div class="table-wrapper">
            <table class="report-table">
                <thead><tr><th>Product</th><th>Stock</th><th>Units sold</th><th>Current discount</th><th>Suggested discount</th><th>Suggested price</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($discountRows as $product): ?>
                        <?php $suggested = $product['suggested_discount']; ?>
                        <tr>
                            <th scope="row"><?= report_e($product['name']) ?></th>
                            <td><?= (int)$product['stock'] ?></td>
                            <td><?= (int)$product['units'] ?></td>
                            <td><?= (float)$product['discount_percentage'] ?>%</td>
                            <td><?= $suggested ?>%</td>
                            <td class="amount">Rs. <?= number_format(unit_price(['price' => $product['price'], 'discount_percentage' => $suggested]), 2) ?></td>
                            <td>
                                <form method="post" action="reports.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="apply_discount">
                                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                    <input type="hidden" name="expected_discount" value="<?= $suggested ?>">
                                    <button class="report-action" type="submit">Apply <?= $suggested ?>%</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>No products currently qualify for a new discount.</p>
    <?php endif; ?>
</section>

<section class="report-box section-gap" id="customer-purchases">
    <h3>Customer purchase analysis</h3>
    <p>Lifetime totals from delivered orders. A repeat buyer has two or more delivered orders.</p>
    <dl class="report-metrics">
        <div><dt>Customers who purchased</dt><dd><?= number_format($customers['buyers']) ?></dd></div>
        <div><dt>Repeat buyers</dt><dd><?= number_format($customers['repeat']) ?></dd></div>
        <div><dt>Repeat purchase rate</dt><dd><?= number_format($customers['repeat_rate'], 1) ?>%</dd></div>
        <div><dt>Average order value</dt><dd>Rs. <?= number_format($customers['average_order'], 2) ?></dd></div>
    </dl>
    <?php if ($customers['customers']): ?>
        <div class="table-wrapper">
            <table class="report-table">
                <caption>Top 10 customers by total spend</caption>
                <thead><tr><th>Customer</th><th>Delivered orders</th><th>Total spend</th><th>Last order placed</th><th>Purchase history</th></tr></thead>
                <tbody>
                    <?php foreach ($customers['customers'] as $buyer): ?>
                        <tr>
                            <th scope="row"><a href="customers.php?view=<?= (int)$buyer['id'] ?>"><?= report_e($buyer['name']) ?></a></th>
                            <td><?= (int)$buyer['orders'] ?></td>
                            <td class="amount">Rs. <?= number_format((float)$buyer['spend'], 2) ?></td>
                            <td><?= date('d M Y', strtotime($buyer['last_order'])) ?></td>
                            <td><?= (int)$buyer['orders'] > 1 ? 'Repeat buyer' : 'One purchase' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>Delivered orders will appear here after customers complete a purchase.</p>
    <?php endif; ?>
</section>
