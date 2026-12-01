<?php
require_once 'Database.php';

class Layanan {
    protected $namaLayanan;
    protected $hargaPerKg;

    public function __construct($namaLayanan = "", $hargaPerKg = 0) {
        $this->namaLayanan = $namaLayanan;
        $this->hargaPerKg = $hargaPerKg;
    }

    public function formatRupiah($angka) {
        return "Rp " . number_format($angka, 0, ',', '.');
    }

    public function getAllLayanan() {
        $conn = Database::connect();
        $result = $conn->query("SELECT * FROM layanan ORDER BY id_layanan ASC");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    public function getHargaById($idLayanan) {
        $conn = Database::connect();
        $stmt = $conn->prepare("SELECT harga_per_kg FROM layanan WHERE id_layanan = ?");
        $stmt->bind_param("i", $idLayanan);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res ? $res['harga_per_kg'] : 0;
    }

    public function tambahLayanan($namaLayanan, $hargaPerKg) {
        $conn = Database::connect();
        $stmt = $conn->prepare("INSERT INTO layanan (nama_layanan, harga_per_kg) VALUES (?, ?)");
        $stmt->bind_param("si", $namaLayanan, $hargaPerKg);
        return $stmt->execute();
    }

    public function getNamaLayanan() { return $this->namaLayanan; }
    public function getHargaPerKg() { return $this->hargaPerKg; }
}