<?php
include 'koneksi.php';

// Generate ID Weekly Reading otomatis berikutnya
$res_max = pg_query($conn, "SELECT MAX(CAST(SUBSTRING(weekreadid FROM 3) AS INTEGER)) AS max_angka FROM weekly_reading WHERE weekreadid LIKE 'WR%'");
$row_max = pg_fetch_assoc($res_max);
$angka_terakhir = ($row_max && $row_max['max_angka']) ? (int) $row_max['max_angka'] : 0;
$id_otomatis = "WR" . str_pad($angka_terakhir + 1, 2, "0", STR_PAD_LEFT);

// Proses Tambah Sesi (CREATE)
if (isset($_POST['tambah'])) {
    $id = $_POST['weekreadid'];
    $tanggal = $_POST['tanggal'];
    $lokasi = $_POST['lokasi'];
    $link_dok = trim($_POST['link_dokumentasi']) !== '' ? trim($_POST['link_dokumentasi']) : null;

    pg_query_params($conn, "INSERT INTO weekly_reading (weekreadid, tanggal, lokasi, link_dokumentasi) VALUES ($1, $2, $3, $4)", [$id, $tanggal, $lokasi, $link_dok]);
    header("Location: weekly_reading.php");
    exit;
}

// Proses Update Sesi (UPDATE)
if (isset($_POST['update'])) {
    $id = $_POST['weekreadid'];
    $tanggal = $_POST['tanggal'];
    $lokasi = $_POST['lokasi'];
    $link_dok = trim($_POST['link_dokumentasi']) !== '' ? trim($_POST['link_dokumentasi']) : null;

    pg_query_params($conn, "UPDATE weekly_reading SET tanggal = $1, lokasi = $2, link_dokumentasi = $3 WHERE weekreadid = $4", [$tanggal, $lokasi, $link_dok, $id]);
    header("Location: weekly_reading.php");
    exit;
}

// Proses Hapus Sesi (DELETE)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    pg_query_params($conn, "DELETE FROM weekly_reading WHERE weekreadid = $1", [$id]);
    header("Location: weekly_reading.php");
    exit;
}

// Cek mode Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $res_edit = pg_query_params($conn, "SELECT * FROM weekly_reading WHERE weekreadid = $1", [$id_edit]);
    $edit_data = pg_fetch_assoc($res_edit);
}

