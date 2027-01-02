-- =============================================================================
-- EcoBank Dummy Data (Siap Import / Jalankan di phpMyAdmin)
-- Tabel yang diisi: pengguna (anggota), transaksi, detail_transaksi, penarikan_saldo
-- Tabel yang TIDAK diubah: pengurus, jenis_sampah (sesuai permintaan)
-- Password semua akun anggota: password123
-- Catatan: nomor_rekening & nama_rekening sudah dienkripsi sesuai APP_KEY Laravel
-- =============================================================================

SET NAMES utf8mb4;
START TRANSACTION;

-- 1. Data Anggota (`pengguna` password "password123" sudah di-hash)
INSERT INTO `pengguna` (`id_pengguna`, `nama`, `alamat`, `email`, `password`, `telepon`, `kecamatan`, `peran`, `saldo`, `bank_tujuan`, `nomor_rekening`, `nama_rekening`, `remember_token`, `dibuat_pada`, `diperbarui_pada`) VALUES
  (2, 'Siti Rahmawati', 'Perum. Taman Baloi Indah Blok B2 No. 14', 'siti.rahmawati@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '081270112233', 'Batam Kota', 'pengguna', 155500.00, 'BCA', 'eyJpdiI6Im9qY2VMK1lXSkdYSUpBRkFvbzVvc1E9PSIsInZhbHVlIjoiZUhTblJqV0lnWnJFQXE0RVFHOFBWQT09IiwibWFjIjoiZTY2ZjMzNDJmMjMwYWZlYzQ2YjA1YzY5ZDI3YmFkYTIwZGY1ZmI1ZjUwYzIyN2ViMWYyNDI1MjcxMDFkMWExYiIsInRhZyI6IiJ9', 'eyJpdiI6Ild2b1BGUTJaSGVSR2x2em1lRzZ3NHc9PSIsInZhbHVlIjoianZtMGtYSURSMHcxRXozdWl0WkkyQT09IiwibWFjIjoiOGYyOTMxZmYwOTU4ZjZhMDQ0MmI1YmI0NzU4ZDNhNjg3ZmNjOWQwNWJlNWE0NDE5MDEzMDQzODdlZTJkMzQxNCIsInRhZyI6IiJ9', NULL, '2026-06-10 09:15:00', '2026-12-27 23:00:00'),
  (3, 'Budi Santoso', 'Perum. Buana Impian Blok C4 No. 8', 'budi.santoso@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '081364223344', 'Batu Aji', 'pengguna', 128950.00, 'BRI', 'eyJpdiI6IkcvZ2Zaa1VIZmlwUy9QemY3VmkzMFE9PSIsInZhbHVlIjoiQklpNnh4dXdXbFJpanBUYzROcEp6dz09IiwibWFjIjoiYzc2YjAzMjhhMjBkNmI5ZTMzMWU2YjA0M2E1NmM1MWFjZDM0MjJiNTliNzNkMmMxOTI4MmY2MmM3MTkyZDM4NiIsInRhZyI6IiJ9', 'eyJpdiI6Im94S2VoQmNJNUpvZTQvL0h0aUtzM1E9PSIsInZhbHVlIjoiUWUwTzNRMThiWE1maFNRNnpDWDhiQT09IiwibWFjIjoiZmY2MjAzM2Y1N2JkMDBjYjJjMzA0YTlmODAxOWU4MzEyMjBhNzJkZGRiZTBiNjY3MGJlMzkyNWFhZWYwYWI1YiIsInRhZyI6IiJ9', NULL, '2026-06-18 14:20:00', '2026-12-27 23:00:00'),
  (4, 'Dewi Lestari', 'Komp. Tiban Koperasi Blok D No. 21', 'dewi.lestari@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '085264334455', 'Sekupang', 'pengguna', 108620.00, 'DANA', 'eyJpdiI6ImNWU29DWDNVeGpreXRkakFSUmVCWFE9PSIsInZhbHVlIjoiaUZzbFl4MFNuUm1LRm5QYmhSU2grZz09IiwibWFjIjoiMzVhMGFjYjg1NGJiOWY2YjQ5NGI4ZjMzYzI4ZDhhZmViNzlmOGQxODIxZDBjN2ZhMWMwNzcyNDI3YjE1OTk0ZCIsInRhZyI6IiJ9', 'eyJpdiI6IktsUmtsY0hpQXViVmh0QVgyb050cEE9PSIsInZhbHVlIjoic0ZFS2xIT0lGTGtYT2s5QXowOGVwUT09IiwibWFjIjoiMjM0NjQxNzU5YTcyNmM4MzY3Y2MwNWUwZjk2YWQ2NzlmYjYxODdlMTVjZGFmOTgyYzM3MDk2ODQ5MmU5NmRkZiIsInRhZyI6IiJ9', NULL, '2026-07-04 10:05:00', '2026-12-27 23:00:00'),
  (5, 'Ahmad Fauzi', 'Perum. Bengkong Harapan 1 Blok E No. 5', 'ahmad.fauzi@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '081277445566', 'Bengkong', 'pengguna', 143350.00, 'Mandiri', 'eyJpdiI6IkNVRnBqNElLQ3NZdjFYd3E3RUNMdXc9PSIsInZhbHVlIjoiN0xMbXZ3QUloblBoQkFoRlhuNk1WUT09IiwibWFjIjoiYjY2ZGY2OTY5ZmI4NWMyOTdjZmE5ZWJkYzRjZjQ5ZjYwOGMzMjk2MjcyMmJhMTJlZDk4NDExYmY5NzdjNzdkOCIsInRhZyI6IiJ9', 'eyJpdiI6Ikh5cXZmRldxMlVzM1lzRXFIeXJaWXc9PSIsInZhbHVlIjoiMUE1VlVReVhWU28rc0VLVGpsck9CUT09IiwibWFjIjoiMDUwODJiNTc4ODAzMWIwMGRhNzdiODFkZjRlZjFiYWY2MzIyOGE2NWZlYzcyMTIxZWQ1MTU1M2QxMDczNWU1YSIsInRhZyI6IiJ9', NULL, '2026-07-19 16:40:00', '2026-12-27 23:00:00'),
  (6, 'Rina Kartika', 'Komp. Nagoya Newtown Blok A No. 11', 'rina.kartika@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '081990556677', 'Lubuk Baja', 'pengguna', 116000.00, 'GoPay', 'eyJpdiI6ImF3T0Nhcm1vZUNnaUxsSmpxRnFzSEE9PSIsInZhbHVlIjoiZ0JqaFI5QWtFTEZLelBadWgwWjgrUT09IiwibWFjIjoiODEyODExMWQwMDVjYWRkN2RjN2EwMTg1OTJmZThjMTlmNDFiM2UyODAzZDU3ZmQwOTQ2NmRlZDk1OTJkNjFlZCIsInRhZyI6IiJ9', 'eyJpdiI6InhycnZnS3Q4MFAyM0M5L1RHYmlodXc9PSIsInZhbHVlIjoiRjFTTG5FZmlkaVRnNEZ0bG8yNFZSdz09IiwibWFjIjoiMzU1YWM5YWJjYTNlNGM0MmFlN2FlNjAzZTBlNzU4M2U2NDZhZmVmYTIwYmUzZTVmNGYxNGZiYjliOWQ5MTYyNCIsInRhZyI6IiJ9', NULL, '2026-08-03 11:30:00', '2026-12-27 23:00:00'),
  (7, 'Hendra Wijaya', 'Perum. Puri Agung 3 Blok G No. 19', 'hendra.wijaya@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '081372667788', 'Sei Beduk', 'pengguna', 85400.00, 'BNI', 'eyJpdiI6IlB1cXpOQW0xNk8zcG5ZUW1qRUpZc1E9PSIsInZhbHVlIjoid0VITVJ5UjJ0OE40bHpORndhVFZrQT09IiwibWFjIjoiNmY5MjVhZGIwZjhlMjkyZGY3NGE2MWNhYjM2YjgwZmE0ZTYyNWM4ZDUzYTI0NjU4NTcwYmViOWExMzRlNWEyNiIsInRhZyI6IiJ9', 'eyJpdiI6IktZWHh4T0dCQkVBRk9EZkJOTmlaVGc9PSIsInZhbHVlIjoiNkZTREU1K29UaGk5TVhsMU1qaFkrQT09IiwibWFjIjoiMDRlNzA4Y2Q4M2EyM2JlYjI1NWMxZTMxZDg0YjIzYzNiNDVlMmIzZGUyY2M2Mzk1NjIxMTBmY2M1NDdjYjQ0ZiIsInRhZyI6IiJ9', NULL, '2026-08-22 08:50:00', '2026-12-27 23:00:00'),
  (8, 'Nurul Hidayah', 'Perum. Griya Sagulung Permai Blok F No. 3', 'nurul.hidayah@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '085355778899', 'Sagulung', 'pengguna', 121550.00, 'OVO', 'eyJpdiI6ImNuR0xPWW4xNnpWT1FGUVZlNzFZVGc9PSIsInZhbHVlIjoidG9BN2t5TlZFdkRCbjUxUEwrZ2xrUT09IiwibWFjIjoiNzYzOGRjMTdlZGRhMjlmYjJjNjY5ODAxNTdhY2U0YjRhZTE0OTI3ODg5Y2Y3NDdmYjU1Yjk5ZDBiOWVkMjNhMSIsInRhZyI6IiJ9', 'eyJpdiI6Ikk3QnZYa3Zra3FZcTF5ejVvWm1zZ1E9PSIsInZhbHVlIjoielQzMzM3clhOMzQ4Z3NxR0xHbHRvQT09IiwibWFjIjoiYTdmYWM0M2FjMDIxMGUwMDY4NGYxYWE0YjNhMzgwMTM0MDkyMTIxN2FkY2E1NWUxOGM5ZjAxOTU0MjQzZjhhMCIsInRhZyI6IiJ9', NULL, '2026-09-12 13:10:00', '2026-12-27 23:00:00'),
  (9, 'Rizky Pratama', 'Perum. Nongsa Asri Blok A3 No. 7', 'rizky.pratama@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '082170889900', 'Nongsa', 'pengguna', 144000.00, 'ShopeePay', 'eyJpdiI6ImF5RTQrWTc0N2hheHltUE55c2NOaEE9PSIsInZhbHVlIjoid25rQWtsd0k0b3dpSStqTVlmQmE4QT09IiwibWFjIjoiNGM4ZDM4NzE1ZTBmZDhmY2MyZjNkMmU5MTlhZmI2NDc4ZWY3MzA0NDI0YzRmNmM4ZWU3OTlhZjlhMDM4MmJjYyIsInRhZyI6IiJ9', 'eyJpdiI6ImFFZjRScmJEZm5hY0RaQXI1cnpkV3c9PSIsInZhbHVlIjoiMnRJdkdRS2cwcllHSGhsSyt5YWFIZz09IiwibWFjIjoiMmU2ZDJiYTBlOTcyMTE5ZmQyYzE0NGJkNTcxN2NmZTY4Zjg3ODU3MzU0NmViOTM5MjYxNmU0MmUxMTllMTJiZSIsInRhZyI6IiJ9', NULL, '2026-10-05 15:25:00', '2026-12-27 23:00:00'),
  (10, 'Yuni Astuti', 'Jl. Duyung Sei Jodoh No. 28', 'yuni.astuti@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '081268990011', 'Batu Ampar', 'pengguna', 31960.00, NULL, NULL, NULL, NULL, '2026-11-02 09:45:00', '2026-12-27 23:00:00'),
  (11, 'Fajar Nugroho', 'Perum. Cendana Batam Centre Blok H No. 12', 'fajar.nugroho@gmail.com', '$2y$12$0eV5jpBHVnMUBc8LuFfwEe0VAjfwyFaEoud.LdxUhORP1DwjdV/x.', '082284112200', 'Batam Kota', 'pengguna', 64100.00, 'BCA', 'eyJpdiI6IlVVdXhZQzlWV2xiUVBKNHZ2ZFFBeEE9PSIsInZhbHVlIjoiNm9rSEhEUFVIckczZThyVDJMS1ZlZz09IiwibWFjIjoiZmY1ZTRkZTA2OTI4ZGVmZTM0MjQ1YzVlODFlMDg3MTY4MjE5MzYyNzI3YzQ4M2JjZDBmZDRlOGFmYTM3Mjk3ZSIsInRhZyI6IiJ9', 'eyJpdiI6IlRHdEtYbnVaY2ZacDdhTHA5N3lBWnc9PSIsInZhbHVlIjoiRHZPZVZtNWgwUjhMVC9CcGVNdi9lUT09IiwibWFjIjoiYzViN2VkOTk5YmU3NjUwNGJjM2JmNGU3NTkyYmMyMGNmNjBiMzc0YjU5YjYwY2ZkNjNjN2E2MWNkZjMwZTEwYiIsInRhZyI6IiJ9', NULL, '2026-11-20 10:15:00', '2026-12-27 23:00:00');

-- 2. Data Transaksi Setoran (`transaksi`)
INSERT INTO `transaksi` (`id_transaksi`, `kode_transaksi`, `id_pengguna`, `id_pengurus`, `nama_pelanggan`, `tanggal`, `status`, `tahap_proses`, `metode_pengiriman`, `alamat_jemput`, `dibuat_pada`, `diperbarui_pada`) VALUES
  (1, 'EB-260712-A1B2C3', 2, 1, 'Siti Rahmawati', '2026-07-12 09:30:00', 'approved', 'completed', 'self_delivery', NULL, '2026-07-12 09:30:00', '2026-07-12 09:30:00'),
  (2, 'EB-260725-D4E5F6', 3, 1, 'Budi Santoso', '2026-07-25 14:15:00', 'approved', 'completed', 'pickup', 'Perum. Buana Impian Blok C4 No. 8, Kec. Batu Aji, Batam', '2026-07-25 14:15:00', '2026-07-25 14:15:00'),
  (3, 'EB-260809-G7H8J9', 4, 1, 'Dewi Lestari', '2026-08-09 10:45:00', 'approved', 'completed', 'self_delivery', NULL, '2026-08-09 10:45:00', '2026-08-09 10:45:00'),
  (4, 'EB-260821-K1L2M3', 5, 1, 'Ahmad Fauzi', '2026-08-21 11:20:00', 'approved', 'completed', 'pickup', 'Perum. Bengkong Harapan 1 Blok E No. 5, Kec. Bengkong, Batam', '2026-08-21 11:20:00', '2026-08-21 11:20:00'),
  (5, 'EB-260906-N4P5Q6', 6, 1, 'Rina Kartika', '2026-09-06 08:50:00', 'approved', 'completed', 'self_delivery', NULL, '2026-09-06 08:50:00', '2026-09-06 08:50:00'),
  (6, 'EB-260918-R7S8T9', 7, 1, 'Hendra Wijaya', '2026-09-18 15:10:00', 'approved', 'completed', 'pickup', 'Perum. Puri Agung 3 Blok G No. 19, Kec. Sei Beduk, Batam', '2026-09-18 15:10:00', '2026-09-18 15:10:00'),
  (7, 'EB-261004-U1V2W3', 2, 1, 'Siti Rahmawati', '2026-10-04 09:40:00', 'approved', 'completed', 'self_delivery', NULL, '2026-10-04 09:40:00', '2026-10-04 09:40:00'),
  (8, 'EB-261019-X4Y5Z6', 8, 1, 'Nurul Hidayah', '2026-10-19 13:25:00', 'approved', 'completed', 'pickup', 'Perum. Griya Sagulung Permai Blok F No. 3, Kec. Sagulung, Batam', '2026-10-19 13:25:00', '2026-10-19 13:25:00'),
  (9, 'EB-261108-A2C3E4', 9, 1, 'Rizky Pratama', '2026-11-08 10:05:00', 'approved', 'completed', 'self_delivery', NULL, '2026-11-08 10:05:00', '2026-11-08 10:05:00'),
  (10, 'EB-261122-F5H6J7', 3, 1, 'Budi Santoso', '2026-11-22 14:50:00', 'approved', 'completed', 'pickup', 'Perum. Buana Impian Blok C4 No. 8, Kec. Batu Aji, Batam', '2026-11-22 14:50:00', '2026-11-22 14:50:00'),
  (11, 'EB-261203-K8M9N1', 2, 1, 'Siti Rahmawati', '2026-12-03 09:20:00', 'approved', 'completed', 'self_delivery', NULL, '2026-12-03 09:20:00', '2026-12-03 09:20:00'),
  (12, 'EB-261206-P2Q3R4', 5, 1, 'Ahmad Fauzi', '2026-12-06 11:10:00', 'approved', 'completed', 'pickup', 'Perum. Bengkong Harapan 1 Blok E No. 5, Kec. Bengkong, Batam', '2026-12-06 11:10:00', '2026-12-06 11:10:00'),
  (13, 'EB-261210-S5T6U7', 4, 1, 'Dewi Lestari', '2026-12-10 13:45:00', 'approved', 'completed', 'self_delivery', NULL, '2026-12-10 13:45:00', '2026-12-10 13:45:00'),
  (14, 'EB-261214-V8W9X1', 7, 1, 'Hendra Wijaya', '2026-12-14 10:30:00', 'approved', 'completed', 'pickup', 'Perum. Puri Agung 3 Blok G No. 19, Kec. Sei Beduk, Batam', '2026-12-14 10:30:00', '2026-12-14 10:30:00'),
  (15, 'EB-261218-Y2Z3A4', 6, 1, 'Rina Kartika', '2026-12-18 15:00:00', 'approved', 'completed', 'self_delivery', NULL, '2026-12-18 15:00:00', '2026-12-18 15:00:00'),
  (16, 'EB-261219-B5C6D7', 10, 1, 'Yuni Astuti', '2026-12-19 08:40:00', 'cancelled', 'cancelled', 'self_delivery', NULL, '2026-12-19 08:40:00', '2026-12-19 08:40:00'),
  (17, 'EB-261221-E8F9G1', 3, 1, 'Budi Santoso', '2026-12-21 09:15:00', 'approved', 'completed', 'pickup', 'Perum. Buana Impian Blok C4 No. 8, Kec. Batu Aji, Batam', '2026-12-21 09:15:00', '2026-12-21 09:15:00'),
  (18, 'EB-261222-H2J3K4', 8, 1, 'Nurul Hidayah', '2026-12-22 10:40:00', 'approved', 'completed', 'self_delivery', NULL, '2026-12-22 10:40:00', '2026-12-22 10:40:00'),
  (19, 'EB-261223-L5M6N7', 11, 1, 'Fajar Nugroho', '2026-12-23 14:20:00', 'approved', 'completed', 'self_delivery', NULL, '2026-12-23 14:20:00', '2026-12-23 14:20:00'),
  (20, 'EB-261224-P8Q9R1', 2, 1, 'Siti Rahmawati', '2026-12-24 11:05:00', 'approved', 'completed', 'pickup', 'Perum. Taman Baloi Indah Blok B2 No. 14, Kec. Batam Kota, Batam', '2026-12-24 11:05:00', '2026-12-24 11:05:00'),
  (21, 'EB-261225-S2T3U4', 9, 1, 'Rizky Pratama', '2026-12-25 13:30:00', 'approved', 'completed', 'self_delivery', NULL, '2026-12-25 13:30:00', '2026-12-25 13:30:00'),
  (22, 'EB-261226-V5W6X7', 10, 1, 'Yuni Astuti', '2026-12-26 09:50:00', 'approved', 'completed', 'self_delivery', NULL, '2026-12-26 09:50:00', '2026-12-26 09:50:00'),
  (23, 'EB-261227-Y8Z9A1', 5, 1, 'Ahmad Fauzi', '2026-12-27 10:15:00', 'approved', 'completed', 'pickup', 'Perum. Bengkong Harapan 1 Blok E No. 5, Kec. Bengkong, Batam', '2026-12-27 10:15:00', '2026-12-27 10:15:00'),
  (24, 'EB-261227-B2C3D4', 4, 1, 'Dewi Lestari', '2026-12-27 14:10:00', 'pending', 'weighing', 'self_delivery', NULL, '2026-12-27 14:10:00', '2026-12-27 14:10:00'),
  (25, 'EB-261227-E5F6G7', 6, 1, 'Rina Kartika', '2026-12-27 15:30:00', 'pending', 'pickup_confirmed', 'pickup', 'Komp. Nagoya Newtown Blok A No. 11, Kec. Lubuk Baja, Batam', '2026-12-27 15:30:00', '2026-12-27 15:30:00'),
  (26, 'EB-261227-H8J9K1', 11, NULL, 'Fajar Nugroho', '2026-12-27 17:05:00', 'pending', 'requested', 'pickup', 'Perum. Cendana Batam Centre Blok H No. 12, Kec. Batam Kota, Batam', '2026-12-27 17:05:00', '2026-12-27 17:05:00'),
  (27, 'EB-261227-L2M3N4', 7, NULL, 'Hendra Wijaya', '2026-12-27 18:20:00', 'pending', 'requested', 'self_delivery', NULL, '2026-12-27 18:20:00', '2026-12-27 18:20:00');

-- 3. Data Rincian Setoran (`detail_transaksi`)
INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_sampah`, `berat_kg`, `harga_saat_transaksi`, `subtotal`) VALUES
  (1, 1, 1, 4.50, 6500.00, 29250.00),
  (2, 1, 6, 8.00, 3800.00, 30400.00),
  (3, 2, 11, 2.50, 8500.00, 21250.00),
  (4, 2, 12, 6.00, 4200.00, 25200.00),
  (5, 3, 1, 3.20, 6500.00, 20800.00),
  (6, 3, 3, 2.80, 4800.00, 13440.00),
  (7, 3, 7, 4.00, 3500.00, 14000.00),
  (8, 4, 6, 10.50, 3800.00, 39900.00),
  (9, 4, 8, 5.00, 2900.00, 14500.00),
  (10, 5, 1, 5.00, 6500.00, 32500.00),
  (11, 5, 2, 1.50, 7200.00, 10800.00),
  (12, 5, 15, 6.00, 1800.00, 10800.00),
  (13, 6, 12, 9.50, 4200.00, 39900.00),
  (14, 6, 14, 7.00, 3500.00, 24500.00),
  (15, 7, 6, 12.00, 3800.00, 45600.00),
  (16, 7, 10, 4.50, 3000.00, 13500.00),
  (17, 8, 1, 4.00, 6500.00, 26000.00),
  (18, 8, 4, 3.50, 3800.00, 13300.00),
  (19, 8, 11, 2.00, 8500.00, 17000.00),
  (20, 9, 13, 1.20, 56000.00, 67200.00),
  (21, 9, 11, 3.00, 8500.00, 25500.00),
  (22, 10, 6, 9.00, 3800.00, 34200.00),
  (23, 10, 7, 5.50, 3500.00, 19250.00),
  (24, 10, 16, 4.00, 1500.00, 6000.00),
  (25, 11, 1, 6.50, 6500.00, 42250.00),
  (26, 11, 2, 2.00, 7200.00, 14400.00),
  (27, 11, 6, 7.50, 3800.00, 28500.00),
  (28, 12, 11, 4.20, 8500.00, 35700.00),
  (29, 12, 12, 8.00, 4200.00, 33600.00),
  (30, 13, 1, 5.40, 6500.00, 35100.00),
  (31, 13, 3, 3.60, 4800.00, 17280.00),
  (32, 13, 17, 4.00, 2000.00, 8000.00),
  (33, 14, 6, 11.00, 3800.00, 41800.00),
  (34, 14, 9, 4.50, 2600.00, 11700.00),
  (35, 14, 14, 5.00, 3500.00, 17500.00),
  (36, 15, 1, 4.80, 6500.00, 31200.00),
  (37, 15, 7, 6.20, 3500.00, 21700.00),
  (38, 15, 15, 5.00, 1800.00, 9000.00),
  (39, 16, 5, 0.00, 2800.00, 0.00),
  (40, 16, 18, 0.00, 800.00, 0.00),
  (41, 17, 1, 5.50, 6500.00, 35750.00),
  (42, 17, 6, 8.50, 3800.00, 32300.00),
  (43, 18, 11, 3.50, 8500.00, 29750.00),
  (44, 18, 1, 4.00, 6500.00, 26000.00),
  (45, 18, 4, 2.50, 3800.00, 9500.00),
  (46, 19, 6, 9.50, 3800.00, 36100.00),
  (47, 19, 7, 5.00, 3500.00, 17500.00),
  (48, 19, 10, 3.50, 3000.00, 10500.00),
  (49, 20, 1, 7.20, 6500.00, 46800.00),
  (50, 20, 11, 2.80, 8500.00, 23800.00),
  (51, 20, 17, 3.00, 2000.00, 6000.00),
  (52, 21, 13, 1.50, 56000.00, 84000.00),
  (53, 21, 12, 6.50, 4200.00, 27300.00),
  (54, 22, 1, 3.80, 6500.00, 24700.00),
  (55, 22, 6, 6.20, 3800.00, 23560.00),
  (56, 22, 8, 3.00, 2900.00, 8700.00),
  (57, 23, 6, 8.00, 3800.00, 30400.00),
  (58, 23, 1, 4.50, 6500.00, 29250.00),
  (59, 24, 1, 0.00, 6500.00, 0.00),
  (60, 24, 2, 0.00, 7200.00, 0.00),
  (61, 25, 6, 0.00, 3800.00, 0.00),
  (62, 25, 7, 0.00, 3500.00, 0.00),
  (63, 25, 11, 0.00, 8500.00, 0.00),
  (64, 26, 1, 0.00, 6500.00, 0.00),
  (65, 26, 3, 0.00, 4800.00, 0.00),
  (66, 27, 12, 0.00, 4200.00, 0.00),
  (67, 27, 14, 0.00, 3500.00, 0.00);

-- 4. Data Penarikan Saldo (`penarikan_saldo`)
INSERT INTO `penarikan_saldo` (`id_penarikan`, `kode_penarikan`, `id_pengguna`, `jumlah`, `bank_tujuan`, `nomor_rekening`, `nama_rekening`, `status`, `alasan_penolakan`, `referensi_transfer`, `ditinjau_pada`, `dibayar_pada`, `dibuat_pada`, `diperbarui_pada`) VALUES
  (1, 'WD-261015-A1B2C3', 2, 50000, 'BCA', 'eyJpdiI6IkpvdiszazA0RnJRRklpd3ZjYStnVVE9PSIsInZhbHVlIjoiSzY1NkxxWEYrTC9qT0ZnYU94b25FZz09IiwibWFjIjoiZGRkN2EyZDRiY2QzZDg0MDAyODU4MTA0YTBlNjQyNjlkZjQwZDc3ZDM4NTFhNGE2M2ZhMWM1OGRhZmJiOTBiMSIsInRhZyI6IiJ9', 'eyJpdiI6InpkL1ozYWxmcUlHaUF5dm9odzhMcGc9PSIsInZhbHVlIjoiUG40NGFTWERkSTg2RnM0bElGR0RLQT09IiwibWFjIjoiODE4YWEwNjZlYmIyNDgyNTIzNTBlYzc5M2QzNGM0MTY5YmJjZmM1MGNlZWM2ZWI0YzNlMWNiNDliY2E1NDVhNSIsInRhZyI6IiJ9', 'paid', NULL, 'TRF-BCA-261015001', '2026-10-15 10:30:00', '2026-10-15 14:00:00', '2026-10-15 09:00:00', '2026-10-15 14:00:00'),
  (2, 'WD-261112-D4E5F6', 3, 45000, 'BRI', 'eyJpdiI6IkoxVlgrSTc1blZnRVdhVjFFVUdlbGc9PSIsInZhbHVlIjoiR05GM3VSVFVrUjZnOXo4Q0VjbU1adz09IiwibWFjIjoiZjJhZWUxYzFkYjE5YWIyYTE1NDI4ZWU0MTM0Zjk2ZWM1ZTc1YzUwNzFmYmNmOWZhMGFiZjg0MDMyM2MzMDVmZiIsInRhZyI6IiJ9', 'eyJpdiI6Ikc2MzV6b3hFaUVjNnVVM3R0YkFmTVE9PSIsInZhbHVlIjoiY2NzVXp3VW5zL1dxZkMvMy9YVFpOdz09IiwibWFjIjoiM2RhYzk0YjgwYjNjZTBjZmE1NGJjOTljYjMxOTVkZDRmMTkwZjkyMDdiMDIzMjU1ODBkODg5ZGNiYWQ1YTdkOSIsInRhZyI6IiJ9', 'paid', NULL, 'TRF-BRI-261112002', '2026-11-12 11:15:00', '2026-11-12 15:20:00', '2026-11-12 09:45:00', '2026-11-12 15:20:00'),
  (3, 'WD-261205-G7H8J9', 9, 60000, 'ShopeePay', 'eyJpdiI6InhwdDV0ZXZjVHZ5SjFaNWJ1dGgxcFE9PSIsInZhbHVlIjoiVmEzMEZtVW1jRE9DWG1MYm5nN0E0UT09IiwibWFjIjoiNGIzODE1ZDgyMTRlM2VjYWE1ZjM4MTBkNTBlZWJlZTRkOTU1Y2JlODUzZGQ1ZDQwYmI2Y2NmOTY5ODFjMjA3ZCIsInRhZyI6IiJ9', 'eyJpdiI6InlsL0lNYk9kdTFMdjViU0R1L2pXSXc9PSIsInZhbHVlIjoibmJTaXJZTHl5a2VnZjZkOVQwcVVVZz09IiwibWFjIjoiNjAyNGI3ZmVmYTQyNWU1ZWRmMjgyZWZjNjAyZTgyZDJmY2U2MTI2MjFmMDgwZjcwZTk3ZmFiY2E4OWRjMjEwNiIsInRhZyI6IiJ9', 'paid', NULL, 'TRF-SPY-261205003', '2026-12-05 13:00:00', '2026-12-05 16:10:00', '2026-12-05 10:20:00', '2026-12-05 16:10:00'),
  (4, 'WD-261216-K1L2M3', 7, 50000, 'BNI', 'eyJpdiI6ImhhQ0tITVB1VmcySEJJREQ2V3JmQmc9PSIsInZhbHVlIjoiK1FKbkEzZGFaK2lrNWlBNXUvUDFQdz09IiwibWFjIjoiNTIxMDZkZmZhNDY3Mjk0OTJjNzE4NTdkNzI5YWM2ZDE1ZGFlZTczZTAyNzZiZjc1ZDA2Y2Q5ZGIyMGFkY2Y5ZSIsInRhZyI6IiJ9', 'eyJpdiI6Im4vSndVYmlRdmM0VlVJaU1aeVl6TVE9PSIsInZhbHVlIjoiM3gxZlZXZVF0RHZNQmJaUDV4VjFiQT09IiwibWFjIjoiY2ZlYjIyMTVhNDMzNDg1YzY0NGMwNDcyNTU4NzdhM2M1N2ZiZGI4NzUxMjc0MmJmZTcwZTc1ZjMyZGI0NzIyMyIsInRhZyI6IiJ9', 'paid', NULL, 'TRF-BNI-261216004', '2026-12-16 09:40:00', '2026-12-16 13:50:00', '2026-12-16 08:15:00', '2026-12-16 13:50:00'),
  (5, 'WD-261220-N4P5Q6', 4, 30000, 'DANA', 'eyJpdiI6Ik9TYkN4WXVpN29JY2NCTitpVjJmb2c9PSIsInZhbHVlIjoiQUx0empWQWwyaDhXRFpEMFNxejhOUT09IiwibWFjIjoiZmQ1MTI4MGY4YTM4YmNhMTAyNTI3NzM2ZjRlODY1MDBiMDRiZmFhOTE2YWY1NjJhOThlYWE1MGY1MDY3MTY2NiIsInRhZyI6IiJ9', 'eyJpdiI6IjlPZGFGSm11bXBUVzVmNFk1bjB1Q1E9PSIsInZhbHVlIjoiaUNaQmI5N1RJc3RhdkVDRk1YRWQvUT09IiwibWFjIjoiOGI2ZGYzNDNlZTUzNGY2OTYxYzdkOWUyNzcxMWRmM2NkODM0Mjc4NjhjMzYxNzRjZjJiODgwMDdjYzczMTEzNCIsInRhZyI6IiJ9', 'rejected', 'Nomor akun DANA belum terverifikasi, silakan periksa kembali.', NULL, '2026-12-20 14:20:00', NULL, '2026-12-20 11:00:00', '2026-12-20 14:20:00'),
  (6, 'WD-261224-R7S8T9', 5, 40000, 'Mandiri', 'eyJpdiI6Ik43RzI4M0pKUGNFQmtQQ3FDVzJUR1E9PSIsInZhbHVlIjoiR3V3aXp6SjFiZEVncWNYbElDZEpMQT09IiwibWFjIjoiNmM1YjZkMzJmZjQ2Zjk2YmQ3ZDNlNmUxMGIzYjZjZDYxNmQzNzQ5OWYyYWU2OTgyMjk2MzA4NjE5OWI4NmQwMiIsInRhZyI6IiJ9', 'eyJpdiI6IkFFdlhvN055bTVLd2RLbVREdHFKQ3c9PSIsInZhbHVlIjoiR3Y1VUlHV1dVdDdPK1pJUStRTTMvQT09IiwibWFjIjoiNTM4YjA4MWYwNDMxZGYwNzgwZTFhZjM1MDFiMTg4ZjBlOWJmYWQ4MjA2MDlkMjVhZjczZmNlMmJmYTQzYmI0MyIsInRhZyI6IiJ9', 'approved', NULL, NULL, '2026-12-25 09:30:00', NULL, '2026-12-24 16:40:00', '2026-12-25 09:30:00'),
  (7, 'WD-261226-U1V2W3', 2, 75000, 'BCA', 'eyJpdiI6ImZtNENuRmRycEFlZ284bVJLT3Y1OWc9PSIsInZhbHVlIjoiRndROFg1TkVzdkNVcFc3VVB0RVdHQT09IiwibWFjIjoiMmZlNDJlZTQ2NmE0NzU1YzE2NWJkN2MzMWQ5ODQ3MmJmYjY0NTAxOGFhNmQxMTEzMDE3MGJkZTNjNjg4NTI1ZCIsInRhZyI6IiJ9', 'eyJpdiI6IlFoWTdDK1VBenlqc2habmVLbWV4VVE9PSIsInZhbHVlIjoiZDFSTHhhWTBHZVJjbVV5aVhuekZudz09IiwibWFjIjoiMmUwNmZmOTFkNGI0NTg1NDQxODEzYTRiZDBhMDUyNzQyZjQ2NzJhMmM3YzdlYzYwN2Q4MzU1ZDY5NDdkYzYwZSIsInRhZyI6IiJ9', 'pending', NULL, NULL, NULL, NULL, '2026-12-26 15:10:00', '2026-12-26 15:10:00'),
  (8, 'WD-261227-X4Y5Z6', 10, 25000, 'Cash', 'eyJpdiI6IjZIR3hOYldkSTNHUi9SOXdzOU5zaEE9PSIsInZhbHVlIjoiaHNuYUtMU0w0SEtITVVSM0wxbmFrQT09IiwibWFjIjoiOTY3MGYwNmY4YjE2NWM4MjQ2YTgzYjZkZjg5M2Y1MmZiNDg0Y2NlYWRlZDMxMDA2ZjNkYTE0N2FjMmRmNzExNSIsInRhZyI6IiJ9', 'eyJpdiI6InZwdU5SN0RlajZHYnFmeldIWFJBRlE9PSIsInZhbHVlIjoiRU9oaEpHM1hweG1rMEFjUzVFaXBoQT09IiwibWFjIjoiMDFhYjhiN2I1ZmRmZDU5ZmQ4NzA3NDAyMjkwMmNkNTI2NTg1OWU4MjdjZTYxZjYxZjk2YzM4OTRiMDI4MTc0OCIsInRhZyI6IiJ9', 'pending', NULL, NULL, NULL, NULL, '2026-12-27 11:45:00', '2026-12-27 11:45:00'),
  (9, 'WD-261227-A9B8C7', 8, 20000, 'OVO', 'eyJpdiI6IkxqRWVGWWlIOUI1ekpwcDlvR1hXaEE9PSIsInZhbHVlIjoidXBqR3BBckhNdTdMbjgrNEhoREJwZz09IiwibWFjIjoiY2RjNzcyYWFjZDM0NzY2OWYwYTQ1YmQ2ZWZjOTk2YTVmNGE2M2ZlZmVmZGRiNjM5MTViYmQ1NmMxYWE3ZDdjNCIsInRhZyI6IiJ9', 'eyJpdiI6ImZza1BUQVVrNzlTRUVuWnVFN3RNK3c9PSIsInZhbHVlIjoiWWZ3Mm93MFozc3VVcXBKeDFTNGxQZz09IiwibWFjIjoiOWIyNGYyMWQ1MjE4YWUxZDUzOTkzYTY2NDFkOGE0M2YwMjViNmY3MTg2ZDg5NmNiNzE2Y2NiMzNkMzdjYWE0MCIsInRhZyI6IiJ9', 'cancelled', NULL, NULL, NULL, NULL, '2026-12-27 09:05:00', '2026-12-27 09:05:00');

COMMIT;
