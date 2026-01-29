<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "one_php_app");

/* ===== AUTH ===== */
if (isset($_POST['register'])) {
  $u = $_POST['username'];
  $p = password_hash($_POST['password'], PASSWORD_DEFAULT);
  mysqli_query($conn, "INSERT INTO users VALUES(NULL,'$u','$p')");
}

if (isset($_POST['login'])) {
  $u = $_POST['username'];
  $p = $_POST['password'];
  $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$u'");
  $d = mysqli_fetch_assoc($q);
  if ($d && password_verify($p, $d['password'])) {
    $_SESSION['user'] = $d;
  }
}

if (isset($_GET['logout'])) {
  session_destroy();
  header("Location:index.php");
  exit;
}

/* ===== TRANSAKSI ===== */
if (isset($_POST['tambah'])) {
  $uid = $_SESSION['user']['id'];
  $j = $_POST['jenis'];
  $n = abs($_POST['jumlah']);
  $tgl = date('Y-m-d');
  mysqli_query($conn, "INSERT INTO transaksi VALUES(NULL,$uid,'$j',$n,'$tgl')");
}

if (isset($_GET['hapus'])) {
  mysqli_query($conn, "DELETE FROM transaksi WHERE id=" . $_GET['hapus']);
  header("Location:index.php");
  exit;
}

if (isset($_GET['hapus_semua'])) {
  $uid = $_SESSION['user']['id'];
  mysqli_query($conn, "DELETE FROM transaksi WHERE user_id=$uid");
  header("Location:index.php");
  exit;
}
?>
<!DOCTYPE html>
<html>

<head>
  <title>Finance Tracker</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap');

    * {
      box-sizing: border-box
    }

    body {
      margin: 0;
      min-height: 100vh;
      padding-bottom: 60px;
      background: linear-gradient(180deg, #f1f5f9, #e2e8f0);
      font-family: Inter;
      color: #0f172a;
    }

    /* ===== LANDING ===== */
    .landing {
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 60px;
      padding: 40px;
    }

    .hero {
      max-width: 420px
    }

    .hero h1 {
      font-size: 36px;
      margin: 0;
      line-height: 1.2;
    }

    .hero h1 span {
      color: #2563eb
    }

    .hero p {
      margin: 15px 0 25px;
      color: #475569;
      font-size: 15px;
    }

    .hero ul {
      padding-left: 18px;
      color: #475569;
      font-size: 14px;
    }

    .hero li {
      margin: 8px 0
    }

    /* ===== CARD ===== */
    .card {
      width: 380px;
      background: #fff;
      border-radius: 18px;
      padding: 25px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, .08);
    }

    .card h2 {
      text-align: center;
      margin: 0
    }

    .card p {
      text-align: center;
      color: #64748b;
      font-size: 13px;
      margin: 8px 0 18px
    }

    input,
    select,
    button {
      width: 100%;
      padding: 11px;
      border-radius: 10px;
      border: 1px solid #cbd5e1;
      margin: 6px 0;
    }

    input,
    select {
      background: #f8fafc
    }

    button {
      background: #2563eb;
      color: #fff;
      font-weight: 600;
      border: none;
      cursor: pointer;
    }

    button.secondary {
      background: #64748b
    }

    /* ===== DASHBOARD ===== */
    .container {
      display: flex;
      justify-content: center;
      padding: 40px;
    }

    .stats {
      display: flex;
      gap: 10px;
      margin: 15px 0;
    }

    .stat {
      flex: 1;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      padding: 12px;
      border-radius: 12px;
      text-align: center;
    }

    .balance {
      color: #2563eb
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
      font-size: 13px;
    }

    th,
    td {
      padding: 8px;
      border-bottom: 1px solid #e5e7eb;
      text-align: center;
    }

    .logout {
      text-align: center;
      margin-top: 15px
    }

    .hapus-all {
      color: #dc2626;
      font-weight: 600
    }

    canvas {
      margin-top: 15px
    }

    /* ===== FOOTER ===== */
    footer {
      position: fixed;
      bottom: 0;
      left: 0;
      width: 100%;
      padding: 10px 0;
      text-align: center;
      font-size: 12px;
      color: #94a3b8;
      letter-spacing: .6px;
    }

    footer span {
      font-weight: 300
    }

    @media(max-width:900px) {
      .landing {
        flex-direction: column;
        text-align: center
      }

      .hero ul {
        text-align: left;
        display: inline-block
      }
    }
  </style>
