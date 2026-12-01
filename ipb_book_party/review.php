<?php
include 'koneksi.php';

// Generate ID Review otomatis berikutnya
$res_max = pg_query($conn, "SELECT MAX(CAST(SUBSTRING(reviewid FROM 4) AS INTEGER)) AS max_angka FROM review WHERE reviewid LIKE 'REV%'");
$row_max = pg_fetch_assoc($res_max);
$angka_terakhir = ($row_max && $row_max['max_angka']) ? (int) $row_max['max_angka'] : 0;
$id_otomatis = "REV" . str_pad($angka_terakhir + 1, 2, "0", STR_PAD_LEFT);

// Proses Tambah Review (CREATE)
if (isset($_POST['tambah'])) {
    $rev_id = $_POST['reviewid'];
    $wr_id = $_POST['weekreadid'];
    $mbr_id = $_POST['memberid'];
    $buku_id = $_POST['bukuid'];
    $isi = $_POST['isireview'];

    pg_query_params($conn, "INSERT INTO review (reviewid, weekreadid, memberid, bukuid, isireview) VALUES ($1, $2, $3, $4, $5)", [$rev_id, $wr_id, $mbr_id, $buku_id, $isi]);
    header("Location: review.php");
    exit;
}

// Proses Update Review (UPDATE)
if (isset($_POST['update'])) {
    $rev_id = $_POST['reviewid'];
    $wr_id = $_POST['weekreadid'];
    $mbr_id = $_POST['memberid'];
    $buku_id = $_POST['bukuid'];
    $isi = $_POST['isireview'];

    pg_query_params($conn, "UPDATE review SET weekreadid = $1, memberid = $2, bukuid = $3, isireview = $4 WHERE reviewid = $5", [$wr_id, $mbr_id, $buku_id, $isi, $rev_id]);
    header("Location: review.php");
    exit;
}

// Proses Hapus Review (DELETE)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    pg_query_params($conn, "DELETE FROM review WHERE reviewid = $1", [$id]);
    header("Location: review.php");
    exit;
}

// Cek mode Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $res_edit = pg_query_params($conn, "SELECT * FROM review WHERE reviewid = $1", [$id_edit]);
    $edit_data = pg_fetch_assoc($res_edit);
}

