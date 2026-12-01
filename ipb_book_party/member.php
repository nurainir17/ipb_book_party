<?php
include 'koneksi.php';

$pesan_error = "";

// Generate ID Member otomatis berikutnya
$res_max = pg_query($conn, "SELECT MAX(CAST(SUBSTRING(memberid FROM 4) AS INTEGER)) AS max_angka FROM member WHERE memberid LIKE 'MBR%'");
$row_max = pg_fetch_assoc($res_max);
$angka_terakhir = ($row_max && $row_max['max_angka']) ? (int) $row_max['max_angka'] : 0;
$id_otomatis = "MBR" . str_pad($angka_terakhir + 1, 3, "0", STR_PAD_LEFT);

// Proses Tambah Member (CREATE)
if (isset($_POST['tambah'])) {
    $id = trim($_POST['memberid']);
    $nama = $_POST['namamember'];
    $email = $_POST['email'];

    $cek = pg_query_params($conn, "SELECT 1 FROM member WHERE memberid = $1", [$id]);
    if (pg_num_rows($cek) > 0) {
        $pesan_error = "Gagal menyimpan: ID Member '$id' sudah terdaftar!";
    } else {
        pg_query_params($conn, "INSERT INTO member (memberid, namamember, email) VALUES ($1, $2, $3)", [$id, $nama, $email]);
        header("Location: member.php");
        exit;
    }
}

// Proses Update Member (UPDATE)
if (isset($_POST['update'])) {
    $id = $_POST['memberid'];
    $nama = $_POST['namamember'];
    $email = $_POST['email'];
    pg_query_params($conn, "UPDATE member SET namamember = $1, email = $2 WHERE memberid = $3", [$nama, $email, $id]);
    header("Location: member.php");
    exit;
}

// Proses Hapus Member (DELETE)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    pg_query_params($conn, "DELETE FROM member WHERE memberid = $1", [$id]);
    header("Location: member.php");
    exit;
}

// Cek mode Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $res_edit = pg_query_params($conn, "SELECT * FROM member WHERE memberid = $1", [$id_edit]);
    $edit_data = pg_fetch_assoc($res_edit);
}

// Fitur Pencarian Member
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $query_member = pg_query_params($conn, "SELECT * FROM member WHERE namamember ILIKE $1 OR email ILIKE $1 OR memberid ILIKE $1 ORDER BY memberid ASC", ['%' . $cari . '%']);
} else {
    $query_member = pg_query($conn, "SELECT * FROM member ORDER BY memberid ASC");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Member - IPB Book Party</title>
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

        .alert-error { background: #fdecea; color: #b71c1c; border: 1px solid #f5c6cb; padding: 11px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 600; font-size: 13.5px; }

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
        .form-drawer { display: <?= ($edit_data || $pesan_error) ? 'block' : 'none'; ?>; background: white; padding: 18px 22px; border-radius: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); border: 1px solid #c3dfd0; border-left: 5px solid #275635; margin-bottom: 20px; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .form-drawer h3 { margin: 0 0 14px 0; font-size: 16px; color: #163518; }
        .form-grid { display: grid; grid-template-columns: 140px 1.2fr 1.2fr auto; gap: 12px; align-items: end; }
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
        .btn-edit { background: #fef5e7; color: #d35400; border: 1px solid #f5cba7; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 12px; margin-right: 5px; }
        .btn-hapus { background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 12px; }

        /* Footer */
        footer { background: #163518; color: #c8dcd0; padding: 18px 28px; font-size: 12.5px; margin-top: auto; }
        .footer-inner { max-width: 1440px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .footer-inner strong { color: white; }

        @media (max-width: 900px) {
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
            <a href="member.php" class="active">Data Member</a>
            <a href="review.php">Review Buku</a>
            <a href="kolaborasi.php">Kolaborasi</a>
        </nav>
    </div>
</div>

<div class="main-wrap">
    <?php if ($pesan_error) : ?>
        <div class="alert-error"><?= htmlspecialchars($pesan_error); ?></div>
    <?php endif; ?>

    <div class="page-toolbar">
        <div class="toolbar-title">
            <h2>Daftar Member Komunitas</h2>
            <p>Direktori anggota aktif IPB Book Party beserta informasi kontak terdaftar</p>
        </div>
        <div class="toolbar-actions">
            <form method="GET" class="search-box">
                <input type="text" name="cari" placeholder="Cari nama, ID, atau email..." value="<?= htmlspecialchars($cari); ?>">
                <button type="submit" class="btn-primary">Cari</button>
                <?php if ($cari !== '') : ?>
                    <a href="member.php">Reset</a>
                <?php endif; ?>
            </form>
            <button type="button" class="btn-toggle-form" onclick="toggleForm()">
                <?= $edit_data ? '✏️ Mode Edit Aktif' : '➕ Tambah Member'; ?>
            </button>
        </div>
    </div>

    <div id="formDrawer" class="form-drawer">
        <h3><?= $edit_data ? "Edit Data Member" : "Tambah Member Baru"; ?></h3>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>ID Member (Otomatis)</label>
                    <input type="text" name="memberid" value="<?= $edit_data ? htmlspecialchars($edit_data['memberid']) : $id_otomatis; ?>" readonly>
                </div>
                <div>
                    <label>Nama Lengkap</label>
                    <input type="text" name="namamember" placeholder="Masukkan nama lengkap..." value="<?= $edit_data ? htmlspecialchars($edit_data['namamember']) : ''; ?>" required>
                </div>
                <div>
                    <label>Alamat Email</label>
                    <input type="email" name="email" placeholder="nama@email.com" value="<?= $edit_data ? htmlspecialchars($edit_data['email']) : ''; ?>" required>
                </div>
                <div>
                    <?php if ($edit_data) : ?>
                        <button type="submit" name="update" class="btn-primary">Update</button>
                        <a class="btn-batal" href="member.php">Batal</a>
                    <?php else : ?>
                        <button type="submit" name="tambah" class="btn-primary">Simpan Member</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <table>
            <tr>
                <th>ID Member</th>
                <th>Nama Member</th>
                <th>Email</th>
                <th>Aksi</th>
            </tr>
            <?php if (pg_num_rows($query_member) == 0) : ?>
                <tr><td colspan="4" style="text-align:center; color:#888;">Data member tidak ditemukan.</td></tr>
            <?php else : ?>
                <?php while ($row = pg_fetch_assoc($query_member)) : ?>
                <tr>
                    <td><span class="badge-id"><?= htmlspecialchars($row['memberid']); ?></span></td>
                    <td><strong><?= htmlspecialchars($row['namamember']); ?></strong></td>
                    <td><?= htmlspecialchars($row['email']); ?></td>
                    <td>
                        <a class="btn-edit" href="member.php?edit=<?= urlencode($row['memberid']); ?>">Edit</a>
                        <a class="btn-hapus" href="member.php?hapus=<?= urlencode($row['memberid']); ?>" onclick="return confirm('Yakin ingin menghapus member ini?')">Hapus</a>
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