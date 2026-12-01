<?php
require_once 'Database.php';
require_once 'Layanan.php';

class Pesanan extends Layanan {
    private $idPesanan;
    private $noNota;
    private $namaPelanggan;
    private $beratKg;
    private $totalBayar;
    private $statusCucian;
    private $namaPetugas;

    public function __construct($id = null, $noNota = "", $pelanggan = "", $namaLayanan = "", $hargaPerKg = 0, $berat = 0, $total = 0, $status = "Proses", $petugas = "") {
        parent::__construct($namaLayanan, $hargaPerKg);
        $this->idPesanan = $id;
        $this->noNota = $noNota;
        $this->namaPelanggan = $pelanggan;
        $this->beratKg = $berat;
        $this->totalBayar = $total;
        $this->statusCucian = $status;
        $this->namaPetugas = $petugas;
    }

    public static function buatNoNota() {
        return "LDR-" . date("md") . rand(100, 999);
    }

    public function tambahPesanan($namaPelanggan, $idLayanan, $beratKg, $idUser) {
        $harga = $this->getHargaById($idLayanan);
        $total = $harga * $beratKg;
        $nota = self::buatNoNota();

        $conn = Database::connect();
        $stmt = $conn->prepare("INSERT INTO pesanan (no_nota, nama_pelanggan, id_layanan, berat_kg, total_bayar, id_user) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssidii", $nota, $namaPelanggan, $idLayanan, $beratKg, $total, $idUser);
        return $stmt->execute();
    }

    public function getAllPesanan() {
        $conn = Database::connect();
        $sql = "SELECT p.id_pesanan, p.no_nota, p.nama_pelanggan, l.nama_layanan, l.harga_per_kg, 
                       p.berat_kg, p.total_bayar, p.status_cucian, u.nama_lengkap
                FROM pesanan p
                JOIN layanan l ON p.id_layanan = l.id_layanan
                JOIN users u ON p.id_user = u.id_user
                ORDER BY p.id_pesanan DESC";
        
        $result = $conn->query($sql);
        $daftar = [];

        while ($row = $result->fetch_assoc()) {
            $daftar[] = new Pesanan(
                $row['id_pesanan'],
                $row['no_nota'],
                $row['nama_pelanggan'],
                $row['nama_layanan'],
                $row['harga_per_kg'],
                $row['berat_kg'],
                $row['total_bayar'],
                $row['status_cucian'],
                $row['nama_lengkap']
            );
        }
        return $daftar;
    }

    public function getTotalPendapatan() {
        $conn = Database::connect();
        $res = $conn->query("SELECT SUM(total_bayar) AS omzet FROM pesanan")->fetch_assoc();
        return $res['omzet'] ?? 0;
    }

    public function selesaikanPesanan($id) {
        $conn = Database::connect();
        $stmt = $conn->prepare("UPDATE pesanan SET status_cucian = 'Selesai' WHERE id_pesanan = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function hapusPesanan($id) {
        $conn = Database::connect();
        $stmt = $conn->prepare("DELETE FROM pesanan WHERE id_pesanan = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function getIdPesanan() { return $this->idPesanan; }
    public function getNoNota() { return $this->noNota; }
    public function getNamaPelanggan() { return $this->namaPelanggan; }
    public function getBeratKg() { return $this->beratKg; }
    public function getTotalBayar() { return $this->totalBayar; }
    public function getStatusCucian() { return $this->statusCucian; }
    public function getNamaPetugas() { return $this->namaPetugas; }
}