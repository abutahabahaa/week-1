<?php
session_start();


if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        ["id"=>1,"name"=>"laptop","description"=>"victus laptop","price"=>1200,"category"=>"Electronics","image"=>"https://picsum.photos/seed/laptop/100"],
    ];
}
$products = &$_SESSION['products'];

function nextId(array $rows): int { $m=0; foreach($rows as $r){ if($r['id']>$m)$m=$r['id']; } return $m+1; }
function findIndexById(array $rows,$id): int { foreach($rows as $i=>$r){ if((string)$r['id']===(string)$id) return $i; } return -1; }
function h($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }


$errors = [];
$submittedData = [];
$successMessage = "";


$editId = isset($_GET['edit_id']) ? trim($_GET['edit_id']) : null;
$isEdit = false;
if ($editId !== null) {
    $idx = findIndexById($products, $editId);
    if ($idx !== -1) {
        $isEdit = true;
        $submittedData = $products[$idx];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Delete */
    if (isset($_POST['delete_id'])) {
        $delId = trim($_POST['delete_id']);
        $idx = findIndexById($products, $delId);
        if ($idx !== -1) {
            array_splice($products, $idx, 1);
            $successMessage = "Product #".h($delId)." deleted successfully.";
        }
    } else {
      
       
        $currentId = isset($_POST['id']) && $_POST['id'] !== "" ? trim($_POST['id']) : null;
        $isEdit = $currentId !== null;

        /* --- تجميع وتنظيف --- */
        $img = trim($_POST['image'] ?? "");
       
        $img = preg_replace('/^(["\'])(.*)\1$/', '$2', $img);
      
        $img = preg_replace('/\s+/', '%20', $img);

        $submittedData = [
            "id"          => $currentId,
            "name"        => trim($_POST['name'] ?? ""),
            "description" => trim($_POST['description'] ?? ""),
            "price"       => trim($_POST['price'] ?? ""),
            "category"    => trim($_POST['category'] ?? ""),
            "image"       => $img
        ];

        /* --- التحقق --- */
        if ($submittedData['name']==="" || mb_strlen($submittedData['name'])<2)
            $errors['name']="Name is required (min 2 chars).";

        if ($submittedData['description']==="" || mb_strlen($submittedData['description'])<5)
            $errors['description']="Description is required (min 5 chars).";

        if ($submittedData['price']==="" || !is_numeric($submittedData['price']) || $submittedData['price']<0)
            $errors['price']="Valid non-negative price is required.";

        if ($submittedData['category']==="")
            $errors['category']="Category is required.";

        
        if ($submittedData['image']!=="") {
            $isUrl = filter_var($submittedData['image'], FILTER_VALIDATE_URL);
            $path  = parse_url($submittedData['image'], PHP_URL_PATH) ?? '';
            $isImg = preg_match('/\.(png|jpe?g|gif|webp)$/i', $path);
            if (!$isUrl || !$isImg) {
                $errors['image'] = "Use a direct image URL ending with .jpg/.jpeg/.png/.gif/.webp";
            }
        }

        /* --- الحفظ --- */
        if (empty($errors)) {
            $row = [
                "id"          => $isEdit ? (int)$submittedData['id'] : nextId($products),
                "name"        => $submittedData['name'],
                "description" => $submittedData['description'],
                "price"       => (float)$submittedData['price'],
                "category"    => $submittedData['category'],
                "image"       => $submittedData['image']
            ];

            if ($isEdit) {
                $idx = findIndexById($products, $row['id']);
                if ($idx !== -1) $products[$idx] = $row;  
                $successMessage = "Product #".h($row['id'])." updated successfully.";
            } else {
                $products[] = $row;                         
                $successMessage = "Product added successfully!";
                $submittedData = [];
            }
          
            if ($isEdit) {
                header("Location: index.php");  
                exit;
            }
        }
    }
}

$categories = ["Electronics","Clothing","Books","Home","Toys","Other"];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>PHP Product Inventory</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .thumb { width:90px;height:90px;object-fit:cover; }
  </style>
</head>
<body class="bg-light">
<div class="container py-4">
  <h1 class="mb-4">Product Inventory</h1>

  <?php if ($successMessage): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= h($successMessage) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">Please fix the errors below.</div>
  <?php endif; ?>

  <!-- Table -->
  <div class="card mb-4">
    <div class="card-header">Products</div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:60px">ID</th>
              <th style="width:110px">Image</th>
              <th>Name</th>
              <th>Description</th>
              <th style="width:120px">Price</th>
              <th style="width:140px">Category</th>
              <th style="width:170px" class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!count($products)): ?>
            <tr><td colspan="7" class="text-center py-4">No products yet.</td></tr>
          <?php else: foreach ($products as $p): $mid='del_'.$p['id']; ?>
            <tr>
              <td><?= h($p['id']) ?></td>
              <td>
                <?php if (!empty($p['image'])): ?>
                  <!-- ✅ صورة واحدة فقط + بديل تلقائي عند الخطأ -->
                  <img src="<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>" class="img-thumbnail thumb"
                       onerror="this.onerror=null;this.src='https://via.placeholder.com/90x90?text=No+Image';">
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td><?= h($p['name']) ?></td>
              <td><?= h($p['description']) ?></td>
              <td>$<?= number_format((float)$p['price'],2) ?></td>
              <td><?= h($p['category']) ?></td>
              <td class="text-center">
                <a class="btn btn-sm btn-outline-primary" href="?edit_id=<?= h($p['id']) ?>">Edit</a>
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#<?= $mid ?>">Delete</button>

                <!-- Modal -->
                <div class="modal fade" id="<?= $mid ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title">Confirm delete</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        Delete product <strong>#<?= h($p['id']) ?> (<?= h($p['name']) ?>)</strong>?
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <form method="post" class="m-0">
                          <input type="hidden" name="delete_id" value="<?= h($p['id']) ?>">
                          <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                      </div>
                    </div>
                  </div>
                </div>

              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Form -->
  <div class="card">
    <div class="card-header"><?= $isEdit ? "Edit Product #".h($submittedData['id'] ?? '') : "Add New Product" ?></div>
    <div class="card-body">
      <form method="post" novalidate>
        <?php if ($isEdit && isset($submittedData['id'])): ?>
          <!-- ✅ يضمن التحديث وعدم الإضافة -->
          <input type="hidden" name="id" value="<?= h($submittedData['id']) ?>">
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label">Name</label>
          <input type="text" name="name" class="form-control <?= isset($errors['name'])?'is-invalid':'' ?>"
                 value="<?= h($submittedData['name'] ?? '') ?>">
          <div class="invalid-feedback"><?= h($errors['name'] ?? '') ?></div>
        </div>

        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" rows="3" class="form-control <?= isset($errors['description'])?'is-invalid':'' ?>"><?= h($submittedData['description'] ?? '') ?></textarea>
          <div class="invalid-feedback"><?= h($errors['description'] ?? '') ?></div>
        </div>

        <div class="mb-3">
          <label class="form-label">Price</label>
          <input type="text" name="price" class="form-control <?= isset($errors['price'])?'is-invalid':'' ?>"
                 value="<?= h($submittedData['price'] ?? '') ?>">
          <div class="invalid-feedback"><?= h($errors['price'] ?? '') ?></div>
        </div>

        <div class="mb-3">
          <label class="form-label">Category</label>
          <select name="category" class="form-select <?= isset($errors['category'])?'is-invalid':'' ?>">
            <option value="">Select</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= h($c) ?>" <?= (isset($submittedData['category']) && $submittedData['category']===$c)?'selected':'' ?>>
                <?= h($c) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= h($errors['category'] ?? '') ?></div>
        </div>

        <div class="mb-3">
          <label class="form-label">Image URL (optional)</label>
          <input type="text" name="image" class="form-control <?= isset($errors['image'])?'is-invalid':'' ?>"
                 value="<?= h($submittedData['image'] ?? '') ?>" placeholder="https://example.com/photo.jpg">
          <div class="invalid-feedback"><?= h($errors['image'] ?? '') ?></div>
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? "Update" : "Add" ?></button>
        <?php if ($isEdit): ?><a href="index.php" class="btn btn-outline-secondary">Cancel</a><?php endif; ?>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
