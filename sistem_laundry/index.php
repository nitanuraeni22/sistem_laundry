<?php
require_once 'Authorization.php';
require_once 'Pesanan.php';

Authorization::cekLogin();

$pesananObj = new Pesanan();
$pesanError = "";
$pesanSukses = "";

if (isset($_GET['error']) && $_GET['error'] === 'akses_ditolak') {
    $pesanError = "Akses ditolak! Fitur tersebut hanya dapat digunakan oleh Admin.";
}

if (isset($_POST['simpan_order'])) {
    $pelanggan = trim($_POST['nama_pelanggan']);
    $idLayanan = (int) $_POST['id_layanan'];
    $berat     = (float) $_POST['berat_kg'];
    $idUser    = (int) $_SESSION['id_user'];

    if ($pesananObj->tambahPesanan($pelanggan, $idLayanan, $berat, $idUser)) {
        header("Location: index.php?sukses=order");
        exit;
    }
}

if (isset($_POST['tambah_layanan'])) {
    Authorization::cekRole('admin');
    $namaLayanan = trim($_POST['nama_layanan']);
    $hargaPerKg  = (int) $_POST['harga_per_kg'];

    if ($pesananObj->tambahLayanan($namaLayanan, $hargaPerKg)) {
        header("Location: index.php?sukses=layanan");
        exit;
    }
}

if (isset($_GET['selesai'])) {
    $pesananObj->selesaikanPesanan((int) $_GET['selesai']);
    header("Location: index.php?sukses=selesai");
    exit;
}

if (isset($_GET['hapus'])) {
    Authorization::cekRole('admin');
    $pesananObj->hapusPesanan((int) $_GET['hapus']);
    header("Location: index.php?sukses=hapus");
    exit;
}

if (isset($_GET['sukses'])) {
    if ($_GET['sukses'] === 'order') $pesanSukses = "Order cucian baru berhasil dicatat!";
    if ($_GET['sukses'] === 'layanan') $pesanSukses = "Paket layanan baru berhasil ditambahkan!";
    if ($_GET['sukses'] === 'selesai') $pesanSukses = "Status cucian berhasil diperbarui menjadi Selesai!";
    if ($_GET['sukses'] === 'hapus') $pesanSukses = "Data pesanan berhasil dihapus!";
}

$daftarLayanan = $pesananObj->getAllLayanan();
$daftarPesanan = $pesananObj->getAllPesanan();
$totalOmzet    = $pesananObj->getTotalPendapatan();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kasir Laundry Express</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="brand">Laundry Express POS</div>
    <div class="user-area">
        <span>Halo, <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong></span>
        <span class="role-pill"><?= $_SESSION['role'] ?></span>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</nav>

<div class="container">

    <?php if ($pesanError != ""): ?>
        <div class="alert alert-error"><?= $pesanError ?></div>
    <?php endif; ?>

    <?php if ($pesanSukses != ""): ?>
        <div class="alert alert-success"><?= $pesanSukses ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Total Nota Cucian</span>
            <h2><?= count($daftarPesanan) ?> Order</h2>
        </div>
        <div class="stat-card">
            <span>Jenis Layanan Tersedia</span>
            <h2><?= count($daftarLayanan) ?> Paket</h2>
        </div>
        <?php if (Authorization::isAdmin()): ?>
        <div class="stat-card">
            <span>Total Pendapatan (Khusus Admin)</span>
            <h2><?= $pesananObj->formatRupiah($totalOmzet) ?></h2>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title">Input Cucian Masuk</div>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>Nama Pelanggan</label>
                    <input type="text" name="nama_pelanggan" placeholder="Contoh: Rina" required>
                </div>
                <div>
                    <label>Jenis Layanan</label>
                    <select name="id_layanan" id="pilih_layanan" onchange="hitungBiaya()" required>
                        <?php foreach ($daftarLayanan as $l): ?>
                            <option value="<?= $l['id_layanan'] ?>" data-harga="<?= $l['harga_per_kg'] ?>">
                                <?= $l['nama_layanan'] ?> (<?= $pesananObj->formatRupiah($l['harga_per_kg']) ?>/kg)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Berat (Kg)</label>
                    <input type="number" step="0.1" min="0.5" value="1" name="berat_kg" id="berat_cucian" oninput="hitungBiaya()" required>
                </div>
                <div>
                    <button type="submit" name="simpan_order" class="btn-primary">Simpan Order</button>
                </div>
            </div>
            <div class="estimasi-banner" id="tampil_biaya">Estimasi Biaya: Rp 6.000</div>
        </form>
    </div>

    <?php if (Authorization::isAdmin()): ?>
    <div class="card">
        <div class="card-title">Tambah Paket Layanan Baru (Akses Admin)</div>
        <form method="POST">
            <div class="form-grid-admin">
                <div>
                    <label>Nama Paket Layanan</label>
                    <input type="text" name="nama_layanan" placeholder="Contoh: Cuci Sepatu / Tas" required>
                </div>
                <div>
                    <label>Harga per Kg / Item (Rp)</label>
                    <input type="number" name="harga_per_kg" placeholder="Contoh: 20000" min="1000" required>
                </div>
                <div>
                    <button type="submit" name="tambah_layanan" class="btn-secondary">Tambah Layanan</button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title">Daftar Cucian Pelanggan</div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No Nota</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Berat</th>
                        <th>Total Biaya</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarPesanan)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #64748b;">Belum ada data cucian.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarPesanan as $p): ?>
                        <tr>
                            <td><strong><?= $p->getNoNota() ?></strong></td>
                            <td><?= htmlspecialchars($p->getNamaPelanggan()) ?></td>
                            <td><?= htmlspecialchars($p->getNamaLayanan()) ?></td>
                            <td><?= $p->getBeratKg() ?> kg</td>
                            <td><?= $p->formatRupiah($p->getTotalBayar()) ?></td>
                            <td><?= htmlspecialchars($p->getNamaPetugas()) ?></td>
                            <td>
                                <?php if ($p->getStatusCucian() == 'Selesai'): ?>
                                    <span class="status-selesai">Selesai</span>
                                <?php else: ?>
                                    <span class="status-proses">Proses</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p->getStatusCucian() != 'Selesai'): ?>
                                    <a href="index.php?selesai=<?= $p->getIdPesanan() ?>" class="aksi-link btn-selesai">Selesai</a>
                                <?php endif; ?>
                                <?php if (Authorization::isAdmin()): ?>
                                    <a href="index.php?hapus=<?= $p->getIdPesanan() ?>" class="aksi-link btn-hapus" onclick="return confirm('Hapus data pesanan ini?')">Hapus</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function hitungBiaya() {
    const select = document.getElementById('pilih_layanan');
    const harga = select.options[select.selectedIndex].getAttribute('data-harga');
    const berat = document.getElementById('berat_cucian').value || 0;
    const total = Math.round(harga * berat);
    document.getElementById('tampil_biaya').innerText = 'Estimasi Biaya: Rp ' + total.toLocaleString('id-ID');
}
window.onload = hitungBiaya;
</script>

</body>
</html>