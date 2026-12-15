<?php
if (!isset($editing)) { http_response_code(404); exit; }
require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/listing.php';
startAccountSession($conn);
requireAdminPage($conn);

function listingPhoto(array $file): string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        throw new ListingException('Choose a photo up to 5 MB.');
    }
    $extension = match ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])) {
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        default => throw new ListingException('Choose a JPEG, PNG or WebP photo.'),
    };
    $directory = appFilePath('uploads');
    $path = 'uploads/' . bin2hex(random_bytes(16)) . '.' . $extension;
    if ((!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory))
        || !move_uploaded_file($file['tmp_name'], appFilePath($path))) {
        throw new ListingException('Could not save this photo. Please try again.');
    }
    return $path;
}

$product = [];
if ($editing) {
    $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
    $stmt = $conn->prepare('SELECT * FROM inventory WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product) { http_response_code(404); exit('Product not found.'); }
}
$sizes = ['XS','S','M','L','XL','XXL'];
$categories = ['vintage','modern','jackets','coats','pants'];
$allowUnknown = $editing && $product['condition_grade'] === null;
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $post ? $_POST + array_intersect_key($product, TOP_MEASURES + PANTS_MEASURES) : $product;
$value = static fn(string $key) => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
$escape = static fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$error = '';
if ($post) {
    requirePostToken();
    $newPhoto = null;
    try {
        $name = $value('name');
        $size = $value('size');
        $category = $value('category');
        $price = filter_var($value('price'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>99999999]]);
        if ($name === '' || mb_strlen($name) > 255 || !$price || !in_array($category, $categories, true) || !in_array($size, $sizes, true)) {
            throw new ListingException('Enter the product name, tagged size, category and whole peso price.');
        }
        $facts = listingFacts($_POST, $category, $allowUnknown, $product);
        if (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newPhoto = listingPhoto($_FILES['image']);
        } elseif (!$editing) {
            throw new ListingException('Choose a product photo.');
        }
        $image = $newPhoto ?? $product['image'];
        // Column names are defined by the form and listingFacts, never by request keys.
        $fields = compact('name', 'size', 'category', 'price', 'image') + $facts;
        $assignments = implode('=?, ', array_keys($fields)) . '=?';
        $sql = $editing ? "UPDATE inventory SET $assignments WHERE id=?" : "INSERT INTO inventory SET $assignments";
        $params = array_values($fields);
        if ($editing) $params[] = $id;
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        if (!$stmt->execute()) throw new RuntimeException();
        header('Location: admin.php#products', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($newPhoto) unlink(appFilePath($newPhoto));
        $error = $e instanceof ListingException ? $e->getMessage() : 'Could not save this piece. Please try again.';
        http_response_code($e instanceof ListingException ? 422 : 500);
    }
}
$title = $editing ? 'Edit product' : 'Add product';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title ?> · Revalue admin</title>
  <link rel="stylesheet" href="../assets/css/styleForAdmin.css">
  <link rel="stylesheet" href="../assets/css/links.css">
</head>
<body class="listing-editor">
<main class="form-container">
  <header class="form-header">
    <h1><?= $title ?></h1>
    <p>Changes to inventory also apply in demo mode.</p>
  </header>
  <form method="post" enctype="multipart/form-data" class="product-form">
    <input type="hidden" name="csrf_token" value="<?= $escape(csrfToken()) ?>">
    <?php if ($error): ?><p role="alert"><?= $escape($error) ?> If you picked a new photo, select it again.</p><?php endif ?>
    <div class="form-group">
      <label for="name">Product name</label>
      <input id="name" name="name" maxlength="255" required value="<?= $escape($value('name')) ?>">
    </div>
    <div class="form-group">
      <label for="image"><?= $editing ? 'Replace photo (optional)' : 'Product photo' ?></label>
      <div class="listing-photo">
        <img id="preview" alt="Product preview" <?= $editing ? 'src="'.$escape(storedImageUrl($product['image'])).'"' : 'hidden' ?>>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $editing ? '' : 'required' ?>>
      </div>
      <small>JPEG, PNG or WebP up to 5 MB</small>
    </div>
    <div class="form-row">
      <?php foreach (['size'=>['Tagged size',$sizes], 'category'=>['Category',$categories]] as $key=>[$label,$choices]): ?>
        <div class="form-group">
          <label for="<?= $key ?>"><?= $label ?></label>
          <select id="<?= $key ?>" name="<?= $key ?>" required>
            <option value="">Choose</option>
            <?php foreach ($choices as $choice): ?>
              <option value="<?= $choice ?>" <?= $value($key) === $choice ? 'selected' : '' ?>><?= ucfirst($choice) ?></option>
            <?php endforeach ?>
          </select>
        </div>
      <?php endforeach ?>
    </div>
    <div class="form-group">
      <label for="price">Price (₱)</label>
      <input id="price" name="price" type="number" min="1" max="99999999" required value="<?= $escape($value('price')) ?>">
    </div>
    <?php require __DIR__ . '/listing_fields.php'; ?>
    <div class="form-actions">
      <button class="btn-submit" type="submit"><?= $editing ? 'Save changes' : 'Add product' ?></button>
      <a href="admin.php#products" class="btn-cancel">Cancel</a>
    </div>
  </form>
</main>
<script src="../assets/js/listing-editor.js"></script>
</body>
</html>
