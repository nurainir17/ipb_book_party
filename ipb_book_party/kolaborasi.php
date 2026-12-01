<?php
include 'koneksi.php';

// Generate ID Kolaborasi otomatis berikutnya
$res_max = pg_query($conn, "SELECT MAX(CAST(SUBSTRING(kolaborasiid FROM 4) AS INTEGER)) AS max_angka FROM kolaborasi WHERE kolaborasiid LIKE 'KOL%'");
$row_max = pg_fetch_assoc($res_max);
$angka_terakhir = ($row_max && $row_max['max_angka']) ? (int) $row_max['max_angka'] : 0;
$id_otomatis = "KOL" . str_pad($angka_terakhir + 1, 2, "0", STR_PAD_LEFT);

// Proses Tambah Kolaborasi (CREATE)
if (isset($_POST['tambah'])) {
    $id = $_POST['kolaborasiid'];
    $eksternal = $_POST['eksternalid'];
    $bentuk = $_POST['bentuk_kolaborasi'];
    $admin = $_POST['adminid'];
    $link_dok = trim($_POST['link_dokumentasi']) !== '' ? trim($_POST['link_dokumentasi']) : null;

    pg_query_params($conn, "INSERT INTO kolaborasi (kolaborasiid, eksternalid, bentuk_kolaborasi, adminid, link_dokumentasi) VALUES ($1, $2, $3, $4, $5)", [$id, $eksternal, $bentuk, $admin, $link_dok]);
    header("Location: kolaborasi.php");
    exit;
}

// Proses Update Kolaborasi (UPDATE)
if (isset($_POST['update'])) {
    $id = $_POST['kolaborasiid'];
    $eksternal = $_POST['eksternalid'];
    $bentuk = $_POST['bentuk_kolaborasi'];
    $admin = $_POST['adminid'];
    $link_dok = trim($_POST['link_dokumentasi']) !== '' ? trim($_POST['link_dokumentasi']) : null;

    pg_query_params($conn, "UPDATE kolaborasi SET eksternalid = $1, bentuk_kolaborasi = $2, adminid = $3, link_dokumentasi = $4 WHERE kolaborasiid = $5", [$eksternal, $bentuk, $admin, $link_dok, $id]);
    header("Location: kolaborasi.php");
    exit;
}

// Proses Hapus Kolaborasi (DELETE)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    pg_query_params($conn, "DELETE FROM kolaborasi WHERE kolaborasiid = $1", [$id]);
    header("Location: kolaborasi.php");
    exit;
}

// Cek mode Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $res_edit = pg_query_params($conn, "SELECT * FROM kolaborasi WHERE kolaborasiid = $1", [$id_edit]);
    $edit_data = pg_fetch_assoc($res_edit);
}

