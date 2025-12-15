<?php
session_start();
require_once 'config.php';

// SECURITY: Only allow logged-in users
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

// Load user ID if not stored
if (!isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $_SESSION['email']);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $_SESSION['user_id'] = $u['id'];
    if (!isset($_SESSION['name'])) $_SESSION['name'] = $u['name'];
}

$user_id = intval($_SESSION['user_id']);

// Create CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle cancel booking (user can cancel their own booking)
$history_message = '';
if (isset($_POST['cancel_booking'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token");
    }
    $booking_id = intval($_POST['booking_id']);
    // ensure it belongs to this user
    $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $history_message = "Booking cancelled.";
    } else {
        $history_message = "Could not cancel booking.";
    }
}

// Handle booking submission
$booking_error = '';
$booking_success = '';

if (isset($_POST['book'])) {

    // CSRF VALIDATION
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token");
    }

    if (empty($_POST['seats'])) {
        $booking_error = "Please select at least one seat.";
    } else {
        $movie_id = intval($_POST['movie_id']);
        // seats sent as CSV like "A1,B3"
        $seat_numbers = array_filter(array_map('trim', explode(",", $_POST['seats'])));

        if (empty($seat_numbers)) {
            $booking_error = "Please select valid seats.";
        } else {
            // Prepare placeholders for string seat numbers
            $placeholders = implode(',', array_fill(0, count($seat_numbers), '?'));
            // build types: one i for movie_id then s for each seat
            $types = 'i' . str_repeat('s', count($seat_numbers));
            $sql = "SELECT seat_number FROM bookings WHERE movie_id = ? AND seat_number IN ($placeholders)";
            $stmt = $conn->prepare($sql);

            // bind params dynamically (movie_id + seat strings)
            $bind_params = array_merge([ $movie_id ], $seat_numbers);
            // build references for bind_param
            $refs = [];
            $refs[] = & $types;
            foreach ($bind_params as $k => $v) {
                $refs[] = & $bind_params[$k];
            }
            // call_user_func_array with mysqli_stmt::bind_param
            $tmp = array_merge([$stmt, 'bind_param'], $refs);
            // Use the proper call via reflection
            call_user_func_array([$stmt, 'bind_param'], $refs);

            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows > 0) {
                $taken = [];
                while ($r = $res->fetch_assoc()) $taken[] = $r['seat_number'];
                $booking_error = "Some selected seats are already taken: " . implode(', ', $taken);
            } else {
                // Insert bookings (seat_number stored as string)
                $stmt = $conn->prepare("INSERT INTO bookings (user_id, movie_id, seat_number) VALUES (?, ?, ?)");
                foreach ($seat_numbers as $seat) {
                    $s = $seat; // string like "A1"
                    $stmt->bind_param("iis", $user_id, $movie_id, $s); // note we store as string; s param works with "i i s" but using "iis" requires seat param be string - PHP will convert
                    $stmt->execute();
                }
                $booking_success = "Booking successful for seats: " . implode(', ', $seat_numbers);
            }
        }
    }
}

// Fetch movies (including poster_url)
$movies = [];
$res = $conn->query("SELECT id, title, description, total_seats, poster_url FROM movies");
while ($row = $res->fetch_assoc()) {
    $movies[] = $row;
}

