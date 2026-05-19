<?php
/**
 * admin.php — Tutor Junction Editable Admin Dashboard
 */
require_once __DIR__ . '/db.php';
session_start();

// ─── Auth ─────────────────────────────────────────────────────────────────────
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['logout']))   { session_destroy(); header('Location: admin.php'); exit; }
    if (isset($_POST['password'])) {
        if ($_POST['password'] === ADMIN_PASSWORD) $_SESSION['tj_auth'] = true;
        else $error = 'Incorrect password. Try again.';
    }
}
$isAuth = !empty($_SESSION['tj_auth']);

// ─── AJAX / Actions (auth required) ──────────────────────────────────────────
if ($isAuth && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Quick status update (dropdown) ──
    if (isset($_POST['update_status'])) {
        header('Content-Type: application/json');
        try {
            $pdo = getDB();
            $pdo->prepare("UPDATE registrations SET status=:s WHERE id=:id")
                ->execute([':s' => $_POST['status'], ':id' => (int)$_POST['id']]);
            echo json_encode(['ok' => true]);
        } catch (Exception $e) { echo json_encode(['ok' => false]); }
        exit;
    }

    // ── Full row edit / save ──
    if (isset($_POST['save_row'])) {
        header('Content-Type: application/json');
        try {
            $pdo = getDB();
            $pdo->prepare("
                UPDATE registrations
                SET full_name=:n, email=:e, phone=:p, year_group=:y,
                    subjects=:s, message=:m, notes=:no, status=:st
                WHERE id=:id
            ")->execute([
                ':n'  => trim($_POST['full_name']  ?? ''),
                ':e'  => trim($_POST['email']       ?? ''),
                ':p'  => trim($_POST['phone']       ?? ''),
                ':y'  => trim($_POST['year_group']  ?? ''),
                ':s'  => trim($_POST['subjects']    ?? ''),
                ':m'  => trim($_POST['message']     ?? ''),
                ':no' => trim($_POST['notes']       ?? ''),
                ':st' => trim($_POST['status']      ?? 'New'),
                ':id' => (int)$_POST['id'],
            ]);
            echo json_encode(['ok' => true]);
        } catch (Exception $e) { echo json_encode(['ok' => false, 'msg' => $e->getMessage()]); }
        exit;
    }

    // ── Delete ──
    if (isset($_POST['delete_id'])) {
        try {
            $pdo = getDB();
            $pdo->prepare("DELETE FROM registrations WHERE id=:id")
                ->execute([':id' => (int)$_POST['delete_id']]);
        } catch (Exception $e) {}
        header('Location: admin.php'); exit;
    }
}

// ─── Export CSV ───────────────────────────────────────────────────────────────
if ($isAuth && isset($_GET['export'])) {
    $pdo  = getDB();
    $rows = $pdo->query("SELECT id,full_name,email,phone,year_group,subjects,message,notes,status,created_at FROM registrations ORDER BY created_at DESC")->fetchAll();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="TutorJunction_Registrations_' . date('d-M-Y') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel
    fputcsv($out, ['ID','Name','Email','Phone','Grade','Subject','Message','Admin Notes','Status','Registered On']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['full_name'], $r['email'], $r['phone'],
            $r['year_group'], $r['subjects'], $r['message'],
            $r['notes'], $r['status'], $r['created_at'],
        ]);
    }
    fclose($out); exit;
}

// ─── Load Data ────────────────────────────────────────────────────────────────
$stats = []; $rows = []; $subjectRows = [];
$search = trim($_GET['q']  ?? '');
$filterStatus = trim($_GET['st'] ?? '');

