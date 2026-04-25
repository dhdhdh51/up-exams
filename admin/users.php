<?php
require_once __DIR__ . '/auth.php';
$adminPageTitle = 'Manage Users';

$search = sanitize($_GET['q'] ?? '');
$status = in_array($_GET['status']??'',['active','pending','suspended','']) ? ($_GET['status']??'') : '';
$page   = max(1, (int)($_GET['page'] ?? 1));

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();
    $action = $_POST['action'] ?? '';
    $uid    = (int)($_POST['user_id'] ?? 0);

    if ($uid && $uid !== Auth::id()) {
        match($action) {
            'suspend'   => DB::execute("UPDATE users SET status='suspended' WHERE id=?", [$uid]),
            'activate'  => DB::execute("UPDATE users SET status='active' WHERE id=?", [$uid]),
            'make_premium' => DB::execute("UPDATE users SET premium=1, premium_expiry=DATE_ADD(NOW(),INTERVAL 30 DAY) WHERE id=?", [$uid]),
            'remove_premium' => DB::execute("UPDATE users SET premium=0 WHERE id=?", [$uid]),
            'delete'    => DB::execute("DELETE FROM users WHERE id=? AND role!='admin'", [$uid]),
            default     => null,
        };
        flash('success', 'User updated.');
        redirect(url('admin/users.php'));
    }
}

$where  = ["u.role='student'"];
$params = [];
if ($search) { $where[] = "(u.name LIKE ? OR u.email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status) { $where[] = "u.status=?"; $params[] = $status; }
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$total = (int) DB::scalar("SELECT COUNT(*) FROM users u $whereSQL", $params);
$pag   = paginate($total, $page);

$users = DB::query(
    "SELECT u.*,
     (SELECT COUNT(*) FROM attempts a WHERE a.user_id=u.id AND a.status='completed') AS total_attempts,
     (SELECT AVG(r.accuracy) FROM results r WHERE r.user_id=u.id) AS avg_accuracy
     FROM users u $whereSQL ORDER BY u.created_at DESC
     LIMIT {$pag['perPage']} OFFSET {$pag['offset']}",
    $params
);

include __DIR__ . '/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <h5 class="fw-700 mb-0">Students <span class="badge bg-primary ms-1"><?= number_format($total) ?></span></h5>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm p-3 mb-4">
  <form class="row g-2 align-items-end">
    <div class="col-md-5">
      <div class="input-group input-group-sm">
        <input type="text" name="q" class="form-control" placeholder="Search name or email..." value="<?= e($search) ?>">
        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
      </div>
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        <option value="active" <?= $status==='active'?'selected':'' ?>>Active</option>
        <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
        <option value="suspended" <?= $status==='suspended'?'selected':'' ?>>Suspended</option>
      </select>
    </div>
  </form>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-header">
          <tr>
            <th class="ps-4">Student</th>
            <th>Status</th>
            <th>Premium</th>
            <th>Tests</th>
            <th>Avg Accuracy</th>
            <th>Joined</th>
            <th class="pe-4 text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td class="ps-4">
              <div class="d-flex align-items-center gap-2">
                <img src="<?= avatarUrl($u['avatar']??null,$u['name']) ?>"
                     class="rounded-circle" width="36" height="36" style="object-fit:cover">
                <div>
                  <div class="fw-600 small"><?= e($u['name']) ?></div>
                  <div class="text-muted" style="font-size:11px"><?= e($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <span class="badge bg-<?= $u['status']==='active'?'success':($u['status']==='pending'?'warning':'danger') ?>-soft text-<?= $u['status']==='active'?'success':($u['status']==='pending'?'warning':'danger') ?>">
                <?= $u['status'] ?>
              </span>
            </td>
            <td>
              <?php if ($u['premium']): ?>
              <span class="badge badge-premium">Premium</span>
              <?php else: ?>
              <span class="text-muted small">Free</span>
              <?php endif; ?>
            </td>
            <td class="fw-600 small"><?= $u['total_attempts'] ?></td>
            <td class="small"><?= $u['avg_accuracy'] ? round($u['avg_accuracy'],1) . '%' : '–' ?></td>
            <td class="small text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td class="pe-4 text-end">
              <div class="dropdown">
                <button class="btn btn-outline-secondary btn-xs dropdown-toggle" data-bs-toggle="dropdown">
                  Actions
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                  <?php if ($u['status'] === 'suspended'): ?>
                  <li>
                    <form method="POST" class="px-1">
                      <?= CSRF::field() ?>
                      <input type="hidden" name="action" value="activate">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" class="dropdown-item text-success"><i class="bi bi-check-circle me-2"></i>Activate</button>
                    </form>
                  </li>
                  <?php else: ?>
                  <li>
                    <form method="POST" class="px-1">
                      <?= CSRF::field() ?>
                      <input type="hidden" name="action" value="suspend">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" class="dropdown-item text-warning"><i class="bi bi-slash-circle me-2"></i>Suspend</button>
                    </form>
                  </li>
                  <?php endif; ?>
                  <?php if (!$u['premium']): ?>
                  <li>
                    <form method="POST" class="px-1">
                      <?= CSRF::field() ?>
                      <input type="hidden" name="action" value="make_premium">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" class="dropdown-item text-accent"><i class="bi bi-star me-2"></i>Give Premium</button>
                    </form>
                  </li>
                  <?php else: ?>
                  <li>
                    <form method="POST" class="px-1">
                      <?= CSRF::field() ?>
                      <input type="hidden" name="action" value="remove_premium">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" class="dropdown-item"><i class="bi bi-star-half me-2"></i>Remove Premium</button>
                    </form>
                  </li>
                  <?php endif; ?>
                  <li><hr class="dropdown-divider"></li>
                  <li>
                    <form method="POST" class="px-1" onsubmit="return confirm('Permanently delete this user?')">
                      <?= CSRF::field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button>
                    </form>
                  </li>
                </ul>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="mt-4"><?= paginationLinks($pag, url('admin/users.php?') . ($search ? 'q=' . urlencode($search) . '&' : '') . ($status ? 'status=' . $status : '')) ?></div>

<?php include __DIR__ . '/footer.php'; ?>
