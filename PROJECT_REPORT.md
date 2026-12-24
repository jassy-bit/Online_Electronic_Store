# ElectroDeals project report

## Problem and scope

ElectroDeals provides one catalogue for electronics suppliers. Customers can find and buy products, suppliers can manage their own listings, and administrators can approve suppliers and process orders. The project uses order history to rank product recommendations, review sales, identify inventory needs and suggest discounts. It also summarizes customer purchases and estimates daily revenue with linear regression. PHP and MariaDB handle the application. HTML, CSS and browser JavaScript handle the interface.

## Design and operation

- **Customer** searches or filters the catalogue, checks a product, updates the cart, and enters delivery details. The server calculates the discounted unit price and adds a flat shipping fee of Rs. 200. A customer can only view their own orders.
- **Supplier** registers, waits for an administrator to approve the account, then manages their own products and stock. Products can be deactivated so that old order lines remain readable.
- **Administrator** maintains catalogue and account records, reviews orders, and uses sales and stock reports. A cash order marked delivered is treated as paid. A cash order cancelled before shipping returns reserved units once.
- **Database** connects users, supplier profiles, categories, products, cart rows, orders and line items. Line-item unit prices are saved at purchase and MariaDB computes each subtotal. Prepared statements bind user input, passwords are hashed, changes use session-based form tokens, and the server checks role and ownership.

## Algorithms

### Checkout and inventory update

1. Read the signed-in customer's cart and validate the delivery form.
2. Open a database transaction and lock the cart products. Calculate the total again using current prices.
3. Create a pending order. For each line, verify stock through a conditional update, reserve the requested units and save the unit price.
4. Clear the customer's cart and commit. If any required operation fails, roll back the order and stock changes.
5. On a cash cancellation, lock the order, restore the reserved units, and change the order status in one transaction. Repeating a cancellation leaves the stock as it was after the first cancellation.

### Product recommendations

For the product being viewed, count delivered orders that also contained each other product. Rank in-stock matches by that count and fill unused positions with in-stock products in the same category. Within a purchase-count tie, products with at least three approved ratings can trade places according to their average rating. Products with fewer ratings retain their positions. A signed-in customer's homepage ranks categories by units in their delivered orders. It shows products from those categories that the customer has yet to buy and excludes products already shown elsewhere on the homepage.

### Verified purchase reviews

A customer can submit a rating and comment from the details of a delivered order. The server checks that the order belongs to that customer and contains the product. Each customer can submit one review per product. Reviews wait for approval before they appear on the product page or influence recommendation rankings.

The system labels 1–2 stars as negative, 3 as neutral, and 4–5 as positive. These labels describe the star rating. It calculates the public average by adding the points from all approved ratings and dividing by their count.

### Inventory reorder decision

For each active product, sum the quantities on delivered orders placed in the last 30 calendar dates, including today. Divide the sum by 30 to estimate daily demand. Multiply the estimate by a seven-day supplier lead time, round up to the next whole unit, and add two spare units. The administrator sees **Reorder** when positive stock is at or below that point. A product with zero available units shows **Out of stock**. With available stock and zero recent sales, the report shows **No recent sales** and suppresses the numerical threshold.

| Recent units | Stock | Units per day | Reorder point | Suggested action |
|---:|---:|---:|---:|---|
| 10 | 4 | 0.33 | 5 | Reorder |
| 10 | 8 | 0.33 | 5 | Stock sufficient |
| 0 | 4 | 0.00 | ? | No recent sales |
| 0 | 0 | 0.00 | ? | Out of stock |

When the stock is at or below the reorder point, the report suggests enough units to reach about 14 days of demand plus the two-unit buffer, with a minimum suggestion of one unit. The seven-day lead time, two-unit buffer and 30-day lookback are demo assumptions. The average includes dates with zero observed sales. Delivered sales are a proxy for demand, so stockouts and unfulfilled orders can hide unmet demand. Seasonality, promotions, supplier delays and random demand variation can affect the recommendation. Set aside later periods and compare forecasts with observed sales if enough records become available.

### Revenue and product ranking

The reports count delivered orders as completed sales and group them by order placement date. Order revenue includes shipping. Product revenue uses item subtotals, so it does not assign shipping charges to products. Top products are ranked by delivered unit count. Native HTML meters show monthly revenue without a charting library.

### Discount and customer purchase analysis

A product is eligible for a suggested discount after 30 days in the catalogue if it has at least 10 units in stock and a positive base price. Sales of zero, one to two, and three to five units in the last 30 calendar days produce suggestions of 15%, 10%, and 5%, respectively. The administrator reviews the proposed price and chooses whether to apply it. There is no supplier cost field, so these percentages are inventory rules and do not estimate profit.

Customer analysis groups delivered orders by customer and calculates order count, total spending and the date of their latest order. Repeat purchase rate is customers with two or more delivered orders divided by all customers with a delivered order. Average order value is total delivered revenue divided by the number of delivered orders.

### Linear regression

