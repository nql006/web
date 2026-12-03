<?php
require __DIR__ . '/config.php';

// ============================================================
// AUTH: hoàn toàn dựa trên cookie ký HMAC, không dùng session
// Session vẫn start để tương thích nhưng không phụ thuộc vào nó
// ============================================================
@session_start();

$msg = '';

// --- Bí mật nội bộ (derive từ ADMIN_PASS để đổi pass là vô hiệu cookie cũ) ---
function _secret(): string {
    return hash_hmac('sha256', 'nql_admin_v2', ADMIN_PASS);
}

// --- CSRF: cookie + double-submit pattern, không cần server-side storage ---
define('CSRF_COOKIE', 'adm_csrf');

function csrf_init(): string {
    $token = $_COOKIE[CSRF_COOKIE] ?? '';
    if (strlen($token) !== 32) {
        $token = bin2hex(random_bytes(16));
        setcookie(CSRF_COOKIE, $token, [
            'expires'  => 0,
            'path'     => '/',
            'httponly' => false,   // JS không cần đọc, nhưng cần so sánh với hidden field
            'samesite' => 'Strict',
        ]);
    }
    return $token;
}

function check_csrf(): void {
    $submitted = $_POST['csrf'] ?? '';
    $cookie    = $_COOKIE[CSRF_COOKIE] ?? '';
    if (empty($submitted) || empty($cookie) || !hash_equals($cookie, $submitted)) {
        http_response_code(403);
        exit('Phiên làm việc hết hạn. <a href="admin.php">Thử lại</a>');
    }
}

$csrf = csrf_init();

// --- Trust cookie: xác thực đăng nhập không cần session ---
define('TRUST_COOKIE', 'adm_trust');
define('TRUST_DAYS',   30);

function get_client_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return 'unknown';
}

