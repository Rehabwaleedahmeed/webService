<?php
function fetch_json(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_FAILONERROR => true,
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return [null, $error];
    }

    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status >= 400) {
        return [null, "HTTP $status"];    
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return [null, "Invalid JSON response"];    
    }

    return [$data, null];
}

[$payload, $error] = fetch_json("https://dummyjson.com/products");
$products = $payload["products"] ?? [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product Catalog - cURL</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <header class="hero">
        <div class="hero__inner">
            <p class="hero__eyebrow">cURL API Catalog</p>
            <h1>Product Catalog Dashboard</h1>
            <p class="hero__lead">Browse the latest items and click for full details.</p>
        </div>
    </header>

    <main class="page">
        <?php if ($error): ?>
            <section class="alert">
                <h2>Unable to load products</h2>
                <p><?php echo htmlspecialchars($error); ?></p>
            </section>
        <?php else: ?>
            <section class="grid">
                <?php foreach ($products as $product): ?>
                    <?php
                        $id = (int)($product["id"] ?? 0);
                        $title = htmlspecialchars($product["title"] ?? "");
                        $description = htmlspecialchars($product["description"] ?? "");
                        $price = htmlspecialchars((string)($product["price"] ?? ""));
                        $rating = htmlspecialchars((string)($product["rating"] ?? ""));
                        $image = htmlspecialchars($product["thumbnail"] ?? "");
                    ?>
                    <article class="card">
                        <a class="card__image" href="product.php?id=<?php echo $id; ?>">
                            <img src="<?php echo $image; ?>" alt="<?php echo $title; ?>">
                        </a>
                        <div class="card__body">
                            <h2 class="card__title">
                                <a href="product.php?id=<?php echo $id; ?>"><?php echo $title; ?></a>
                            </h2>
                            <p class="card__desc"><?php echo $description; ?></p>
                            <div class="card__meta">
                                <span class="badge">$<?php echo $price; ?></span>
                                <span class="meta">Rating: <?php echo $rating; ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