</head>

<body>

  <?php if (!isset($_SESSION['user'])) { ?>
    <div class="landing">
      <div class="hero">
        <h1>Kelola Keuangan<br><span>Lebih Rapi & Tenang</span></h1>
        <p>Aplikasi pencatatan keuangan pribadi yang simpel dan aman.</p>
        <ul>
          <li>✔ Catat pemasukan & pengeluaran</li>
          <li>✔ Saldo real-time</li>
          <li>✔ Grafik otomatis</li>
          <li>✔ Sistem login aman</li>
        </ul>
      </div>

      <div class="card">
        <h2>Masuk Akun</h2>
        <p>Login atau daftar akun baru</p>
        <form method="POST">
          <input name="username" placeholder="Username" required>
          <input type="password" name="password" placeholder="Password" required>
          <button name="login">Login</button>
          <button class="secondary" name="register">Register</button>
        </form>
      </div>
    </div>

  <?php } else {
    $uid = $_SESSION['user']['id'];
    $in = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah)t FROM transaksi WHERE user_id=$uid AND jenis='Masuk'"))['t'] ?? 0;
    $out = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah)t FROM transaksi WHERE user_id=$uid AND jenis='Keluar'"))['t'] ?? 0;
    $saldo = $in - $out;
    $data = mysqli_query($conn, "SELECT * FROM transaksi WHERE user_id=$uid ORDER BY id DESC");
    ?>

    <div class="container">
      <div class="card" style="width:460px">
        <h2>Dashboard</h2>
        <p><?= $_SESSION['user']['username'] ?></p>

        <div class="stats">
          <div class="stat">Masuk<br><b>Rp <?= number_format($in) ?></b></div>
          <div class="stat">Keluar<br><b>Rp <?= number_format($out) ?></b></div>
          <div class="stat">Saldo<br><b class="balance">Rp <?= number_format($saldo) ?></b></div>
        </div>

        <form method="POST">
          <select name="jenis">
            <option>Masuk</option>
            <option>Keluar</option>
          </select>
          <input type="number" name="jumlah" placeholder="Jumlah uang" required>
          <button name="tambah">Tambah Transaksi</button>
        </form>

        <canvas id="chart"></canvas>

        <table>
          <tr>
            <th>Jenis</th>
            <th>Jumlah</th>
            <th>Aksi</th>
          </tr>
          <?php while ($r = mysqli_fetch_assoc($data)) { ?>
            <tr>
              <td><?= $r['jenis'] ?></td>
              <td>Rp <?= number_format($r['jumlah']) ?></td>
              <td><a style="color:#dc2626" href="?hapus=<?= $r['id'] ?>">Hapus</a></td>
            </tr>
          <?php } ?>
        </table>

        <div class="logout">
          <a class="hapus-all" href="?hapus_semua=1">Hapus Semua Riwayat</a><br><br>
          <a href="?logout" style="color:#2563eb">Logout</a>
        </div>
      </div>
    </div>

    <script>
      new Chart(chart, {
        type: 'doughnut',
        data: {
          labels: [ 'Masuk', 'Keluar' ],
          datasets: [ { data: [ <?= $in ?>, <?= $out ?> ] } ]
        }
      });
    </script>

  <?php } ?>

  <footer>
    <span>© <?= date('Y') ?> PRESENTED BY hanan,kresno,alfito</span>
  </footer>

</body>

</html>