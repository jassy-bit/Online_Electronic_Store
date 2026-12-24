# ElectroDeals: An Intelligent Online Electronics Shopping System with Product Recommendation, Sales Analytics, and Inventory Management

## Shopping and administration

- **Deals** lists available discounted products, starting with the largest percentage reduction. Customers can combine the discount filter with category, brand and price filters.
- **Recommended for you** ranks categories by delivered units purchased, then by the number of distinct products viewed over the past 30 days. Previously purchased items and products already shown on the home page are excluded.
- **Admin → Inventory** accepts newly received quantities. Use **Needs attention** to find stockouts and products at the reorder point. The product edit page remains available for stock corrections.
- **Admin → Discounts** changes a product's discount for future purchases. Enter zero to end a promotion.
- **Admin → Recommendations** previews related products for a selected item. **Admin → Sales trends** compares two seven-day periods and shows daily delivered revenue from the most recent September 14 through today in Nepal time.

Under **Admin → Orders**, confirm an incoming order before moving it to processing and shipping. Record cash collection at delivery. Delivered, paid orders appear in sales, and customers can rate and review their purchases from **My Orders**.

ElectroDeals is a PHP and MariaDB electronics marketplace for a local XAMPP demo. The storefront, role management, checkout, and reporting use local PHP, SQL, CSS, and JavaScript. The cash-on-delivery workflow requires no payment account or internet service.

## Run in XAMPP