// Ambil jadwal mendatang (tanggal >= hari ini) untuk papan pengumuman
$query_upcoming = pg_query($conn, "
    SELECT * FROM weekly_reading 
    WHERE tanggal >= CURRENT_DATE 
    ORDER BY tanggal ASC
");

// Fitur Pencarian Semua Sesi + Status Otomatis
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $query_wr = pg_query_params($conn, "
        SELECT *, (tanggal >= CURRENT_DATE) AS is_upcoming 
        FROM weekly_reading 
        WHERE weekreadid ILIKE $1 OR lokasi ILIKE $1 OR CAST(tanggal AS TEXT) ILIKE $1 
        ORDER BY tanggal DESC, CAST(SUBSTRING(weekreadid FROM 3) AS INTEGER) DESC
    ", ['%' . $cari . '%']);
} else {
    $query_wr = pg_query($conn, "
        SELECT *, (tanggal >= CURRENT_DATE) AS is_upcoming 
        FROM weekly_reading 
        ORDER BY tanggal DESC, CAST(SUBSTRING(weekreadid FROM 3) AS INTEGER) DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weekly Reading - IPB Book Party</title>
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

        /* Pengumuman Agenda Terdekat */
        .announce-box { background: linear-gradient(135deg, #ffffff, #f2f9f4); border: 1px solid #c3dfd0; border-left: 5px solid #275635; border-radius: 12px; padding: 16px 22px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(22, 53, 24, 0.05); }
        .announce-title { display: flex; align-items: center; gap: 8px; margin: 0 0 12px 0; color: #163518; font-size: 16px; font-weight: 800; }
        .upcoming-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; }
        .upcoming-item { background: white; border: 1px solid #d5e6dc; border-radius: 9px; padding: 12px 15px; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .upcoming-info strong { display: block; color: #163518; font-size: 14.5px; font-weight: 700; margin-bottom: 2px; }
        .upcoming-info span { font-size: 12.5px; color: #555; }
        .pill-soon { background: #275635; color: white; padding: 3px 10px; border-radius: 16px; font-size: 11px; font-weight: 700; white-space: nowrap; }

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
        .btn-batal { background: #95a5a6; color: white; padding: 9px 14px; text-decoration: none; border-radius: 8px; font-size: 13px; font-weight: 600; display: inline-block; }

        /* Collapsible Form Card */
        .form-drawer { display: <?= $edit_data ? 'block' : 'none'; ?>; background: white; padding: 18px 22px; border-radius: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); border: 1px solid #c3dfd0; border-left: 5px solid #275635; margin-bottom: 20px; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .form-drawer h3 { margin: 0 0 14px 0; font-size: 16px; color: #163518; }
        .form-grid { display: grid; grid-template-columns: 120px 175px 1fr 1.2fr auto; gap: 12px; align-items: end; }
        label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; color: #444; }
        .form-grid input { width: 100%; padding: 8px 11px; border: 1px solid #d1d8d4; border-radius: 7px; font-size: 13.5px; font-family: inherit; }
        .form-grid input[readonly] { background-color: #eef2f0; color: #555; font-weight: 700; }

        /* Table Card */
        .card { background: white; padding: 18px 22px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid #e2e8e4; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 14px; border-bottom: 1px solid #eaeaea; text-align: left; font-size: 13.5px; }
        th { background-color: #f8faf9; color: #163518; font-weight: 700; border-top: 1px solid #eaeaea; }
        tr:hover { background-color: #f9fbfa; }
        .badge-id { background: #e8f3ec; color: #163518; padding: 3px 8px; border-radius: 6px; font-weight: 700; font-size: 12px; }
        .status-upcoming { background: #e8f3ec; color: #163518; border: 1px solid #b7d9c4; padding: 3px 10px; border-radius: 16px; font-size: 11.5px; font-weight: 700; }
        .status-done { background: #f1f2f6; color: #636e72; padding: 3px 10px; border-radius: 16px; font-size: 11.5px; font-weight: 600; }
        
        /* Tombol Google Drive */
        .btn-drive { background: #eef4ff; color: #1a73e8; border: 1px solid #c6dafc; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; gap: 5px; transition: 0.2s; }
        .btn-drive:hover { background: #1a73e8; color: white; border-color: #1a73e8; }
        .no-drive { color: #95a5a6; font-size: 12px; font-style: italic; }

        .btn-edit { background: #fef5e7; color: #d35400; border: 1px solid #f5cba7; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 12px; margin-right: 5px; }
        .btn-hapus { background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 12px; }

        /* Footer */
        footer { background: #163518; color: #c8dcd0; padding: 18px 28px; font-size: 12.5px; margin-top: auto; }
        .footer-inner { max-width: 1440px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .footer-inner strong { color: white; }

        @media (max-width: 960px) {
            .form-grid { grid-template-columns: 1fr; }
        }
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
            <a href="weekly_reading.php" class="active">Weekly Reading</a>
            <a href="buku.php">Koleksi Buku</a>
            <a href="member.php">Data Member</a>
            <a href="review.php">Review Buku</a>
            <a href="kolaborasi.php">Kolaborasi</a>
        </nav>
    </div>
</div>

<div class="main-wrap">
    <div class="announce-box">
        <h2 class="announce-title">📢 Pengumuman Jadwal Weekly Reading Mendatang</h2>
        <?php if (pg_num_rows($query_upcoming) > 0) : ?>
            <div class="upcoming-list">
                <?php while ($up = pg_fetch_assoc($query_upcoming)) : ?>
                    <div class="upcoming-item">
                        <div class="upcoming-info">
                            <strong><?= date('d M Y', strtotime($up['tanggal'])); ?></strong>
                            <span>📍 <?= htmlspecialchars($up['lokasi']); ?> (<?= htmlspecialchars($up['weekreadid']); ?>)</span>
                        </div>
                        <span class="pill-soon">Akan Datang</span>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else : ?>
            <p style="margin:0; font-size:13.5px; color:#555;">Belum ada jadwal baru yang diumumkan. Admin dapat menjadwalkan sesi berikutnya melalui tombol <strong>+ Tambah Jadwal</strong>.</p>
        <?php endif; ?>
    </div>

    <div class="page-toolbar">
        <div class="toolbar-title">
            <h2>Agenda & Riwayat Weekly Reading</h2>
            <p>Daftar seluruh jadwal diskusi buku mingguan, lokasi pertemuan, dan folder dokumentasi Google Drive</p>
        </div>
        <div class="toolbar-actions">
            <form method="GET" class="search-box">
                <input type="text" name="cari" placeholder="Cari ID, tanggal, atau lokasi..." value="<?= htmlspecialchars($cari); ?>">
                <button type="submit" class="btn-primary">Cari</button>
                <?php if ($cari !== '') : ?>
                    <a href="weekly_reading.php">Reset</a>
                <?php endif; ?>
            </form>
            <button type="button" class="btn-toggle-form" onclick="toggleForm()">
                <?= $edit_data ? '✏️ Mode Edit Aktif' : '➕ Tambah Jadwal'; ?>
            </button>
        </div>
    </div>

    <div id="formDrawer" class="form-drawer">
        <h3><?= $edit_data ? "Edit Sesi Weekly Reading" : "Jadwalkan / Tambah Sesi Weekly Reading Baru"; ?></h3>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>ID Sesi (Otomatis)</label>
                    <input type="text" name="weekreadid" value="<?= $edit_data ? htmlspecialchars($edit_data['weekreadid']) : $id_otomatis; ?>" readonly>
                </div>
                <div>
                    <label>Tanggal Pelaksanaan</label>
                    <input type="date" name="tanggal" value="<?= $edit_data ? htmlspecialchars($edit_data['tanggal']) : ''; ?>" required>
                </div>
                <div>
                    <label>Lokasi Pelaksanaan</label>
                    <input type="text" name="lokasi" placeholder="Contoh: Taman Koleksi IPB" value="<?= $edit_data ? htmlspecialchars($edit_data['lokasi']) : ''; ?>" required>
                </div>
                <div>
                    <label>Link Google Drive Dokumentasi (Opsional)</label>
                    <input type="url" name="link_dokumentasi" placeholder="https://drive.google.com/drive/folders/..." value="<?= $edit_data ? htmlspecialchars($edit_data['link_dokumentasi'] ?? '') : ''; ?>">
                </div>
                <div>
                    <?php if ($edit_data) : ?>
                        <button type="submit" name="update" class="btn-primary">Update</button>
                        <a class="btn-batal" href="weekly_reading.php">Batal</a>
                    <?php else : ?>
                        <button type="submit" name="tambah" class="btn-primary">Simpan</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <table>
            <tr>
                <th>ID Kegiatan</th>
                <th>Tanggal Pelaksanaan</th>
                <th>Lokasi Kegiatan</th>
                <th>Status</th>
                <th>Dokumentasi</th>
                <th>Aksi</th>
            </tr>
            <?php if (pg_num_rows($query_wr) == 0) : ?>
                <tr><td colspan="6" style="text-align:center; color:#888;">Data sesi tidak ditemukan.</td></tr>
            <?php else : ?>
                <?php while ($wr = pg_fetch_assoc($query_wr)) : ?>
                <tr>
                    <td><span class="badge-id"><?= htmlspecialchars($wr['weekreadid']); ?></span></td>
                    <td><?= htmlspecialchars($wr['tanggal']); ?></td>
                    <td><strong><?= htmlspecialchars($wr['lokasi']); ?></strong></td>
                    <td>
                        <?php if ($wr['is_upcoming'] === 't') : ?>
                            <span class="status-upcoming">Akan Datang</span>
                        <?php else : ?>
                            <span class="status-done">Selesai</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($wr['link_dokumentasi'])) : ?>
                            <a class="btn-drive" href="<?= htmlspecialchars($wr['link_dokumentasi']); ?>" target="_blank" rel="noopener noreferrer">📁 Buka Drive</a>
                        <?php else : ?>
                            <span class="no-drive">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <a class="btn-edit" href="weekly_reading.php?edit=<?= urlencode($wr['weekreadid']); ?>">Edit</a>
                        <a class="btn-hapus" href="weekly_reading.php?hapus=<?= urlencode($wr['weekreadid']); ?>" onclick="return confirm('Hapus sesi Weekly Reading ini?')">Hapus</a>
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