function trust_set(string $ip): void {
    $exp     = time() + TRUST_DAYS * 86400;
    $payload = $ip . '|' . $exp;
    $sig     = hash_hmac('sha256', $payload, _secret());
    $cookie  = base64_encode($payload . '|' . $sig);
    setcookie(TRUST_COOKIE, $cookie, [
        'expires'  => $exp,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

function trust_check(string $ip): bool {
    $raw = $_COOKIE[TRUST_COOKIE] ?? '';
    if (!$raw) return false;
    $parts = explode('|', base64_decode($raw));
    if (count($parts) !== 3) return false;
    [$stored_ip, $exp, $sig] = $parts;
    if ((int)$exp < time()) return false;
    if ($stored_ip !== $ip) return false;
    $expected = hash_hmac('sha256', $stored_ip . '|' . $exp, _secret());
    return hash_equals($expected, $sig);
}

function trust_revoke(): void {
    setcookie(TRUST_COOKIE, '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
    setcookie(CSRF_COOKIE,  '', ['expires' => 1, 'path' => '/', 'samesite' => 'Strict']);
}

$client_ip = get_client_ip();
$is_admin  = trust_check($client_ip);

// ---- Đăng xuất ----
if (isset($_GET['logout'])) {
    trust_revoke();
    @session_destroy();
    header('Location: admin.php');
    exit;
}

// ---- Đăng nhập ----
if (isset($_POST['login'])) {
    check_csrf();
    if (hash_equals(ADMIN_USER, $_POST['user'] ?? '') && hash_equals(ADMIN_PASS, $_POST['pass'] ?? '')) {
        trust_set($client_ip);
        header('Location: admin.php');
        exit;
    }
    $msg = 'Sai tài khoản hoặc mật khẩu';
    sleep(1);
}

// ---- Kiểm tra quyền ----
if (!$is_admin) {
    head('Đăng nhập');
    ?>
    <form method="post" class="box narrow">
      <h2>Đăng nhập admin</h2>
      <?php if ($msg): ?><p class="err"><?= e($msg) ?></p><?php endif; ?>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <label>Tài khoản<input name="user" required autofocus></label>
      <label>Mật khẩu<input type="password" name="pass" required></label>
      <button class="btn" name="login" value="1">Đăng nhập</button>
    </form>
    <?php foot(); exit;
}

// Gia hạn trust cookie mỗi lần truy cập
trust_set($client_ip);

// ---- Upload ảnh ----
function save_images($files) {
    $saved = [];
    if (empty($files['name'][0])) return $saved;
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($files['name'] as $i => $_) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($files['size'][$i] > 5 * 1024 * 1024) continue;
        $mime = $finfo->file($files['tmp_name'][$i]);
        if (!isset($allowed[$mime])) continue;
        $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        if (move_uploaded_file($files['tmp_name'][$i], UPLOAD_DIR . $name)) $saved[] = $name;
    }
    return $saved;
}

function resort(array $list) {
    foreach (array_values($list) as $i => $p) $list[$i]['sort'] = $i;
    return $list;
}

// ---- Ghim / bỏ ghim ----
if (isset($_POST['toggle_pin'])) {
    check_csrf();
    $products = load_products();
    foreach ($products as &$p) if ($p['id'] === ($_POST['id'] ?? '')) $p['pin'] = !$p['pin'];
    unset($p);
    save_products($products);
    header('Location: admin.php?ok=1'); exit;
}

// ---- Đổi thứ tự: nút lên/xuống ----
if (isset($_POST['move'])) {
    check_csrf();
    $list = sorted_products();
    $dir = $_POST['move'] === 'up' ? -1 : 1;
    foreach ($list as $i => $p) if ($p['id'] === ($_POST['id'] ?? '')) {
        $j = $i + $dir;
        if (isset($list[$j]) && $list[$j]['pin'] === $p['pin']) {
            [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
        }
        break;
    }
    save_products(resort($list));
    header('Location: admin.php?ok=1'); exit;
}

// ---- Đổi thứ tự: kéo thả (AJAX) ----
if (isset($_POST['reorder'])) {
    check_csrf();
    $ids = array_filter(explode(',', $_POST['ids'] ?? ''));
    $byId = [];
    foreach (load_products() as $p) $byId[$p['id']] = $p;
    $list = [];
    foreach ($ids as $id) if (isset($byId[$id])) { $list[] = $byId[$id]; unset($byId[$id]); }
    foreach ($byId as $p) $list[] = $p;
    save_products(resort($list));
    header('Content-Type: application/json'); echo '{"ok":true}'; exit;
}

// ---- Thêm / sửa ----
$edit = null;
if (isset($_POST['save'])) {
    check_csrf();
    $products = load_products();
    $id  = $_POST['id'] ?? '';
    $cat = $_POST['cat'] ?? '';
    $data = [
        'name'         => trim($_POST['name'] ?? ''),
        'price'        => max(0, (int)preg_replace('/\D/', '', $_POST['price'] ?? '0')),
        'desc'         => trim($_POST['desc'] ?? ''),
        'cat'          => isset(CATEGORIES[$cat]) ? $cat : 'web',
        'pin'          => !empty($_POST['pin']),
        'download_url' => trim($_POST['download_url'] ?? ''),
        'publish_at'   => strtotime($_POST['publish_at'] ?? '') ?: 0, // [HẸN GIỜ]
    ];
    if ($data['name'] === '') {
        $msg = 'Tên sản phẩm không được trống';
    } else {
        $new   = save_images($_FILES['images'] ?? []);
        $order = isset($_POST['order_sent']) ? (array)($_POST['order'] ?? []) : null;

        $build = function (array $old) use ($new, $order) {
            if ($order === null) return array_merge($old, $new);
            $final = []; $ni = 0;
            foreach ($order as $t) {
                if ($t === 'n') { if (isset($new[$ni])) $final[] = $new[$ni++]; }
                elseif (strncmp($t, 'e:', 2) === 0) {
                    $f = substr($t, 2);
                    if (in_array($f, $old, true) && !in_array($f, $final, true)) $final[] = $f;
                }
            }
            while (isset($new[$ni])) $final[] = $new[$ni++];
            return $final;
        };

        if ($id) {
            foreach ($products as &$p) if ($p['id'] === $id) {
                $final = $build($p['images'] ?? []);
                foreach (array_diff($p['images'] ?? [], $final) as $f) @unlink(UPLOAD_DIR . basename($f));
                $p = array_merge($p, $data, ['images' => $final]);
            }
            unset($p);
        } else {
            $min = $products ? min(array_column($products, 'sort')) : 1;
            $products[] = ['id' => bin2hex(random_bytes(5)), 'images' => $build([]), 'time' => time(), 'sort' => $min - 1] + $data;
        }
        save_products($products);
        header('Location: admin.php?ok=1'); exit;
    }
}

// ---- Xóa ----
if (isset($_POST['delete'])) {
    check_csrf();
    $products = load_products();
    foreach ($products as $k => $p) if ($p['id'] === $_POST['id']) {
        foreach ($p['images'] ?? [] as $f) @unlink(UPLOAD_DIR . basename($f));
        unset($products[$k]);
    }
    save_products($products);
    header('Location: admin.php?ok=1'); exit;
}

// ---- Giao diện ----
$products = sorted_products();
if (!empty($_GET['edit'])) foreach ($products as $p) if ($p['id'] === $_GET['edit']) $edit = $p;
$f = $edit ?? ['name' => '', 'price' => '', 'desc' => '', 'cat' => 'web', 'pin' => false, 'images' => [], 'download_url' => '', 'publish_at' => 0]; // [HẸN GIỜ]

head('Quản trị');
?>
<div class="bar"><h2>Quản trị sản phẩm</h2><a href="?logout=1">Đăng xuất</a></div>
<?php if (isset($_GET['ok'])): ?><p class="ok">Đã lưu thành công.</p><?php endif; ?>
<?php if ($msg): ?><p class="err"><?= e($msg) ?></p><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="box" id="pform">
  <h3><?= $edit ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?></h3>
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
  <label>Tên source<input name="name" required value="<?= e($f['name']) ?>"></label>
  <div class="row2">
    <label>Danh mục
      <select name="cat">
        <?php foreach (CATEGORIES as $k => $c): ?><option value="<?= e($k) ?>"<?= $f['cat'] === $k ? ' selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Giá (VNĐ, để 0 là miễn phí)<input name="price" inputmode="numeric" value="<?= e($f['price']) ?>" id="priceInput"></label>
  </div>
  <div id="downloadField">
    <label>Link download (chỉ dùng khi miễn phí)
      <input name="download_url" type="url" placeholder="https://drive.google.com/..." value="<?= e($f['download_url'] ?? '') ?>">
    </label>
    <p class="hint">Điền link để hiện nút "Tải xuống" thay vì nút Zalo. Để trống nếu không có link.</p>
  </div>
  <label>Mô tả<textarea name="desc" rows="6"><?= e($f['desc']) ?></textarea></label>

  <div class="field">
    <span class="lbl">Ảnh sản phẩm</span>
    <p class="hint">Chọn nhiều ảnh (tối đa 5MB/ảnh). Ảnh đầu tiên là ảnh bìa hiển thị ngoài trang chủ. Kéo ảnh hoặc dùng nút mũi tên để đổi thứ tự.</p>
    <ul class="imgs" id="imgs" data-existing="<?= e(json_encode($f['images'])) ?>"></ul>
    <label class="drop" id="drop">
      <input type="file" id="pick" accept="image/*" multiple hidden>
      <span>Bấm để chọn ảnh hoặc kéo ảnh vào đây</span>
    </label>
    <input type="file" name="images[]" id="fileout" multiple hidden>
    <noscript><input type="file" name="images[]" accept="image/*" multiple></noscript>
  </div>

  <!-- [HẸN GIỜ] -->
  <label>Hẹn giờ đăng (để trống = đăng ngay)
    <input type="datetime-local" name="publish_at" value="<?= $f['publish_at'] ? date('Y-m-d\TH:i', $f['publish_at']) : '' ?>">
  </label>

  <label class="chk"><input type="checkbox" name="pin" value="1"<?= $f['pin'] ? ' checked' : '' ?>> Ghim lên đầu trang</label>
  <button class="btn" name="save" value="1"><?= $edit ? 'Cập nhật' : 'Đăng sản phẩm' ?></button>
  <?php if ($edit): ?><a href="admin.php" class="btn ghost">Hủy</a><?php endif; ?>
</form>

<div class="listhead">
  <h3>Danh sách sản phẩm</h3>
  <p class="hint">Kéo biểu tượng ⠿ để đổi thứ tự (chỉ trong cùng nhóm ghim). Sản phẩm ghim luôn hiển thị trước.</p>
</div>
<div class="tablewrap">
<table class="list" id="plist" data-csrf="<?= e($csrf) ?>">
  <tr><th></th><th>Ảnh</th><th>Tên</th><th>Giá</th><th></th></tr>
  <?php foreach ($products as $p): ?>
  <tr data-id="<?= e($p['id']) ?>" data-pin="<?= $p['pin'] ? 1 : 0 ?>" draggable="false">
    <td class="grip" title="Kéo để đổi thứ tự">⠿</td>
    <td><?php if (!empty($p['images'][0])): ?><img class="mini" src="uploads/<?= e($p['images'][0]) ?>" alt=""><?php endif; ?></td>
    <td>
      <a href="product.php?id=<?= e($p['id']) ?>" target="_blank"><?= e($p['name']) ?></a>
      <div class="rowtags"><span class="pill sm" style="--c:<?= e(cat_color($p['cat'])) ?>"><i></i><?= e(cat_name($p['cat'])) ?></span><?php if ($p['pin']): ?><span class="pinned">Đã ghim</span><?php endif; ?><?php if ($p['publish_at'] > time()): ?><span class="pinned">Hẹn: <?= date('d/m/Y H:i', $p['publish_at']) ?></span><?php endif; ?></div>
    </td>
    <td><?= money($p['price']) ?></td>
    <td class="act">
      <form method="post"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= e($p['id']) ?>">
        <button name="move" value="up" class="ic" title="Lên" aria-label="Chuyển lên">↑</button>
        <button name="move" value="down" class="ic" title="Xuống" aria-label="Chuyển xuống">↓</button>
        <button name="toggle_pin" value="1" class="ic<?= $p['pin'] ? ' hot' : '' ?>"><?= $p['pin'] ? 'Bỏ ghim' : 'Ghim' ?></button>
      </form>
      <a href="?edit=<?= e($p['id']) ?>#pform">Sửa</a>
      <form method="post" onsubmit="return confirm('Xóa sản phẩm này?')">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= e($p['id']) ?>">
        <button name="delete" value="1" class="link">Xóa</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php foot(['admin.js']); ?>
<script>
(function () {
  const price = document.getElementById('priceInput');
  const field = document.getElementById('downloadField');
  function toggle() {
    const isFree = price.value.replace(/\D/g, '') === '0' || price.value.trim() === '';
    field.style.display = isFree ? '' : 'none';
  }
  if (price && field) { toggle(); price.addEventListener('input', toggle); }
})();
</script>