The report plots daily delivered-order revenue by placement date from the most recent September 14 through today in Nepal time. It fits complete days starting with the first day with delivered sales, including zero-revenue days after that point. The slope is the sum of paired deviations divided by the sum of squared day-index deviations. The intercept is mean revenue minus the slope times the mean day index. The model starts after three completed days with delivered sales. It evaluates the line at tomorrow's index and uses zero as the minimum forecast. The chart and table show today's actual revenue as of report time. R-squared describes how closely the line fits the historical data. [NIST least squares handbook](https://www.itl.nist.gov/div898/handbook/pmd/section4/pmd431.htm)

## Coursework sales dataset

The administrator dashboard uses 12 simulated delivered cash-on-delivery orders for its coursework demonstration. Four were assigned to each month from September through November 2026. The orders use existing catalog products and four fictitious customer profiles. Their numbers run from `ED-DEMO-26-01` to `ED-DEMO-26-12`, and the order list marks them as simulated.

| Month | Delivered demo orders | Merchandise (NPR) | Revenue with delivery (NPR) |
| --- | ---: | ---: | ---: |
| September 2026 | 4 | 115,999.00 | 116,799.00 |
| October 2026 | 4 | 175,997.00 | 176,797.00 |
| November 2026 | 4 | 221,498.00 | 222,298.00 |
| Total | 12 | 513,494.00 | 515,894.00 |

Each record has one order line and one matching `sales` row linked by `sales.order_id`. The order carries a fixed NPR 200 delivery fee. The monthly table and its CSV compute totals from delivered order records, while the category display uses the merchandise subtotals. Month-over-month change is shown only for consecutive complete months with positive prior revenue.

The seed command records historical examples without changing current stock. The dashboard separates these examples from store checkouts using the order source filter. The table shows the sample imported into this installation. A fresh installation with the smaller catalog can use different products and prices. The sample demonstrates the calculations and reporting flow. Its size and assumed purchase history limit conclusions about future demand.

## Literature review

1. **Hyndman and Athanasopoulos (2021), Forecasting: Principles and Practice, third edition.** The authors present the historical average as a baseline forecasting method and describe evaluating forecasts against observations outside the training sample. ElectroDeals uses a recent daily average because its inputs and arithmetic can be checked by a student during a demonstration. [The forecaster's toolbox](https://otexts.com/fpp3/toolbox.html)
2. **Hadley and Whitin (1963), Analysis of Inventory Systems.** Their treatment relates inventory policies to lead-time demand and stock availability. The project applies the same basic relationship by estimating expected sales during replenishment and adding a fixed buffer. The buffer is a demonstration setting and does not come from a service-level calculation. [Analysis of Inventory Systems](https://books.google.com/books/about/Analysis_of_inventory_systems.html?id=TZk8AAAAIAAJ)
3. **Croston (1972), Forecasting and Stock Control for Intermittent Demands.** Croston addressed situations with gaps between orders by estimating demand sizes and the intervals between demands. This matters for electronics that sell infrequently, where one large order can move a short average substantially. The report highlights zero-sales products for manual review. [Journal article](https://doi.org/10.1057/jors.1972.50)
4. **Syntetos and Boylan (2005), The Accuracy of Intermittent Demand Estimates.** The authors evaluated methods for sporadic demand and presented a bias-adjusted approach related to Croston's method. The study supports comparing forecasting methods on actual catalogue data before adopting a more sophisticated rule. [International Journal of Forecasting record](https://ideas.repec.org/a/eee/intfor/v21y2005i2p303-314.html)
5. **Teunter, Syntetos and Babai (2011), Intermittent Demand: Linking Forecasting to Inventory Obsolescence.** Their approach updates demand probability when an item has a period with no demand. That distinction is relevant to electronics that may become obsolete. ElectroDeals displays ?No recent sales? as a review signal and leaves procurement decisions to the administrator. [University of Groningen publication record](https://research.rug.nl/en/publications/intermittent-demand-linking-forecasting-to-inventory-obsolescence/)
6. **DeLone and McLean (2003), The DeLone and McLean Model of Information Systems Success: A Ten-Year Update.** Their model treats information quality and system quality as distinct parts of evaluating a system. For this project, information quality includes clear metric definitions and traceable rows. System quality includes whether customers, suppliers, and administrators can complete their assigned workflows. [Journal of Management Information Systems](https://doi.org/10.1080/07421222.2003.11045748)

## Verification checklist

| Scenario | Expected outcome |
|---|---|
| Fresh SQL import | The schema and sample catalogue load in MariaDB |
| Discounted order | Catalogue, cart, checkout and saved unit price agree |
| Out-of-stock purchase | Stock cannot go below zero, and the order transaction rolls back |
| Cash delivery | The administrator can progress the order and delivered sales appear in reports |
| Repeated cancellation | Stock is returned exactly once |
| Role and ownership checks | Customers cannot access admin pages or see another customer's order. Suppliers cannot change stock owned by another supplier |
| Report with little data | The sales chart shows an empty state, and inventory displays zero-sales guidance |
