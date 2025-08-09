<h1><?= htmlspecialchars($products['name']) ?></h1>
<p><strong>Description:</strong> <?= htmlspecialchars($products['description']) ?></p>
<p><strong>Price:</strong> $<?= htmlspecialchars($products['price']) ?></p>

<h2>Variant Details</h2>
<p><strong>SKU:</strong> <?= htmlspecialchars($variant['sku']) ?></p>
<p><strong>Color:</strong> <?= htmlspecialchars($variant['color_name']) ?></p>
<p><strong>Size:</strong> <?= htmlspecialchars($variant['size_name']) ?></p>
<p><strong>Quantity:</strong> <?= htmlspecialchars($variant['quantity']) ?></p>
<p><strong>Price:</strong> $<?= htmlspecialchars($variant['price']) ?></p>

<a href="/" class="btn btn-secondary">Back to List</a>


