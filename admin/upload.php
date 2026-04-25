<?php
require_once __DIR__ . '/auth.php';
$adminPageTitle = 'CSV Question Upload';

$result  = null;
$error   = '';
$categories = DB::query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $catId = (int) ($_POST['category_id'] ?? 0);

    if (!$catId) {
        $error = 'Please select a category.';
    } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please select a valid CSV file.';
    } else {
        $file = $_FILES['csv_file'];
        if ($file['type'] !== 'text/csv' && pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
            $error = 'Only CSV files are allowed.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'CSV file must be under 5MB.';
        } else {
            $dest = UPLOAD_PATH . '/csv/' . 'upload_' . time() . '.csv';
            move_uploaded_file($file['tmp_name'], $dest);
            $result = importQuestionsFromCSV($dest, $catId, Auth::id());
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm p-4">
      <h5 class="fw-700 mb-4"><i class="bi bi-cloud-upload me-2 text-primary"></i>Upload Questions via CSV</h5>

      <?php if ($error): ?>
      <div class="alert alert-danger py-2"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($result): ?>
      <div class="alert alert-<?= empty($result['errors']) ? 'success' : 'warning' ?>">
        <strong>Upload Complete:</strong><br>
        <ul class="mb-0 mt-2">
          <li>✅ Inserted: <strong><?= $result['inserted'] ?></strong> questions</li>
          <li>⚠️ Duplicates skipped: <strong><?= $result['duplicates'] ?></strong></li>
          <?php foreach ($result['errors'] as $e): ?>
          <li class="text-danger">❌ <?= e($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <?= CSRF::field() ?>
        <div class="mb-4">
          <label class="form-label fw-500">Target Category <span class="text-danger">*</span></label>
          <select name="category_id" class="form-select" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-4">
          <label class="form-label fw-500">CSV File <span class="text-danger">*</span></label>
          <div class="upload-dropzone" id="dropzone">
            <input type="file" name="csv_file" accept=".csv" class="upload-input" id="csvFile" required>
            <div class="upload-placeholder">
              <i class="bi bi-file-earmark-spreadsheet text-muted" style="font-size:3rem"></i>
              <p class="fw-500 mt-2 mb-1">Drop CSV file here or click to browse</p>
              <p class="text-muted small mb-0">Max 5MB • UTF-8 encoded</p>
            </div>
            <div class="upload-selected d-none" id="uploadSelected">
              <i class="bi bi-file-earmark-check text-success" style="font-size:2rem"></i>
              <p class="fw-600 mt-1 mb-0" id="selectedFileName">No file selected</p>
            </div>
          </div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary fw-600">
            <i class="bi bi-upload me-2"></i>Upload & Import
          </button>
          <a href="<?= url('sample_questions.csv') ?>" download class="btn btn-outline-secondary fw-500">
            <i class="bi bi-download me-2"></i>Download Sample CSV
          </a>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm p-4">
      <h6 class="fw-700 mb-3">CSV Format Guide</h6>
      <div class="table-responsive">
        <table class="table table-sm table-bordered small">
          <thead class="table-dark">
            <tr>
              <th>Column</th>
              <th>Required</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            <?php $cols = [
              ['question_en','Yes','Question text in English'],
              ['question_hi','No','Question text in Hindi'],
              ['option_a','Yes','Option A (English)'],
              ['option_b','Yes','Option B (English)'],
              ['option_c','Yes','Option C (English)'],
              ['option_d','Yes','Option D (English)'],
              ['correct','Yes','Correct option: 1, 2, 3, or 4'],
              ['explanation','No','Explanation for the answer'],
              ['difficulty','No','easy / medium / hard'],
              ['topic','No','Topic name (must match DB)'],
              ['tags','No','Comma-separated tags'],
            ];
            foreach ($cols as $c): ?>
            <tr>
              <td class="fw-600 font-monospace"><?= $c[0] ?></td>
              <td><?= $c[1] === 'Yes' ? '<span class="text-danger">Yes</span>' : '<span class="text-muted">No</span>' ?></td>
              <td class="text-muted"><?= $c[2] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="alert alert-info py-2 mt-3 small">
        <i class="bi bi-info-circle me-1"></i>
        <strong>Auto duplicate detection:</strong> Questions with identical content (SHA-256 hash) are automatically skipped.
        The first row must be the header row.
      </div>
    </div>

    <!-- Recent uploads -->
    <div class="card border-0 shadow-sm p-4 mt-4">
      <h6 class="fw-700 mb-3">Recent CSV Files</h6>
      <?php
      $csvFiles = glob(UPLOAD_PATH . '/csv/*.csv') ?: [];
      rsort($csvFiles);
      $csvFiles = array_slice($csvFiles, 0, 5);
      ?>
      <?php if ($csvFiles): ?>
      <ul class="list-unstyled mb-0">
        <?php foreach ($csvFiles as $f): ?>
        <li class="d-flex align-items-center gap-2 py-2 border-bottom">
          <i class="bi bi-file-earmark-spreadsheet text-success"></i>
          <div class="flex-grow-1 overflow-hidden">
            <div class="small fw-500 text-truncate"><?= e(basename($f)) ?></div>
            <div class="text-muted" style="font-size:10px"><?= date('d M Y H:i', filemtime($f)) ?> • <?= number_format(filesize($f) / 1024, 1) ?> KB</div>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p class="text-muted small mb-0">No uploads yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
$adminExtraScripts = <<<'JS'
<script>
const dropzone = document.getElementById('dropzone');
const csvFile  = document.getElementById('csvFile');
const placeholder = dropzone.querySelector('.upload-placeholder');
const selected    = document.getElementById('uploadSelected');
const filename    = document.getElementById('selectedFileName');

dropzone.addEventListener('click', () => csvFile.click());
dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('dragover'); });
dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
dropzone.addEventListener('drop', e => {
  e.preventDefault();
  dropzone.classList.remove('dragover');
  csvFile.files = e.dataTransfer.files;
  updateFileDisplay();
});
csvFile.addEventListener('change', updateFileDisplay);

function updateFileDisplay() {
  if (csvFile.files[0]) {
    placeholder.classList.add('d-none');
    selected.classList.remove('d-none');
    filename.textContent = csvFile.files[0].name;
  }
}
</script>
JS;
include __DIR__ . '/footer.php';
?>