// Fitur Pencarian Review
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $query_review = pg_query_params($conn, "
        SELECT r.reviewid, wr.tanggal, m.namamember, b.judulbuku, r.isireview
        FROM review r
        JOIN weekly_reading wr ON r.weekreadid = wr.weekreadid
        JOIN member m ON r.memberid = m.memberid
        JOIN buku b ON r.bukuid = b.bukuid
        WHERE m.namamember ILIKE $1 OR b.judulbuku ILIKE $1 OR r.isireview ILIKE $1
        ORDER BY r.reviewid ASC
    ", ['%' . $cari . '%']);
} else {
    $query_review = pg_query($conn, "
        SELECT r.reviewid, wr.tanggal, m.namamember, b.judulbuku, r.isireview
        FROM review r
        JOIN weekly_reading wr ON r.weekreadid = wr.weekreadid
        JOIN member m ON r.memberid = m.memberid
        JOIN buku b ON r.bukuid = b.bukuid
        ORDER BY r.reviewid ASC
    ");
}

$list_wr = pg_query($conn, "SELECT weekreadid, tanggal, lokasi FROM weekly_reading ORDER BY weekreadid ASC");
$list_member = pg_query($conn, "SELECT memberid, namamember FROM member ORDER BY memberid ASC");
$list_buku = pg_query($conn, "SELECT bukuid, judulbuku FROM buku ORDER BY bukuid ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Buku - IPB Book Party</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; background-color: #f3f6f4; color: #1e272e; display: flex; flex-direction: column; min-height: 100vh; }

        /* Full-Width Sticky Top Navbar */
        .topbar { background: linear-gradient(135deg, #163518, #275635); color: white; position: sticky; top: 0; z-index: 100; box-shadow: 0 3px 12px rgba(0,0,0,0.1); }
        .topbar-inner { max-width: 1440px; margin: 0 auto; padding: 13px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; }
        .brand h1 { margin: 0; font-size: 19px; font-weight: 800; letter-spacing: -0.2px; }
        .brand p { margin: 2px 0 0 0; opacity: 0.82; font-size: 11.5px; font-weight: 500; }
        nav { display: flex; gap: 6px; flex-wrap: wrap; }
        nav a { color: #d8e6dc; text-decoration: none; padding: 7px 14px; border-radius: 7px; font-weight: 600; font-size: 13.5px; transition: 0.2s; }
        nav a:hover, nav a.active { background: rgba(255,255,255,0.18); color: white; }

        /* Kontainer Utama */
        .main-wrap { max-width: 1440px; width: 100%; margin: 0 auto; padding: 22px 28px 40px 28px; flex: 1; }

        /* Toolbar Atas */
        .page-toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
        .toolbar-title h2 { margin: 0; font-size: 20px; font-weight: 800; color: #163518; }
        .toolbar-title p { margin: 2px 0 0 0; font-size: 13px; color: #636e72; }
        .toolbar-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }

        .search-box { display: flex; gap: 8px; }
        .search-box input { width: 250px; background: white; padding: 9px 13px; border: 1px solid #d1d8d4; border-radius: 8px; font-size: 13.5px; font-family: inherit; }
        .search-box input:focus { outline: none; border-color: #275635; box-shadow: 0 0 0 3px rgba(39, 86, 53, 0.12); }
        .search-box a { background: #dfe6e9; color: #2d3436; text-decoration: none; padding: 9px 13px; border-radius: 8px; font-size: 13px; font-weight: 600; }

        .btn-primary { background: #275635; color: white; padding: 9px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 13px; font-family: inherit; transition: 0.2s; }
        .btn-primary:hover { background: #163518; }
        .btn-toggle-form { background: #163518; color: white; padding: 9px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 13px; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-toggle-form:hover { background: #275635; }
        .btn-batal { background: #95a5a6; color: white; padding: 9px 14px; text-decoration: none; border-radius: 8px; font-size: 13px; font-weight: 600; margin-left: 6px; display: inline-block; }

        /* Collapsible Form Card */
        .form-drawer { display: <?= $edit_data ? 'block' : 'none'; ?>; background: white; padding: 18px 22px; border-radius: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); border: 1px solid #c3dfd0; border-left: 5px solid #275635; margin-bottom: 20px; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .form-drawer h3 { margin: 0 0 14px 0; font-size: 16px; color: #163518; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 12px; }
        label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; color: #444; }
        .form-drawer input, .form-drawer textarea { width: 100%; padding: 8px 11px; border: 1px solid #d1d8d4; border-radius: 7px; font-size: 13.5px; font-family: inherit; }
        .form-drawer input[readonly] { background-color: #eef2f0; color: #555; font-weight: 700; }

        /* Table Card */
        .card { background: white; padding: 18px 22px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid #e2e8e4; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 14px; border-bottom: 1px solid #eaeaea; text-align: left; font-size: 13.5px; }
        th { background-color: #f8faf9; color: #163518; font-weight: 700; border-top: 1px solid #eaeaea; }
        tr:hover { background-color: #f9fbfa; }
        .badge-id { background: #e8f3ec; color: #163518; padding: 3px 8px; border-radius: 6px; font-weight: 700; font-size: 12px; }
        .btn-edit { background: #fef5e7; color: #d35400; border: 1px solid #f5cba7; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 12px; margin-right: 5px; display: inline-block; margin-bottom: 3px; }
        .btn-hapus { background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 12px; display: inline-block; }

        /* Footer */
        footer { background: #163518; color: #c8dcd0; padding: 18px 28px; font-size: 12.5px; margin-top: auto; }
        .footer-inner { max-width: 1440px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .footer-inner strong { color: white; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <h1>IPB Book Party</h1>
            <p>Sistem Informasi Komunitas Literasi, Ulasan Buku & Kolaborasi</p>
        </div>
        <nav>
            <a href="index.php">Beranda</a>
            <a href="weekly_reading.php">Weekly Reading</a>
            <a href="buku.php">Koleksi Buku</a>
            <a href="member.php">Data Member</a>
            <a href="review.php" class="active">Review Buku</a>
            <a href="kolaborasi.php">Kolaborasi</a>
        </nav>
    </div>
</div>

<div class="main-wrap">
    <div class="page-toolbar">
        <div class="toolbar-title">
            <h2>Daftar Ulasan Buku Member</h2>
            <p>Catatan kesan, rangkuman, dan diskusi buku dari sesi Weekly Reading</p>
        </div>
        <div class="toolbar-actions">
            <form method="GET" class="search-box">
                <input type="text" name="cari" placeholder="Cari member, buku, atau isi..." value="<?= htmlspecialchars($cari); ?>">
                <button type="submit" class="btn-primary">Cari</button>
                <?php if ($cari !== '') : ?>
                    <a href="review.php">Reset</a>
                <?php endif; ?>
            </form>
            <button type="button" class="btn-toggle-form" onclick="toggleForm()">
                <?= $edit_data ? '✏️ Mode Edit Aktif' : '➕ Tulis Review'; ?>
            </button>
        </div>
    </div>

    <div id="formDrawer" class="form-drawer">
        <h3><?= $edit_data ? "Edit Review Buku" : "Tulis Review Buku Baru"; ?></h3>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>ID Review (Otomatis)</label>
                    <input type="text" name="reviewid" value="<?= $edit_data ? htmlspecialchars($edit_data['reviewid']) : $id_otomatis; ?>" readonly>
                </div>
                <div>
                    <label>Sesi Weekly Reading (Ketik cari)</label>
                    <input list="daftar_wr" name="weekreadid" placeholder="Ketik tanggal atau lokasi..." value="<?= $edit_data ? htmlspecialchars($edit_data['weekreadid']) : ''; ?>" required>
                    <datalist id="daftar_wr">
                        <?php while ($wr = pg_fetch_assoc($list_wr)) : ?>
                            <option value="<?= htmlspecialchars($wr['weekreadid']); ?>">
                                <?= htmlspecialchars($wr['tanggal'] . " - " . $wr['lokasi']); ?>
                            </option>
                        <?php endwhile; ?>
                    </datalist>
                </div>
                <div>
                    <label>Nama Member (Ketik cari)</label>
                    <input list="daftar_member" name="memberid" placeholder="Ketik nama atau ID member..." value="<?= $edit_data ? htmlspecialchars($edit_data['memberid']) : ''; ?>" required>
                    <datalist id="daftar_member">
                        <?php while ($m = pg_fetch_assoc($list_member)) : ?>
                            <option value="<?= htmlspecialchars($m['memberid']); ?>">
                                <?= htmlspecialchars($m['namamember']); ?>
                            </option>
                        <?php endwhile; ?>
                    </datalist>
                </div>
                <div>
                    <label>Judul Buku (Ketik cari)</label>
                    <input list="daftar_buku" name="bukuid" placeholder="Ketik judul atau ID buku..." value="<?= $edit_data ? htmlspecialchars($edit_data['bukuid']) : ''; ?>" required>
                    <datalist id="daftar_buku">
                        <?php while ($b = pg_fetch_assoc($list_buku)) : ?>
                            <option value="<?= htmlspecialchars($b['bukuid']); ?>">
                                <?= htmlspecialchars($b['judulbuku']); ?>
                            </option>
                        <?php endwhile; ?>
                    </datalist>
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Isi Ulasan (Review)</label>
                <textarea name="isireview" rows="2" placeholder="Tuliskan pendapat atau rangkuman menarik dari buku ini..." required><?= $edit_data ? htmlspecialchars($edit_data['isireview']) : ''; ?></textarea>
            </div>

            <?php if ($edit_data) : ?>
                <button type="submit" name="update" class="btn-primary">Update Review</button>
                <a class="btn-batal" href="review.php">Batal</a>
            <?php else : ?>
                <button type="submit" name="tambah" class="btn-primary">Kirim Review</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <table>
            <tr>
                <th>ID</th>
                <th>Tanggal Sesi</th>
                <th>Nama Member</th>
                <th>Judul Buku</th>
                <th>Isi Review</th>
                <th>Aksi</th>
            </tr>
            <?php if (pg_num_rows($query_review) == 0) : ?>
                <tr><td colspan="6" style="text-align:center; color:#888;">Ulasan tidak ditemukan.</td></tr>
            <?php else : ?>
                <?php while ($row = pg_fetch_assoc($query_review)) : ?>
                <tr>
                    <td><span class="badge-id"><?= htmlspecialchars($row['reviewid']); ?></span></td>
                    <td><?= htmlspecialchars($row['tanggal']); ?></td>
                    <td><strong><?= htmlspecialchars($row['namamember']); ?></strong></td>
                    <td><?= htmlspecialchars($row['judulbuku']); ?></td>
                    <td><?= htmlspecialchars($row['isireview']); ?></td>
                    <td style="white-space: nowrap;">
                        <a class="btn-edit" href="review.php?edit=<?= urlencode($row['reviewid']); ?>">Edit</a>
                        <a class="btn-hapus" href="review.php?hapus=<?= urlencode($row['reviewid']); ?>" onclick="return confirm('Hapus review ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </table>
    </div>
</div>

<footer>
    <div class="footer-inner">
        <div><strong>IPB Book Party</strong> — Sistem Informasi Komunitas Literasi Kampus</div>
        <div>Dibangun dengan PHP & PostgreSQL</div>
    </div>
</footer>

<script>
function toggleForm() {
    const drawer = document.getElementById('formDrawer');
    drawer.style.display = (drawer.style.display === 'block') ? 'none' : 'block';
}
</script>

</body>
</html>