<?php
require __DIR__ . '/config.php';
$id = $_GET['id'] ?? '';
$p = null;
foreach (load_products() as $x) if ($x['id'] === $id && is_published($x)) { $p = $x; break; } // [HẸN GIỜ]
if (!$p) {
    http_response_code(404);
    head('Không tìm thấy');
    echo '<div class="empty"><p>Sản phẩm không tồn tại.</p><a class="btn ghost" href="index.php">Về trang chủ</a></div>';
    foot();
    exit;
}
head($p['name'], $p['cat']);
$imgs = $p['images'];
?>
<a class="back" href="index.php?cat=<?= e($p['cat']) ?>">
  <svg width="14" height="14" viewBox="0 0 12 12" aria-hidden="true"><path d="M7.5 2.5 4 6l3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
  <?= e(cat_name($p['cat'])) ?>
</a>

<div class="detail" style="--c:<?= e(cat_color($p['cat'])) ?>">

  <!-- Cột trái: Gallery -->
  <div class="gallery" id="gallery">
    <div class="win">
      <div class="chrome">
        <span class="dots"><i></i><i></i><i></i></span>
        <span class="tag"><?= e(cat_name($p['cat'])) ?></span>
      </div>
      <?php if ($imgs): ?>
      <button type="button" class="stage" id="stage" aria-label="Phóng to ảnh">
        <span class="bg" id="stageBg" style="background-image:url('uploads/<?= e($imgs[0]) ?>')"></span>
        <img id="main" src="uploads/<?= e($imgs[0]) ?>" alt="<?= e($p['name']) ?>">
        <span class="zoom">
          <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          Xem lớn
        </span>
      </button>
      <?php else: ?>
      <div class="stage empty-stage"><span>Chưa có ảnh</span></div>
      <?php endif; ?>
    </div>
    <?php if (count($imgs) > 1): ?>
    <div class="strip" id="strip">
      <?php foreach ($imgs as $k => $i): ?>
        <button type="button" class="st<?= $k === 0 ? ' on' : '' ?>" data-src="uploads/<?= e($i) ?>" aria-label="Ảnh <?= $k + 1 ?>">
          <img src="uploads/<?= e($i) ?>" alt="" loading="lazy">
        </button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Cột phải: Thông tin -->
  <div class="meta">
    <span class="pill"><i></i><?= e(cat_name($p['cat'])) ?></span>
    <h1><?= e($p['name']) ?></h1>

    <div class="price-row">
      <div class="price big<?= (int)$p['price'] === 0 ? ' free' : '' ?>"><?= money($p['price']) ?></div>
    </div>

    <?php if (trim($p['desc'])): ?>
    <?php
        $desc_full  = $p['desc'];
        // Cắt tại xuống dòng đầu tiên (\n), phần sau đưa vào popup
        $newline    = mb_strpos($desc_full, "\n");
        if ($newline !== false) {
            $desc_short = rtrim(mb_substr($desc_full, 0, $newline));
            $is_long    = true;
        } else {
            $desc_short = $desc_full;
            $is_long    = false;
        }
    ?>
    <div class="desc">
      <div class="desc-text"><?= nl2br(e($desc_short)) ?><?= $is_long ? '…' : '' ?></div>
      <?php if ($is_long): ?>
        <button type="button" class="desc-toggle" id="descToggle"
          data-title="<?= e($p['name']) ?>"
          data-full="<?= e($desc_full) ?>">
          Xem thêm
          <svg width="13" height="13" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="buy">
      <?php if ((int)$p['price'] === 0): ?>
        <?php if (!empty($p['download_url'])): ?>
          <a class="btn btn-dl" target="_blank" rel="noopener" href="<?= e($p['download_url']) ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Tải xuống
          </a>
        <?php endif; ?>
      <?php else: ?>
        <a class="btn" target="_blank" rel="noopener" href="https://zalo.me/<?= e(ZALO) ?>">Liên hệ đặt hàng</a>
      <?php endif; ?>
    </div>
  </div>

</div>
<?php foot(); ?>