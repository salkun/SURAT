CREATE DATABASE IF NOT EXISTS kopkanus_spb;
USE kopkanus_spb;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pimpinan') NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users` (`username`, `password`, `role`) VALUES
('admin', 'admin123', 'admin'),
('pimpinan', 'pimpinan123', 'pimpinan');

CREATE TABLE `supplier` (
  `id_supplier` int(11) NOT NULL AUTO_INCREMENT,
  `nama_supplier` varchar(100) NOT NULL,
  `alamat` text NOT NULL,
  `no_telp` varchar(20) NOT NULL,
  PRIMARY KEY (`id_supplier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `supplier` (`nama_supplier`, `alamat`, `no_telp`) VALUES
('PT. Sukses Jaya', 'Jl. Merdeka No 1', '08123456789'),
('CV. Berkah Abadi', 'Jl. Sudirman No 45', '08987654321');

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL AUTO_INCREMENT,
  `kode_barang` varchar(20) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  PRIMARY KEY (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `barang` (`kode_barang`, `nama_barang`, `satuan`) VALUES
('BRG-001', 'Kertas HVS A4', 'Rim'),
('BRG-002', 'Beras 5Kg', 'Sak');

CREATE TABLE `transaksi_spb` (
  `id_spb` int(11) NOT NULL AUTO_INCREMENT,
  `no_spb` varchar(50) NOT NULL,
  `tanggal_spb` date NOT NULL,
  `id_supplier` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `harga_satuan` decimal(15,2) NOT NULL,
  `jumlah_beli` int(11) NOT NULL,
  `total_harga` decimal(15,2) NOT NULL,
  `keterangan` text DEFAULT NULL,
  PRIMARY KEY (`id_spb`),
  KEY `id_supplier` (`id_supplier`),
  KEY `id_barang` (`id_barang`),
  CONSTRAINT `transaksi_spb_ibfk_1` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `transaksi_spb_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
