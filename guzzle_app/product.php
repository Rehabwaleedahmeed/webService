<?php
require __DIR__ . "/vendor/autoload.php";

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

function fetch_json(Client $client, string $path): array
{
    try {
        $response = $client->get($path);
        $data = json_decode($response->getBody()->getContents(), true);
        if (!is_array($data)) {
            return [null, "Invalid JSON response"];
        }
        return [$data, null];
    } catch (GuzzleException $e) {
        return [null, $e->getMessage()];
    }
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    $error = "Missing or invalid product id.";
    $product = null;
} else {
    $client = new Client([
        "base_uri" => "https://dummyjson.com/",
        "timeout" => 10.0,
    ]);
    [$product, $error] = fetch_json($client, "products/{$id}");
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product Details - Guzzle</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <header class="hero hero--compact">
        <div class="hero__inner">
            <p class="hero__eyebrow">Guzzle Product Detail</p>
            <h1>Product Details</h1>
            <p class="hero__lead"><a class="link" href="index.php">Back to catalog</a></p>
        </div>
    </header>

    <main class="page">
        <?php if ($error): ?>
            <section class="alert">
                <h2>Unable to load product</h2>
                <p><?php echo htmlspecialchars($error); ?></p>
            </section>
        <?php else: ?>
            <?php
                $title = htmlspecialchars($product["title"] ?? "");
                $description = htmlspecialchars($product["description"] ?? "");
                $price = htmlspecialchars((string)($product["price"] ?? ""));
                $discount = htmlspecialchars((string)($product["discountPercentage"] ?? ""));
                $rating = htmlspecialchars((string)($product["rating"] ?? ""));
                $stock = htmlspecialchars((string)($product["stock"] ?? ""));
                $brand = htmlspecialchars($product["brand"] ?? "");
                $category = htmlspecialchars($product["category"] ?? "");
                $image = htmlspecialchars($product["thumbnail"] ?? "");
            ?>
            <section class="detail">
                <div class="detail__image">
                    <img src="<?php echo $image; ?>" alt="<?php echo $title; ?>">
                </div>
                <div class="detail__content">
                    <h2><?php echo $title; ?></h2>
                    <p class="detail__desc"><?php echo $description; ?></p>
                    <div class="detail__grid">
                        <div><span>Price</span><strong>$<?php echo $price; ?></strong></div>
                        <div><span>Discount</span><strong><?php echo $discount; ?>%</strong></div>
                        <div><span>Rating</span><strong><?php echo $rating; ?></strong></div>
                        <div><span>Stock</span><strong><?php echo $stock; ?></strong></div>
                        <div><span>Brand</span><strong><?php echo $brand; ?></strong></div>
                        <div><span>Category</span><strong><?php echo $category; ?></strong></div>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