if ($isAuth) {
    try {
        $pdo = getDB();
        $stats['total']   = $pdo->query("SELECT COUNT(*) FROM registrations")->fetchColumn();
        $stats['new']     = $pdo->query("SELECT COUNT(*) FROM registrations WHERE status='New'")->fetchColumn();
        $stats['today']   = $pdo->query("SELECT COUNT(*) FROM registrations WHERE DATE(created_at)=CURDATE()")->fetchColumn();
        $stats['enrolled']= $pdo->query("SELECT COUNT(*) FROM registrations WHERE status='Enrolled'")->fetchColumn();
        $subjectRows      = $pdo->query("SELECT subjects, COUNT(*) cnt FROM registrations GROUP BY subjects ORDER BY cnt DESC")->fetchAll();

        $where = []; $params = [];
        if ($search)       { $where[] = "(full_name LIKE :q OR email LIKE :q OR phone LIKE :q OR subjects LIKE :q)"; $params[':q'] = "%$search%"; }
        if ($filterStatus) { $where[] = "status=:st"; $params[':st'] = $filterStatus; }
        $sql  = "SELECT * FROM registrations" . ($where ? " WHERE ".implode(' AND ',$where) : '') . " ORDER BY created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    } catch (Exception $e) { $error = 'Database error: ' . $e->getMessage(); }
}

$STATUSES = ['New','Contacted','Enrolled','Closed'];
$STATUS_STYLE = [
    'New'       => 'bg-blue-100 text-blue-700 border-blue-200',
    'Contacted' => 'bg-yellow-100 text-yellow-700 border-yellow-200',
    'Enrolled'  => 'bg-green-100 text-green-700 border-green-200',
    'Closed'    => 'bg-gray-100 text-gray-500 border-gray-200',
];
$STATUS_EMOJI = ['New'=>'🆕','Contacted'=>'📞','Enrolled'=>'✅','Closed'=>'🔒'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin — Tutor Junction</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#15803d',dark:'#14532d',light:'#16a34a'},accent:{DEFAULT:'#d97706',dark:'#b45309'}}}}}</script>
  <style>
    .modal-backdrop { background: rgba(0,0,0,.5); }
    input:focus, select:focus, textarea:focus { outline: none; }
  </style>
</head>
<body class="bg-gray-50 min-h-screen font-sans text-gray-800">

<?php if (!$isAuth): ?>
<!-- ═══ LOGIN ══════════════════════════════════════════════════════════════════ -->
<div class="min-h-screen flex items-center justify-center px-4 bg-gradient-to-br from-primary-dark to-primary">
  <div class="bg-white rounded-3xl shadow-2xl p-8 w-full max-w-sm">
    <div class="text-center mb-8">
      <img src="assets/images/logo.png" class="h-16 w-16 object-contain mx-auto mb-3" alt="Logo"/>
      <h1 class="text-xl font-bold text-primary-dark">Admin Dashboard</h1>
      <p class="text-gray-400 text-sm mt-1">Tutor Junction</p>
    </div>
    <?php if ($error): ?>
      <div class="bg-red-50 border border-red-200 text-red-600 rounded-xl px-4 py-3 mb-4 text-sm text-center"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" class="space-y-4">
      <input type="password" name="password" autofocus required placeholder="Enter password"
        class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary"/>
      <button class="w-full bg-primary text-white font-bold py-3 rounded-xl hover:bg-primary-dark transition-colors text-sm">
        Login →
      </button>
    </form>
    <p class="text-center text-xs text-gray-400 mt-5">
      <a href="index.html" class="hover:text-primary transition-colors">← Back to website</a>
    </p>
  </div>
</div>

<?php else: ?>
<!-- ═══ DASHBOARD ══════════════════════════════════════════════════════════════ -->

<!-- Navbar -->
<nav class="bg-primary-dark text-white px-6 py-3 flex items-center justify-between shadow-lg sticky top-0 z-40">
  <div class="flex items-center gap-3">
    <img src="assets/images/logo.png" class="h-8 w-8 object-contain" alt="Logo"/>
    <span class="font-bold">Tutor Junction <span class="text-green-300 font-normal text-sm">/ Admin</span></span>
  </div>
  <div class="flex items-center gap-3 text-sm">
    <a href="?export=1" class="bg-accent hover:bg-accent-dark text-white font-semibold px-4 py-1.5 rounded-lg transition-colors flex items-center gap-1">
      ⬇️ Export Excel
    </a>
    <a href="index.html" class="text-green-200 hover:text-white transition-colors hidden sm:inline">View Site</a>
    <form method="POST" class="inline">
      <button name="logout" value="1" class="text-green-200 hover:text-white transition-colors">Logout</button>
    </form>
  </div>
</nav>

<?php if ($error): ?>
  <div class="max-w-7xl mx-auto px-4 mt-4">
    <div class="bg-red-50 border border-red-200 text-red-600 rounded-xl px-4 py-3 text-sm"><?= htmlspecialchars($error) ?></div>
  </div>
<?php endif; ?>

<main class="max-w-7xl mx-auto px-4 py-6 space-y-5">

  <!-- Stats -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <?php
      $cards = [
        ['Total Registrations', $stats['total'],    'text-primary-dark', '📋'],
        ['New (Unread)',         $stats['new'],      'text-blue-600',     '🆕'],
        ['Today',               $stats['today'],    'text-green-600',    '📅'],
        ['Enrolled',            $stats['enrolled'], 'text-accent',       '✅'],
      ];
      foreach ($cards as [$label, $val, $color, $icon]):
    ?>
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
      <div class="text-3xl"><?= $icon ?></div>
      <div>
        <div class="text-2xl font-bold <?= $color ?>"><?= $val ?></div>
        <div class="text-gray-400 text-xs mt-0.5"><?= $label ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Subject breakdown -->
  <?php if (!empty($subjectRows)): ?>
  <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
    <p class="text-xs font-semibold text-gray-400 uppercase tracking-widest mb-3">Registrations by Subject</p>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($subjectRows as $s): ?>
        <span class="bg-primary/10 text-primary-dark font-semibold px-3 py-1 rounded-full text-sm">
          <?= htmlspecialchars($s['subjects']) ?>
          <span class="text-primary/50 font-normal ml-1"><?= $s['cnt'] ?></span>
        </span>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Search & Filter -->
  <form method="GET" class="flex flex-col sm:flex-row gap-3">
    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
      placeholder="🔍  Search name, email, phone or subject…"
      class="flex-1 border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary bg-white"/>
    <select name="st" class="border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white focus:ring-2 focus:ring-primary">
      <option value="">All Statuses</option>
      <?php foreach ($STATUSES as $st): ?>
        <option value="<?= $st ?>" <?= $filterStatus===$st?'selected':'' ?>><?= $STATUS_EMOJI[$st] ?> <?= $st ?></option>
      <?php endforeach; ?>
    </select>
    <button class="bg-primary text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-primary-dark transition-colors">Filter</button>
    <?php if ($search||$filterStatus): ?>
      <a href="admin.php" class="border border-gray-200 text-gray-500 px-4 py-2.5 rounded-xl text-sm hover:bg-gray-50 transition-colors text-center">✕ Clear</a>
    <?php endif; ?>
  </form>

  <!-- Table -->
  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
      <h2 class="font-semibold text-gray-600 text-sm">
        <?= count($rows) ?> registration<?= count($rows)!==1?'s':'' ?>
        <?= ($search||$filterStatus) ? '<span class="text-gray-400 font-normal">(filtered)</span>' : '' ?>
      </h2>
      <p class="text-xs text-gray-400">Click <strong>Edit</strong> on any row to modify details</p>
    </div>

    <?php if (empty($rows)): ?>
      <div class="text-center py-16 text-gray-400">
        <div class="text-5xl mb-3">📭</div>
        <p class="text-sm"><?= ($search||$filterStatus) ? 'No results — try clearing the filter.' : 'No registrations yet!' ?></p>
      </div>
    <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="bg-gray-50 text-gray-400 text-xs uppercase tracking-wider border-b border-gray-100">
            <th class="px-4 py-3 text-left w-8">#</th>
            <th class="px-4 py-3 text-left">Name</th>
            <th class="px-4 py-3 text-left">Email</th>
            <th class="px-4 py-3 text-left">Phone</th>
            <th class="px-4 py-3 text-left">Grade</th>
            <th class="px-4 py-3 text-left">Subject</th>
            <th class="px-4 py-3 text-left">Admin Notes</th>
            <th class="px-4 py-3 text-left">Status</th>
            <th class="px-4 py-3 text-left">Date</th>
            <th class="px-4 py-3 text-left">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50" id="reg-tbody">
          <?php foreach ($rows as $r): ?>
          <tr class="hover:bg-green-50/30 transition-colors group" id="row-<?= $r['id'] ?>">
            <td class="px-4 py-3 text-gray-300 font-mono text-xs"><?= $r['id'] ?></td>
            <td class="px-4 py-3 font-semibold text-gray-800 whitespace-nowrap"><?= htmlspecialchars($r['full_name']) ?></td>
            <td class="px-4 py-3 text-xs">
              <a href="mailto:<?= htmlspecialchars($r['email']) ?>" class="text-primary hover:underline"><?= htmlspecialchars($r['email']) ?></a>
            </td>
            <td class="px-4 py-3 text-xs whitespace-nowrap">
              <a href="tel:<?= htmlspecialchars($r['phone']) ?>" class="text-gray-600 hover:underline"><?= htmlspecialchars($r['phone']) ?></a>
            </td>
            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap"><?= htmlspecialchars($r['year_group']) ?></td>
            <td class="px-4 py-3">
              <span class="bg-accent/10 text-accent font-semibold px-2.5 py-0.5 rounded-full text-xs"><?= htmlspecialchars($r['subjects']) ?></span>
            </td>
            <td class="px-4 py-3 text-xs text-gray-400 max-w-[140px]">
              <?php if ($r['notes']): ?>
                <span class="bg-yellow-50 text-yellow-700 px-2 py-0.5 rounded text-xs"><?= htmlspecialchars(substr($r['notes'],0,40)) ?><?= strlen($r['notes'])>40?'…':'' ?></span>
              <?php else: ?>
                <span class="text-gray-300 italic">No notes</span>
              <?php endif; ?>
            </td>
            <td class="px-4 py-3">
              <span class="<?= $STATUS_STYLE[$r['status']] ?? '' ?> border text-xs font-semibold px-2.5 py-0.5 rounded-full"><?= $STATUS_EMOJI[$r['status']] ?> <?= $r['status'] ?></span>
            </td>
            <td class="px-4 py-3 text-xs text-gray-400 whitespace-nowrap"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td class="px-4 py-3">
              <div class="flex items-center gap-2">
                <button onclick='openEdit(<?= json_encode($r) ?>)'
                  class="bg-primary/10 hover:bg-primary/20 text-primary font-semibold px-3 py-1 rounded-lg text-xs transition-colors">
                  ✏️ Edit
                </button>
                <form method="POST" onsubmit="return confirm('Delete #<?= $r['id'] ?> — <?= addslashes(htmlspecialchars($r['full_name'])) ?>? This cannot be undone.')">
                  <input type="hidden" name="delete_id" value="<?= $r['id'] ?>"/>
                  <button class="text-red-300 hover:text-red-500 text-xs transition-colors px-1" title="Delete">🗑</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <p class="text-center text-xs text-gray-400 pb-4">
    Powered by MySQL · Password: set in <code class="bg-gray-100 px-1 rounded">config.php</code> ·
    <a href="https://hpanel.hostinger.com" target="_blank" class="hover:underline">Hostinger phpMyAdmin</a>
  </p>
</main>

<!-- ═══ EDIT MODAL ════════════════════════════════════════════════════════════ -->
<div id="edit-modal" class="fixed inset-0 z-50 hidden modal-backdrop flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between sticky top-0 bg-white rounded-t-2xl">
      <h3 class="font-bold text-gray-800">✏️ Edit Registration <span id="modal-id" class="text-gray-400 font-normal text-sm"></span></h3>
      <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
    </div>

    <form id="edit-form" class="px-6 py-5 space-y-4">
      <input type="hidden" id="edit-id" name="id"/>
      <input type="hidden" name="save_row" value="1"/>

      <div class="grid grid-cols-2 gap-4">
        <div class="col-span-2">
          <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Full Name</label>
          <input id="edit-name" name="full_name" type="text"
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary"/>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Email</label>
          <input id="edit-email" name="email" type="email"
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary"/>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Phone</label>
          <input id="edit-phone" name="phone" type="text"
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary"/>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Grade</label>
          <input id="edit-year" name="year_group" type="text"
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary"/>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Subject</label>
          <input id="edit-subj" name="subjects" type="text"
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary"/>
        </div>
        <div class="col-span-2">
          <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Status</label>
          <select id="edit-status" name="status"
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white focus:ring-2 focus:ring-primary">
            <?php foreach ($STATUSES as $st): ?>
              <option value="<?= $st ?>"><?= $STATUS_EMOJI[$st] ?> <?= $st ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-span-2">
          <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Message from Parent</label>
          <textarea id="edit-msg" name="message" rows="2"
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm resize-none focus:ring-2 focus:ring-primary"></textarea>
        </div>
        <div class="col-span-2">
          <label class="block text-xs font-semibold text-accent mb-1 uppercase tracking-wider">📝 Admin Notes (private)</label>
          <textarea id="edit-notes" name="notes" rows="3"
            placeholder="e.g. Called on 15 May, parent prefers morning slots, trial class booked…"
            class="w-full border border-accent/30 bg-yellow-50 rounded-xl px-4 py-2.5 text-sm resize-none focus:ring-2 focus:ring-accent"></textarea>
        </div>
      </div>

      <!-- Save / Cancel -->
      <div class="flex gap-3 pt-2">
        <button type="submit"
          class="flex-1 bg-primary text-white font-bold py-2.5 rounded-xl hover:bg-primary-dark transition-colors text-sm flex items-center justify-center gap-2">
          <span>Save Changes</span><span id="save-spinner" class="hidden">⏳</span>
        </button>
        <button type="button" onclick="closeModal()"
          class="flex-1 border border-gray-200 text-gray-500 font-semibold py-2.5 rounded-xl hover:bg-gray-50 transition-colors text-sm">
          Cancel
        </button>
      </div>
      <div id="save-msg" class="hidden text-center text-sm font-semibold"></div>
    </form>
  </div>
</div>

<script>
// Open edit modal and populate fields
function openEdit(r) {
  document.getElementById('modal-id').textContent = '— #' + r.id;
  document.getElementById('edit-id').value      = r.id;
  document.getElementById('edit-name').value    = r.full_name  || '';
  document.getElementById('edit-email').value   = r.email      || '';
  document.getElementById('edit-phone').value   = r.phone      || '';
  document.getElementById('edit-year').value    = r.year_group || '';
  document.getElementById('edit-subj').value    = r.subjects   || '';
  document.getElementById('edit-status').value  = r.status     || 'New';
  document.getElementById('edit-msg').value     = r.message    || '';
  document.getElementById('edit-notes').value   = r.notes      || '';
  document.getElementById('save-msg').classList.add('hidden');
  document.getElementById('edit-modal').classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closeModal() {
  document.getElementById('edit-modal').classList.add('hidden');
  document.body.style.overflow = '';
}

// Close on backdrop click
document.getElementById('edit-modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});

// Save form via AJAX
document.getElementById('edit-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn     = this.querySelector('[type=submit]');
  const spinner = document.getElementById('save-spinner');
  const msg     = document.getElementById('save-msg');

  btn.disabled = true;
  spinner.classList.remove('hidden');
  msg.classList.add('hidden');

  try {
    const res  = await fetch('admin.php', { method: 'POST', body: new FormData(this) });
    const json = await res.json();
    if (json.ok) {
      msg.textContent = '✅ Saved! Refreshing…';
      msg.className   = 'text-center text-sm font-semibold text-green-600';
      msg.classList.remove('hidden');
      setTimeout(() => location.reload(), 900);
    } else {
      throw new Error();
    }
  } catch (_) {
    msg.textContent = '❌ Could not save. Please try again.';
    msg.className   = 'text-center text-sm font-semibold text-red-600';
    msg.classList.remove('hidden');
    btn.disabled    = false;
    spinner.classList.add('hidden');
  }
});

// Escape key closes modal
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>

<?php endif; ?>
</body>
</html>
