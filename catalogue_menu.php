<?php

require_once __DIR__ . '/store_categories.php';

function catalogue_menu(PDO $pdo): array
{
    // Only category links are cached. Prices, stock and cart data stay live.
    $cached = $_SESSION['catalogue_menu'] ?? null;
    if ($cached && $cached['expires'] > time()) return $cached['items'];

    $rows = $pdo->query("
        SELECT c.name AS category, p.name, p.brand, p.description
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
        WHERE c.status = 'active'
        ORDER BY c.name, p.brand, p.name
    ")->fetchAll();

    $catalogue = [];
    foreach ($rows as $row) {
        $catalogue[$row['category']] ??= [];
        if ($row['name'] !== null) {
            $catalogue[$row['category']][] = $row;
        }
    }

    // Keep the storefront order for familiar categories and include new categories.
    $categoryOrder = array_unique(array_merge(array_keys(STORE_CATEGORY_IMAGES), array_keys($catalogue)));
    $laptopFamilies = [
        'ACER' => ['Aspire', 'Nitro', 'Predator', 'Swift'],
        'APPLE' => ['MacBook Air', 'MacBook Pro'],
        'ASUS' => ['ZenBook', 'VivoBook', 'ROG Strix', 'ROG Zephyrus', 'TUF'],
        'DELL' => ['Inspiron', 'XPS', 'Latitude', 'Alienware'],
        'HP' => ['Spectre', 'Pavilion', 'Envy', 'Victus', 'OMEN'],
        'LENOVO' => ['IdeaPad', 'ThinkPad', 'ThinkBook', 'Yoga', 'Legion', 'LOQ'],
        'MICROSOFT' => ['Surface Laptop', 'Surface Pro'],
        'MSI' => ['Cyborg', 'Katana', 'Stealth'],
    ];

    $categoryTopics = [
        'Gaming' => [
            'Gaming Laptops' => 'laptop',
            'PlayStation Consoles' => 'PlayStation',
            'Xbox Consoles' => 'Xbox',
            'Nintendo Consoles' => 'Nintendo',
        ],
        'Home Appliances' => [
            'Kitchen Appliances' => 'kitchen',
            'Air Fryers' => 'air fryer',
            'Electric Kettles' => 'kettle',
            'Blenders' => 'blender',
        ],
        'Peripherals' => [
            'Keyboards & Mice' => 'keyboard',
            'Webcams' => 'webcam',
            'Monitors' => 'monitor',
            'Printers' => 'printer',
        ],
        'Smart Home' => [
            'Smart Speakers' => 'speaker',
            'Security Cameras' => 'camera',
            'Smart Plugs' => 'smart plug',
        ],
    ];

    $navigation = [];
    foreach ($categoryOrder as $category) {
        if (!array_key_exists($category, $catalogue)) {
            continue;
        }

        $products = $catalogue[$category];
        $children = [];
        if ($category === 'Accessories') {
            $accessoryGroups = [
                'Computer Accessories' => [
                    'Peripherals',
                    ['Keyboards & Mice' => 'keyboard', 'Webcams' => 'webcam', 'Hubs & Adapters' => 'hub'],
                ],
                'Mobile Accessories' => [
                    'Accessories',
                    ['Mobile Chargers' => 'charg', 'Mobile Cables' => 'cable', 'Power Banks' => 'power bank', 'Phone Cases' => 'phone case'],
                ],
            ];
            foreach ($accessoryGroups as $label => [$targetCategory, $topics]) {
                $targetProducts = $catalogue[$targetCategory] ?? [];
                $links = catalogue_topic_links($targetProducts, $topics, ['category' => $targetCategory]);
                if ($links) {
                    $children[] = ['label' => $label, 'query' => ['category' => $targetCategory], 'children' => $links];
                }
            }
        } elseif (isset($categoryTopics[$category])) {
            $children = catalogue_topic_links($products, $categoryTopics[$category], ['category' => $category]);
        } else {
            $brands = [];
            foreach ($products as $product) {
                $brand = trim((string)$product['brand']);
                if ($brand !== '') {
                    $brands[$brand][] = $product;
                }
            }
            foreach ($brands as $brand => $brandProducts) {
                $query = ['category' => $category, 'brand' => $brand];
                $families = $category === 'Laptops' ? ($laptopFamilies[strtoupper($brand)] ?? []) : [];
                $links = catalogue_topic_links($brandProducts, array_combine($families, $families), $query);
                $children[] = ['label' => $brand, 'query' => $query, 'children' => $links];
            }
        }

        $navigation[] = ['label' => $category, 'query' => ['category' => $category], 'children' => $children];
    }

    $_SESSION['catalogue_menu'] = ['expires' => time() + 60, 'items' => $navigation];
    return $navigation;
}

function catalogue_topic_links(array $products, array $topics, array $query): array
{
    $links = [];
    foreach ($topics as $label => $search) {
        foreach ($products as $product) {
            $text = $product['name'] . ' ' . ($product['description'] ?? '');
            if (stripos($text, $search) !== false) {
                $links[] = ['label' => $label, 'query' => $query + ['search' => $search], 'children' => []];
                break;
            }
        }
    }
    return $links;
}

function render_catalogue_menu_item(array $item, bool $topLevel = true): void
{
    $label = htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8');
    $url = 'products.php?' . htmlspecialchars(http_build_query($item['query']), ENT_QUOTES, 'UTF-8');
    $children = $item['children'];
    $hasGroups = (bool)array_filter($children, static fn(array $child) => !empty($child['children']));
    $columnCount = $hasGroups ? min(5, count($children)) : (count($children) >= 5 ? 2 : 1);
    $menuClass = $topLevel ? 'ed-menu-root' : 'ed-menu-group';
    ?>
    <li class="ed-menu-item">
        <?php if ($children): ?>
            <details class="ed-menu-disclosure <?= $menuClass ?>">
                <summary><?= $label ?></summary>
                <ul class="ed-submenu" <?= $topLevel ? 'style="--ed-columns: ' . $columnCount . '"' : '' ?>>
                    <li class="ed-menu-item ed-menu-overview">
                        <a class="ed-menu-view-all" href="<?= $url ?>">
                            <?php if ($topLevel): ?>
                                View all <?= $label ?>
                            <?php else: ?>
                                <span class="ed-menu-mobile-label">View all <?= $label ?></span>
                                <span class="ed-menu-column-label"><?= $label ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php foreach ($children as $child) { render_catalogue_menu_item($child, false); } ?>
                </ul>
            </details>
        <?php else: ?>
            <a href="<?= $url ?>"><?= $label ?></a>
        <?php endif; ?>
    </li>
    <?php
}
