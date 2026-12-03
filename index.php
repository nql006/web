<?php
require __DIR__ . '/config.php';
$q   = trim($_GET['q'] ?? '');
$cat = $_GET['cat'] ?? '';
if (!isset(CATEGORIES[$cat])) $cat = '';

$all = visible_products(); // [HẸN GIỜ] chỉ lấy sản phẩm đã đến giờ đăng
$counts = array_fill_keys(array_keys(CATEGORIES), 0);
foreach ($all as $p) $counts[$p['cat']]++;
$total = count($all);

$products = array_filter($all, function ($p) use ($q, $cat) {
    if ($cat !== '' && $p['cat'] !== $cat) return false;
    if ($q !== '' && stripos($p['name'] . ' ' . $p['desc'], $q) === false) return false;
    return true;
});

head($cat ? cat_name($cat) : '', $cat);
?>
<section class="hero">
  <h1><?= e(SITE_NAME) ?></h1>
  <p><?= e(SITE_DESC) ?></p>
  <form method="get" class="search" role="search">
    <?php if ($cat): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    <input name="q" value="<?= e($q) ?>" placeholder="Tìm source code..." aria-label="Tìm source code">
    <button type="submit">Tìm</button>
  </form>
</section>

<?php if (!$products): ?>
  <div class="empty">
    <p><?= $q !== '' ? 'Không có kết quả cho "<strong>' . e($q) . '</strong>".' : 'Chưa có sản phẩm trong mục này.' ?></p>
    <a class="btn ghost" href="index.php">Xem tất cả sản phẩm</a>
  </div>
<?php else: ?>
<div class="grid">
<?php foreach ($products as $p):
    $img = $p['images'][0] ?? null; $n = count($p['images']); ?>
  <a class="card" href="product.php?id=<?= e($p['id']) ?>" style="--c:<?= e(cat_color($p['cat'])) ?>">
    <div class="win">
      <div class="chrome"><span class="dots"><i></i><i></i><i></i></span><span class="tag"><?= e(cat_name($p['cat'])) ?></span></div>
      <div class="thumb">
        <?php if ($img): ?><img src="uploads/<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php else: ?><span>Chưa có ảnh</span><?php endif; ?>
        <?php if ($p['pin']): ?><b class="pin"><svg width="11" height="11" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3l7 7-3 1-3.5 3.5.5 4.5-2 2-4-4-5.5 5.5-1-1L8.5 14l-4-4 2-2 4.5.5L14.5 5z" fill="currentColor"/></svg>Ghim</b><?php endif; ?>
        <?php if ($n > 1): ?><b class="count"><?= $n ?> ảnh</b><?php endif; ?>
      </div>
    </div>
    <div class="info">
      <h3><?= e($p['name']) ?></h3>
      <div class="price<?= (int)$p['price'] === 0 ? ' free' : '' ?>"><?= money($p['price']) ?></div>
    </div>
  </a>
<?php endforeach; ?>
</div>
<?php endif; foot(); ?>