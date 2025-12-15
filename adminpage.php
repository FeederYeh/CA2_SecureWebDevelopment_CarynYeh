<?php
session_start();
require_once 'config.php';

// SECURITY: only admin
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// ensure CSRF token
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$messages = ['success'=>[],'error'=>[]];

// ---------- Handle add movie ----------
if (isset($_POST['add_movie'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { $messages['error'][] = 'Invalid CSRF token.'; }
    else {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $poster = trim($_POST['poster_url'] ?? '');
        $total = intval($_POST['total_seats'] ?? 0);
        if ($title === '' || !in_array($total, [15,20])) {
            $messages['error'][] = 'Please provide a title and select 15 or 20 seats.';
        } else {
            $stmt = $conn->prepare("INSERT INTO movies (title, description, poster_url, total_seats) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $title, $desc, $poster, $total);
            $stmt->execute();
            $messages['success'][] = 'Movie added.';
        }
    }
}

// ---------- Handle edit movie ----------
if (isset($_POST['edit_movie'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { $messages['error'][] = 'Invalid CSRF token.'; }
    else {
        $mid = intval($_POST['movie_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $poster = trim($_POST['poster_url'] ?? '');
        $total = intval($_POST['total_seats'] ?? 0);
        if ($mid <= 0 || $title === '' || !in_array($total, [15,20])) {
            $messages['error'][] = 'Invalid movie data.';
        } else {
            $stmt = $conn->prepare("UPDATE movies SET title=?, description=?, poster_url=?, total_seats=? WHERE id=?");
            $stmt->bind_param("sssii", $title, $desc, $poster, $total, $mid);
            $stmt->execute();
            $messages['success'][] = 'Movie updated.';
        }
    }
}

// ---------- Handle delete movie ----------
if (isset($_POST['delete_movie'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { $messages['error'][] = 'Invalid CSRF token.'; }
    else {
        $mid = intval($_POST['movie_id'] ?? 0);
        if ($mid > 0) {
            $stmt = $conn->prepare("DELETE FROM movies WHERE id = ?");
            $stmt->bind_param("i", $mid);
            $stmt->execute();
            $messages['success'][] = 'Movie deleted.';
        }
    }
}

// ---------- Handle approve / reject admin_pending ----------
if (isset($_POST['approve_admin'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { $messages['error'][] = 'Invalid CSRF token.'; }
    else {
        $uid = intval($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            $stmt = $conn->prepare("UPDATE users SET role='admin' WHERE id = ? AND role='admin_pending'");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $messages['success'][] = 'User approved as admin.';
        }
    }
}
if (isset($_POST['reject_admin'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { $messages['error'][] = 'Invalid CSRF token.'; }
    else {
        $uid = intval($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            // per your choice, set role -> user
            $stmt = $conn->prepare("UPDATE users SET role='user' WHERE id = ? AND role='admin_pending'");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $messages['success'][] = 'Admin request rejected (role set to user).';
        }
    }
}

// ---------- Fetch data for display ----------
$movies = [];
$res = $conn->query("SELECT id, title, description, poster_url, total_seats FROM movies ORDER BY id DESC");
while ($r = $res->fetch_assoc()) $movies[] = $r;

// pending admin requests
$pending = [];
$stmt = $conn->prepare("SELECT id, name, email FROM users WHERE role = 'admin_pending' ORDER BY id ASC");
$stmt->execute();
$pr = $stmt->get_result();
while ($p = $pr->fetch_assoc()) $pending[] = $p;

// booking overview (counts per movie)
$overview = [];
$stmt = $conn->prepare("SELECT m.id, m.title, COUNT(b.id) AS booked_count FROM movies m LEFT JOIN bookings b ON m.id = b.movie_id GROUP BY m.id");
$stmt->execute();
$ov = $stmt->get_result();
while ($o = $ov->fetch_assoc()) $overview[$o['id']] = $o['booked_count'];

// helper
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Dashboard — Movie Booking</title>
<link rel="stylesheet" href="style.css">
<style>
body{ background: linear-gradient(to right, #e2e2e2, #c9d6ff); font-family: "Poppins", serif; color:#333; padding:24px; }
.wrapper { max-width: 1100px; margin: 0 auto; }
.header { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
.header .title { font-size:20px; font-weight:600; }
.header .actions { display:flex; gap:8px; align-items:center; }
.btn { background:#7494ec; color:#fff; border:none; padding:8px 12px; border-radius:6px; cursor:pointer; text-decoration:none; }
.btn.warn { background:#ff6b6b; }
.grid { display:grid; grid-template-columns: 1fr 380px; gap:20px; align-items:start; }
/* left column: movies */
.movies { background:#fff; padding:12px; border-radius:10px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
.movie-item { display:flex; gap:12px; padding:10px; border-bottom:1px solid #f1f1f1; align-items:center; }
.movie-item img { width:80px; height:110px; object-fit:cover; border-radius:6px; }
.movie-meta { flex:1; }
.movie-actions { display:flex; gap:6px; align-items:center; }
/* right column */
.side { background:#fff; padding:12px; border-radius:10px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
.pending-list { margin-bottom:12px; }
.pending-row { display:flex; justify-content:space-between; padding:8px 6px; border-bottom:1px solid #f4f4f4; }
/* modal */
.modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); justify-content:center; align-items:center; z-index:60; }
.modal { background:#fff; width:90%; max-width:740px; padding:14px; border-radius:10px; }
.close { float:right; color:#a42834; cursor:pointer; }
/* seat map in admin (green blocked) */
.seat-grid { display:flex; flex-direction:column; gap:8px; align-items:center; margin-top:12px; }
.seat-row { display:flex; gap:8px; }
.seat { min-width:48px; height:40px; display:flex; align-items:center; justify-content:center; border-radius:6px; background:#eee; cursor:pointer; }
.seat.taken { background:#a42834; color:white; cursor:not-allowed; }
.seat.blocked { background: #2ecc71; color: white; } /* green for maintenance */
.seat.selected { background:#7494ec; color:white; }
.message { padding:10px; border-radius:6px; margin-bottom:10px; }
.success { background:#d4edda; color:#155724; }
.error { background:#f8d7da; color:#a42834; }
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">
    <div class="title">Admin Dashboard</div>
    <div class="actions">
      <div>Welcome, <strong><?=esc($_SESSION['name'])?></strong> (Admin)</div>
      <a class="btn" href="logout.php">Logout</a>
      <button class="btn" id="openAdd">Add Movie</button>
    </div>
  </div>

  <?php foreach($messages['error'] as $e): ?>
    <div class="message error"><?=esc($e)?></div>
  <?php endforeach; ?>
  <?php foreach($messages['success'] as $s): ?>
    <div class="message success"><?=esc($s)?></div>
  <?php endforeach; ?>

  <div class="grid">
    <div class="movies">
      <h3>Movies</h3>
      <?php if(empty($movies)): ?><p>No movies yet.</p><?php endif; ?>
      <?php foreach($movies as $m): 
        $poster = !empty($m['poster_url']) ? $m['poster_url'] : 'https://via.placeholder.com/200x300?text=No+Poster';
        $booked = intval($overview[$m['id']] ?? 0);
        ?>
        <div class="movie-item" data-movie="<?=intval($m['id'])?>">
          <img src="<?=esc($poster)?>" alt="<?=esc($m['title'])?>">
          <div class="movie-meta">
            <strong><?=esc($m['title'])?></strong><br>
            <small><?=esc($m['description'])?></small>
            <div style="margin-top:8px; font-size:13px; color:#666;">
              Seats: <?=intval($m['total_seats'])?> &nbsp; • &nbsp; Booked: <?= $booked ?>
            </div>
          </div>
          <div class="movie-actions">
            <button class="btn editBtn" data-id="<?=intval($m['id'])?>" data-title="<?=esc($m['title'])?>" data-desc="<?=esc($m['description'])?>" data-poster="<?=esc($m['poster_url'])?>" data-total="<?=intval($m['total_seats'])?>">Edit</button>
            <form method="post" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?=esc($_SESSION['csrf_token'])?>">
              <input type="hidden" name="movie_id" value="<?=intval($m['id'])?>">
              <button type="submit" name="delete_movie" class="btn warn" onclick="return confirm('Delete this movie?')">Delete</button>
            </form>
            <button class="btn" onclick="openBlockModal(<?=intval($m['id'])?>, <?=intval($m['total_seats'])?>)">Block Seats</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="side">
      <div class="pending-list">
        <h4>Pending Admin Requests</h4>
        <?php if(empty($pending)): ?><p>No pending requests.</p><?php endif; ?>
        <?php foreach($pending as $p): ?>
          <div class="pending-row">
            <div><?=esc($p['name'])?><br><small><?=esc($p['email'])?></small></div>
            <div>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?=esc($_SESSION['csrf_token'])?>">
                <input type="hidden" name="user_id" value="<?=intval($p['id'])?>">
                <button name="approve_admin" class="btn">Approve</button>
              </form>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?=esc($_SESSION['csrf_token'])?>">
                <input type="hidden" name="user_id" value="<?=intval($p['id'])?>">
                <button name="reject_admin" class="btn warn">Reject</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div>
        <h4>Booking Overview</h4>
        <table style="width:100%;">
          <thead><tr><th>Movie</th><th style="text-align:right">Booked</th></tr></thead>
          <tbody>
            <?php foreach($movies as $m): ?>
              <tr><td><?=esc($m['title'])?></td><td style="text-align:right"><?=intval($overview[$m['id']] ?? 0)?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>

<!-- ADD / EDIT MODAL -->
<div class="modal-bg" id="modalBg">
  <div class="modal">
    <div class="top">
      <h3 id="modalTitle">Add Movie</h3>
      <div class="close" id="closeModal">X</div>
    </div>

    <form id="movieForm" method="post">
      <input type="hidden" name="csrf_token" value="<?=esc($_SESSION['csrf_token'])?>">
      <input type="hidden" name="movie_id" id="movie_id" value="">
      <div style="display:flex;flex-direction:column;gap:8px;">
        <label>Title <input type="text" name="title" id="title" required></label>
        <label>Description <textarea name="description" id="description" rows="3"></textarea></label>
        <label>Poster URL <input type="url" name="poster_url" id="poster_url"></label>
        <label>Total Seats
          <select name="total_seats" id="total_seats">
            <option value="20">20 (4x5)</option>
            <option value="15">15 (3x5)</option>
          </select>
        </label>

        <div style="display:flex;gap:8px;">
          <button type="submit" name="add_movie" class="btn" id="submitAdd">Add Movie</button>
          <button type="submit" name="edit_movie" class="btn" id="submitEdit" style="display:none;">Save Changes</button>
        </div>
      </div>
    </form>

  </div>
</div>

<!-- SEAT BLOCK MODAL -->
<div class="modal-bg" id="blockModalBg">
  <div class="modal">
    <div class="top">
      <h3 id="blockTitle">Block seats</h3>
      <div class="close" id="closeBlockModal">X</div>
    </div>

    <div id="blockBody">
      <div id="blockScreen" class="screen" style="display:block;">SCREEN</div>
      <div id="blockSeatArea"></div>
      <p style="margin-top:12px;"><small>Green = blocked (maintenance). Red = taken. Click a green/empty seat to toggle blocked state.</small></p>
    </div>

  </div>
</div>

<script>
// modal logic
const modalBg = document.getElementById('modalBg');
const blockModalBg = document.getElementById('blockModalBg');
document.getElementById('openAdd').addEventListener('click', ()=>{
  document.getElementById('modalTitle').innerText='Add Movie';
  document.getElementById('movieForm').reset();
  document.getElementById('movie_id').value='';
  document.getElementById('submitAdd').style.display='inline-block';
  document.getElementById('submitEdit').style.display='none';
  modalBg.style.display='flex';
});
document.getElementById('closeModal').addEventListener('click', ()=>modalBg.style.display='none');
modalBg.addEventListener('click',(e)=>{ if(e.target===modalBg) modalBg.style.display='none'; });

// open edit
document.querySelectorAll('.editBtn').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    modalBg.style.display='flex';
    document.getElementById('modalTitle').innerText='Edit Movie';
    document.getElementById('movie_id').value = btn.dataset.id;
    document.getElementById('title').value = btn.dataset.title;
    document.getElementById('description').value = btn.dataset.desc;
    document.getElementById('poster_url').value = btn.dataset.poster;
    document.getElementById('total_seats').value = btn.dataset.total;
    document.getElementById('submitAdd').style.display='none';
    document.getElementById('submitEdit').style.display='inline-block';
  });
});

// block modal open
function openBlockModal(movieId, totalSeats){
  blockModalBg.style.display='flex';
  document.getElementById('blockTitle').innerText = 'Block seats — movie #' + movieId;
  loadBlockSeats(movieId, totalSeats);
}
document.getElementById('closeBlockModal').addEventListener('click', ()=>blockModalBg.style.display='none');
blockModalBg.addEventListener('click',(e)=>{ if(e.target===blockModalBg) blockModalBg.style.display='none'; });

// load taken+blocked seats via AJAX
async function loadBlockSeats(movieId, total) {
  const res = await fetch('admin_ajax.php?action=fetch_seats&movie_id=' + encodeURIComponent(movieId));
  const data = await res.json();
  const taken = data.taken || [];
  const blocked = data.blocked || [];
  const area = document.getElementById('blockSeatArea');
  area.innerHTML = '';

  // determine rows (same logic as user page)
  let rows = (total===20) ? ['A','B','C','D'] : ['A','B','C'];
  const container = document.createElement('div');
  container.className = 'seat-grid';

  rows.forEach((r, rowIndex) => {
    const rowDiv = document.createElement('div');
    rowDiv.className = 'seat-row';
    for (let c = 1; c <= 5; c++) {
      const overallIndex = rowIndex*5 + c;
      if (overallIndex > total) break;
      const id = r + c;
      const seat = document.createElement('div');
      seat.className = 'seat';
      seat.textContent = id;
      seat.dataset.seat = id;
      // taken?
      if (taken.includes(id) || taken.includes(String(overallIndex))) {
        seat.classList.add('taken');
      } else if (blocked.includes(id)) {
        seat.classList.add('blocked');
        seat.addEventListener('click', ()=> toggleBlock(movieId, id, seat));
      } else {
        seat.addEventListener('click', ()=> toggleBlock(movieId, id, seat));
      }
      rowDiv.appendChild(seat);
    }
    container.appendChild(rowDiv);
  });
  area.appendChild(container);
}

async function toggleBlock(movieId, seatId, seatEl) {
  // POST to admin_ajax.php action=toggle_block
  const form = new FormData();
  form.append('action','toggle_block');
  form.append('movie_id', movieId);
  form.append('seat', seatId);
  form.append('csrf_token', '<?=esc($_SESSION['csrf_token'])?>');

  const res = await fetch('admin_ajax.php', { method:'POST', body: form });
  const data = await res.json();
  if (data.error) { alert(data.error); return; }

  if (data.status === 'blocked') {
    seatEl.classList.add('blocked');
  } else if (data.status === 'unblocked') {
    seatEl.classList.remove('blocked');
  }
}
</script>
</body>
</html>