// Fitur Pencarian Kolaborasi
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $query_kolab = pg_query_params($conn, "
        SELECT k.kolaborasiid, pe.namaeksternal, k.bentuk_kolaborasi, m.namamember AS admin_pj, k.link_dokumentasi
        FROM kolaborasi k
        JOIN pihak_eksternal pe ON k.eksternalid = pe.eksternalid
        JOIN admin a ON k.adminid = a.memberid
        JOIN member m ON a.memberid = m.memberid
        WHERE pe.namaeksternal ILIKE $1 OR k.bentuk_kolaborasi ILIKE $1 OR m.namamember ILIKE $1
        ORDER BY k.kolaborasiid ASC
    ", ['%' . $cari . '%']);
} else {
    $query_kolab = pg_query($conn, "
        SELECT k.kolaborasiid, pe.namaeksternal, k.bentuk_kolaborasi, m.namamember AS admin_pj, k.link_dokumentasi
        FROM kolaborasi k
        JOIN pihak_eksternal pe ON k.eksternalid = pe.eksternalid
        JOIN admin a ON k.adminid = a.memberid
        JOIN member m ON a.memberid = m.memberid
        ORDER BY k.kolaborasiid ASC
    ");
}

// Ambil daftar Pihak Eksternal & Admin untuk pilihan pencarian
$list_eksternal = pg_query($conn, "SELECT eksternalid, namaeksternal FROM pihak_eksternal ORDER BY eksternalid ASC");
$list_admin = pg_query($conn, "
    SELECT a.memberid, m.namamember 
    FROM admin a 
    JOIN member m ON a.memberid = m.memberid 
    ORDER BY a.memberid ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kolaborasi Eksternal - IPB Book Party</title>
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
        .form-grid { display: grid; grid-template-columns: 115px 1fr 1.1fr 1fr 1.2fr auto; gap: 10px; align-items: end; }
        label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; color: #444; }
        .form-drawer input { width: 100%; padding: 8px 11px; border: 1px solid #d1d8d4; border-radius: 7px; font-size: 13.5px; font-family: inherit; }
        .form-drawer input[readonly] { background-color: #eef2f0; color: #555; font-weight: 700; }

        /* Table Card */
        .card { background: white; padding: 18px 22px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid #e2e8e4; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 14px; border-bottom: 1px solid #eaeaea; text-align: left; font-size: 13.5px; }
        th { background-color: #f8faf9; color: #163518; font-weight: 700; border-top: 1px solid #eaeaea; }
        tr:hover { background-color: #f9fbfa; }
        .badge-id { background: #e8f3ec; color: #163518; padding: 3px 8px; border-radius: 6px; font-weight: 700; font-size: 12px; }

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

        @media (max-width: 1100px) {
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
            <a href="weekly_reading.php">Weekly Reading</a>
            <a href="buku.php">Koleksi Buku</a>
            <a href="member.php">Data Member</a>
            <a href="review.php">Review Buku</a>
            <a href="kolaborasi.php" class="active">Kolaborasi</a>
        </nav>
    </div>
</div>

<div class="main-wrap">
    <div class="page-toolbar">
        <div class="toolbar-title">
            <h2>Riwayat Kolaborasi dengan Pihak Eksternal</h2>
            <p>Catatan program kerja sama komunitas bersama mitra luar beserta tautan dokumentasi Google Drive</p>
        </div>
        <div class="toolbar-actions">
            <form method="GET" class="search-box">
                <input type="text" name="cari" placeholder="Cari mitra, kegiatan, atau admin..." value="<?= htmlspecialchars($cari); ?>">
                <button type="submit" class="btn-primary">Cari</button>
                <?php if ($cari !== '') : ?>
                    <a href="kolaborasi.php">Reset</a>
                <?php endif; ?>
            </form>
            <button type="button" class="btn-toggle-form" onclick="toggleForm()">
                <?= $edit_data ? '✏️ Mode Edit Aktif' : '➕ Tambah Kolaborasi'; ?>
            </button>
        </div>
    </div>

    <div id="formDrawer" class="form-drawer">
        <h3><?= $edit_data ? "Edit Data Kolaborasi" : "Tambah Kolaborasi Baru"; ?></h3>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>ID (Otomatis)</label>
                    <input type="text" name="kolaborasiid" value="<?= $edit_data ? htmlspecialchars($edit_data['kolaborasiid']) : $id_otomatis; ?>" readonly>
                </div>
                <div>
                    <label>Mitra / Pihak Eksternal</label>
                    <input list="daftar_eksternal" name="eksternalid" placeholder="Ketik mitra atau ID..." value="<?= $edit_data ? htmlspecialchars($edit_data['eksternalid']) : ''; ?>" required>
                    <datalist id="daftar_eksternal">
                        <?php while ($eks = pg_fetch_assoc($list_eksternal)) : ?>
                            <option value="<?= htmlspecialchars($eks['eksternalid']); ?>">
                                <?= htmlspecialchars($eks['namaeksternal']); ?>
                            </option>
                        <?php endwhile; ?>
                    </datalist>
                </div>
                <div>
                    <label>Bentuk Kolaborasi</label>
                    <input type="text" name="bentuk_kolaborasi" placeholder="Contoh: Bedah Buku" value="<?= $edit_data ? htmlspecialchars($edit_data['bentuk_kolaborasi']) : ''; ?>" required>
                </div>
                <div>
                    <label>Admin Penanggung Jawab</label>
                    <input list="daftar_admin" name="adminid" placeholder="Ketik admin atau ID..." value="<?= $edit_data ? htmlspecialchars($edit_data['adminid']) : ''; ?>" required>
                    <datalist id="daftar_admin">
                        <?php while ($adm = pg_fetch_assoc($list_admin)) : ?>
                            <option value="<?= htmlspecialchars($adm['memberid']); ?>">
                                <?= htmlspecialchars($adm['namamember']); ?>
                            </option>
                        <?php endwhile; ?>
                    </datalist>
                </div>
                <div>
                    <label>Link Google Drive Dokumentasi</label>
                    <input type="url" name="link_dokumentasi" placeholder="https://drive.google.com/..." value="<?= $edit_data ? htmlspecialchars($edit_data['link_dokumentasi'] ?? '') : ''; ?>">
                </div>
                <div>
                    <?php if ($edit_data) : ?>
                        <button type="submit" name="update" class="btn-primary">Update</button>
                        <a class="btn-batal" href="kolaborasi.php">Batal</a>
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
                <th>ID Kolaborasi</th>
                <th>Nama Mitra / Pihak Eksternal</th>
                <th>Bentuk Kolaborasi</th>
                <th>Admin Penanggung Jawab</th>
                <th>Dokumentasi</th>
                <th>Aksi</th>
            </tr>
            <?php if (pg_num_rows($query_kolab) == 0) : ?>
                <tr><td colspan="6" style="text-align:center; color:#888;">Data kolaborasi tidak ditemukan.</td></tr>
            <?php else : ?>
                <?php while ($row = pg_fetch_assoc($query_kolab)) : ?>
                <tr>
                    <td><span class="badge-id"><?= htmlspecialchars($row['kolaborasiid']); ?></span></td>
                    <td><strong><?= htmlspecialchars($row['namaeksternal']); ?></strong></td>
                    <td><?= htmlspecialchars($row['bentuk_kolaborasi']); ?></td>
                    <td><?= htmlspecialchars($row['admin_pj']); ?></td>
                    <td>
                        <?php if (!empty($row['link_dokumentasi'])) : ?>
                            <a class="btn-drive" href="<?= htmlspecialchars($row['link_dokumentasi']); ?>" target="_blank" rel="noopener noreferrer">📁 Buka Drive</a>
                        <?php else : ?>
                            <span class="no-drive">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <a class="btn-edit" href="kolaborasi.php?edit=<?= urlencode($row['kolaborasiid']); ?>">Edit</a>
                        <a class="btn-hapus" href="kolaborasi.php?hapus=<?= urlencode($row['kolaborasiid']); ?>" onclick="return confirm('Hapus data kolaborasi ini?')">Hapus</a>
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