// Fetch user booking history
$history = [];
$stmt = $conn->prepare("SELECT b.id AS booking_id, b.seat_number, b.booking_time, m.title, m.id AS movie_id
                        FROM bookings b
                        JOIN movies m ON m.id = b.movie_id
                        WHERE b.user_id = ?
                        ORDER BY b.booking_time DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$hres = $stmt->get_result();
while ($hr = $hres->fetch_assoc()) $history[] = $hr;

function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>User Dashboard — Movie Booking</title>
<link rel="stylesheet" href="style.css">
<style>
/* Use your original login background */
body {
  display: block;
  min-height: 100vh;
  background: linear-gradient(to right, #e2e2e2, #c9d6ff);
  color: #333;
  font-family: "Poppins", serif;
  padding: 30px 15px;
}
.wrapper {
  max-width: 1100px;
  margin: 0 auto;
}
/* Header */
.header {
  display:flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}
.header .welcome {
  font-size: 18px;
}
.header a.logout {
  color: #fff;
  background: #7494ec;
  padding: 8px 12px;
  border-radius: 6px;
  text-decoration: none;
}
.header a.logout:hover { background:#6884d3; }

/* Movie grid */
.movie-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}
.movie-card {
  background: #fff;
  border-radius: 10px;
  padding: 14px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.08);
  display:flex;
  flex-direction:column;
}
.movie-card .poster {
  width:100%;
  height: 220px;
  object-fit: cover;
  border-radius: 8px;
  margin-bottom: 12px;
}
.movie-card h3 { margin:0 0 8px 0; font-size: 20px; color:#222; }
.movie-card p { margin:0 0 12px 0; color:#444; font-size:14px; flex:1; }

/* Buttons */
.btn {
  display:inline-block;
  background: #7494ec;
  color:#fff;
  border:none;
  padding:10px 12px;
  border-radius:6px;
  cursor:pointer;
  text-decoration:none;
  text-align:center;
}
.btn:hover { background:#6884d3; }

/* Modal */
.modal-bg {
  display:none;
  position:fixed;
  inset:0;
  background: rgba(0,0,0,0.6);
  justify-content:center;
  align-items:center;
  z-index:50;
}
.modal {
  background:#fff;
  width:90%;
  max-width:720px;
  border-radius:10px;
  padding:18px;
  color:#222;
}
.modal .top { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
.close-btn { cursor:pointer; color:#a42834; font-weight:bold; }

/* Seat map */
.screen { background:#ddd; padding:8px; text-align:center; border-radius:6px; margin-bottom:12px; font-weight:600;}
.seat-grid { display:grid; gap:8px; justify-items:center; }
.seat-row { display:flex; gap:8px; justify-content:center; }
.seat {
  min-width:44px;
  height:38px;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  border-radius:6px;
  background:#eee;
  cursor:pointer;
  user-select:none;
}
.seat.taken { background:#a42834; color:#fff; cursor:not-allowed; }
.seat.selected { background:#7494ec; color:#fff; }

/* Booking history */
.history {
  margin-top:25px;
  background:#fff;
  padding:12px;
  border-radius:10px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.06);
}
.history h3 { margin:0 0 10px 0; }
.history table { width:100%; border-collapse:collapse; }
.history th, .history td { text-align:left; padding:8px 6px; border-bottom:1px solid #eee; }
.cancel-btn { background:#ff6b6b; padding:6px 8px; border-radius:6px; color:#fff; border:none; cursor:pointer; }
.cancel-btn:hover { opacity:0.9; }
.message { margin-bottom:12px; padding:8px 10px; border-radius:6px; }
.success { background:#d4edda; color:#155724; }
.error { background:#f8d7da; color:#a42834; }
@media (max-width:600px){
  .seat { min-width:36px; height:32px; font-size:14px; }
}
</style>
</head>
<body>
<div class="wrapper">

  <div class="header">
    <div class="welcome">Welcome, <strong><?=esc($_SESSION['name'])?></strong> (User)</div>
    <div><a class="logout" href="logout.php">Logout</a></div>
  </div>

  <?php if(!empty($booking_error)): ?>
    <div class="message error"><?=esc($booking_error)?></div>
  <?php endif; ?>
  <?php if(!empty($booking_success)): ?>
    <div class="message success"><?=esc($booking_success)?></div>
  <?php endif; ?>
  <?php if(!empty($history_message)): ?>
    <div class="message success"><?=esc($history_message)?></div>
  <?php endif; ?>

  <h2>Now Showing</h2>

  <div class="movie-grid">
    <?php if(empty($movies)): ?>
      <div class="movie-card"><p>No movies available right now.</p></div>
    <?php endif; ?>

    <?php foreach($movies as $m): 
        // poster URL fallback
        $poster = !empty($m['poster_url']) ? $m['poster_url'] : 'https://via.placeholder.com/450x650?text=No+Poster';
        ?>
      <div class="movie-card">
        <img class="poster" src="<?=esc($poster)?>" alt="<?=esc($m['title'])?> poster">
        <h3><?=esc($m['title'])?></h3>
        <p><?=esc($m['description'])?></p>
        <div style="display:flex;gap:8px;align-items:center;">
          <button class="btn openModal" 
                  data-id="<?=intval($m['id'])?>" 
                  data-title="<?=esc($m['title'])?>" 
                  data-total="<?=intval($m['total_seats'])?>">Book Seats</button>
          <div style="margin-left:auto; font-size:13px; color:#666;">Seats: <?=intval($m['total_seats'])?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Booking History -->
  <div class="history">
    <h3>Your Bookings</h3>
    <?php if(empty($history)): ?>
      <p>No bookings yet.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>Movie</th><th>Seat</th><th>Booked At</th><th></th></tr></thead>
        <tbody>
        <?php foreach($history as $h): ?>
          <tr>
            <td><?=esc($h['title'])?></td>
            <td><?=esc($h['seat_number'])?></td>
            <td><?=esc($h['booking_time'])?></td>
            <td>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?=esc($_SESSION['csrf_token'])?>">
                <input type="hidden" name="booking_id" value="<?=intval($h['booking_id'])?>">
                <button type="submit" name="cancel_booking" class="cancel-btn" onclick="return confirm('Cancel this booking?')">Cancel</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

</div>

<!-- Modal -->
<div class="modal-bg" id="modalBg">
  <div class="modal" role="dialog" aria-modal="true">
    <div class="top">
      <div id="modalTitle">Select seats</div>
      <div class="close-btn" id="closeModal">X</div>
    </div>

    <div id="modalBody">
      <div id="screenLabel" class="screen">SCREEN</div>
      <div id="seatArea"></div>

      <form method="post" style="margin-top:12px;">
        <input type="hidden" name="movie_id" id="movieIdInput">
        <input type="hidden" name="seats" id="seatsInput">
        <input type="hidden" name="csrf_token" value="<?=esc($_SESSION['csrf_token'])?>">
        <button type="submit" name="book" class="btn">Confirm booking</button>
      </form>
    </div>
  </div>
</div>

<script>
// utilities
const modalBg = document.getElementById('modalBg');
const seatArea = document.getElementById('seatArea');
const seatsInput = document.getElementById('seatsInput');
const movieIdInput = document.getElementById('movieIdInput');

function closeModal(){ modalBg.style.display='none'; seatArea.innerHTML=''; seatsInput.value=''; }

// open modal and build layout
document.querySelectorAll('.openModal').forEach(btn=>{
  btn.addEventListener('click', async () => {
    const movieId = btn.dataset.id;
    const title = btn.dataset.title;
    const total = parseInt(btn.dataset.total,10);

    document.getElementById('modalTitle').innerText = 'Select seats for: ' + title;
    movieIdInput.value = movieId;

    // determine layout: 20 -> 4x5 (A-D x 1-5), 15 -> 3x5 (A-C x 1-5)
    let rows;
    if (total === 20) rows = ['A','B','C','D'];
    else if (total === 15) rows = ['A','B','C'];
    else {
      // fallback: compute rows of 5
      const chunk = 5;
      const rcount = Math.ceil(total / chunk);
      rows = Array.from({length: rcount}, (_,i)=>String.fromCharCode(65+i));
    }

    // get taken seats via AJAX
    const resp = await fetch('load_taken_seats.php?movie_id=' + encodeURIComponent(movieId));
    const taken = await resp.json(); // array of strings like "A1","B3" or "3" (legacy)

    // build seat map
    seatArea.innerHTML = '';
    const container = document.createElement('div');
    container.className = 'seat-grid';
    rows.forEach(r=>{
      const rowDiv = document.createElement('div');
      rowDiv.className = 'seat-row';
      for (let c=1; c<=5; c++){
        const seatId = r + c;
        // stop if seat would exceed total (in case custom total)
        const indexNumber = (rows.indexOf(r) * 5) + c;
        if (indexNumber > total) break;

        const seat = document.createElement('div');
        seat.className = 'seat';
        seat.textContent = seatId;
        seat.dataset.seat = seatId;

        // mark taken if in taken array (compare as strings)
        if (taken.includes(seatId) || taken.includes(String(indexNumber))) {
          seat.classList.add('taken');
        } else {
          seat.addEventListener('click', ()=>{
            seat.classList.toggle('selected');
            const selected = Array.from(document.querySelectorAll('.seat.selected')).map(s=>s.dataset.seat);
            seatsInput.value = selected.join(',');
          });
        }
        rowDiv.appendChild(seat);
      }
      container.appendChild(rowDiv);
    });
    seatArea.appendChild(container);

    modalBg.style.display = 'flex';
  });
});

document.getElementById('closeModal').addEventListener('click', closeModal);
modalBg.addEventListener('click', (e)=> { if (e.target === modalBg) closeModal(); });
</script>
</body>
</html>