1. Keep the folder at `C:\xampp\htdocs\online_electronic_store`. In the XAMPP Control Panel, start **Apache** and **MySQL**.
2. Open [phpMyAdmin](http://localhost/phpmyadmin/). For a fresh install, create a database named `online_electronic_store`, select it, then import `online_electronic_store.sql`. The import includes sample products, stock, and illustrative product photos. Suppliers can upload the actual photo on the product form.
3. For an existing installation, export a backup in phpMyAdmin. With your database selected, import `upgrade_database.sql` instead of the fresh SQL dump.
4. Open [ElectroDeals](http://localhost/online_electronic_store/). Choose **Sign in** and **Create Account**. Register as a customer to shop, or as a supplier to request approval.
5. To create an administrator if you need one, open PowerShell in the project folder and run the following command with your own email address. The script prints a generated password for that account. You can then sign in through the normal page.

```powershell
& C:\xampp\php\php.exe .\create_admin.php your-email@example.com
```

The default connection uses XAMPP's local database configuration. If you use a different database or account, set `STORE_DB_HOST`, `STORE_DB_NAME`, `STORE_DB_USER`, and `STORE_DB_PASSWORD` in the PHP process environment. If Apache uses a different port, use that port in the browser URLs.

## Demonstrate the marketplace

### Coursework sales sample

The optional coursework import creates **12 historical cash-on-delivery orders** dated September through November 2026. **Admin → Sales Overview** starts at the most recent September 14. Use the date range and **Order source** filters to choose which orders to display.

In phpMyAdmin, open the `online_electronic_store` database. The sample orders are numbered `ED-DEMO-26-01` through `ED-DEMO-26-12`. Each has one matching `order_items` line and one `sales` row linked by `sales.order_id`. The `sales.sale_amount` is the merchandise subtotal. The dashboard's delivered revenue also includes the NPR 200 delivery fee per order.

To add the sample after a fresh setup, run this command from the project folder. Running it again does not duplicate the records. The import records historical examples without changing existing orders or stock balances. A fresh database with the smaller catalog uses its available demo products and prices, so its sample revenue amounts can differ.

```powershell
& C:\xampp\php\php.exe .\seed_demo_sales.php
```

```sql
SELECT o.order_number, o.created_at, p.name, s.quantity,
       s.sale_amount AS merchandise_npr, o.total_amount AS with_delivery_npr
FROM sales s
JOIN orders o ON o.id = s.order_id
JOIN products p ON p.id = s.product_id
WHERE o.order_number LIKE 'ED-DEMO-26-%'
ORDER BY o.created_at;
```

For 10 simulated orders dated October 1 through December 13, 2026, run `php seed_demo_sales.php --october-history`. The orders use codes `ED-DEMO-26-13` through `ED-DEMO-26-22`. Select **All orders** in Sales Overview to include them in the reports.

### Role walkthrough

| Role | What to demonstrate |
|---|---|
| Customer | Search or filter the catalogue, add a product to the cart, change its quantity, select cash on delivery, and open the order under **My Orders**. |
| Administrator | Approve the supplier under **Pending Suppliers**. Under **Orders**, move the cash order through **Processing**, **Shipped**, and **Delivered**. Set **Cancelled** on a separate order before shipping and check that stock returns. |
| Supplier | Sign in after approval. Add and edit an item, update stock, then deactivate it from **Products**. A deactivated product can be reactivated through its edit screen. |
| Administrator | Open **Reports** after delivering the order. Check the monthly sales, top products, and inventory reorder table. Use **Sales** for a delivered-order report by date. |

For a repeatable reorder demonstration, deliver an order containing 10 units of a test product, then set the available stock to 4. The report should show 10 units sold, a 0.33 daily average, a reorder point of 5, and the action **Reorder**.

## Payment options

Checkout offers **Cash on delivery** by default. Set the Apache environment value `STORE_ESEWA_SANDBOX=1` and restart Apache to enable **eSewa (Test)**. `STORE_BASE_URL` can override the callback URL prefix when Apache uses a different host or port. Existing pending eSewa orders can be retried from their order details.

## Demonstrate the analytics

| Feature | Demo steps |
|---|---|
| Smart recommendations | Place a cash order with two different products and mark it delivered. Open either product to see the other under **Recommended products**. Sign in as the buyer to see **Recommended for you** when there are eligible items from the buyer's past categories. |
| Verified purchase reviews | Sign in as the buyer and choose **Write a review** on a delivered order card in **My Orders**. After approval in **Admin → Reviews**, check the product page for the review and its rating. |
| Sales analysis | Open **Reports** for monthly sales, top products, order statuses, and the customer and inventory sections. Open **Sales** to choose a date range. |
| Smart inventory | Check **Inventory** for recent sold units, estimated demand, the reorder point and how many units to order. Suppliers can see reorder suggestions for their own products under **Stock Management**. |
| Discount recommendations | Open **Discounts** for computed suggestions. Use **Apply** to save a reviewed discount, or edit **Discount (%)** in Products to change it later. |
| Customer purchase analysis | Deliver two orders from the same customer. **Customer purchases** will include them in the repeat-buyer count. View the customer profile for their order count, spending and most recent completed order date. |
| Linear regression | The **Sales trends** section plots calendar-day revenue and shows a next-day estimate once at least three completed days have delivered sales. Today's revenue appears on the chart as it comes in. |

## Review sentiment

Admin → Reviews displays an English lexicon score independent of star ratings.
After importing the SQL dump or changing the dictionary in `reviews.php`, run
`php rescore_reviews.php` from the project directory to refresh existing labels and scores.
New reviews are scored automatically. The analyzer sums weighted terms, reverses
nearby negated terms and boosts emphasis by 1.5×. The displayed score is the sum.
“Excellent and amazing” scores +4 (positive), “bad and poor” scores −3 (negative),
and “average” scores 0 (neutral).
Zero means balanced or unrecognized language. The score is not a confidence percentage.
Sarcasm, unsupported languages and complex sentences can be misclassified.

## Read the code

| File | Purpose |
|---|---|
| `products.php` and `products_details.php` | Catalogue, filters, product details, and cart forms |
| `shop_functions.php` | Shared discount calculation, cart queries and totals |
| `checkout.php` | Validates shipping, saves the order and reserves stock in one transaction |
| `admin/orders.php` | Updates order status, records cash collection at delivery and releases cancelled stock |
| `inventory_analytics.php` | Counts recent delivered units and calculates reorder points for the admin and supplier screens |
| `recommendations.php` | Ranks bought-together products and recommends unpurchased products from the customer?s past categories |
| `admin/reports.php` | Displays sales, inventory, discount and customer recommendations |
| `admin/purchase_analysis.php` | Calculates buyer counts, repeat purchase rate and average order value |
| `admin/sales_trend.php` | Fits the daily revenue model and estimates tomorrow's revenue |
| `PROJECT_REPORT.md` | Design, operation, algorithm steps and literature review |
