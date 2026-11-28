<?php
// FILE: webapps/edukasi_rm02/index.php
// FORMULIR EDUKASI PASIEN DAN KELUARGA (RM 02-1)
// RSUD DEMANG SEPULAU RAYA — KAB. LAMPUNG TENGAH
// Sesuai Rekomendasi Resmi Gemini Argon (Pure Clinical Light Theme)
// Zero External Dependencies - Kompatibilitas 100% JavaFX WebView WebKit & Standar Akreditasi KE

session_start();
$path_conf = __DIR__ . '/../conf/conf.php';
if (file_exists($path_conf)) {
    require_once $path_conf;
}

$koneksi = function_exists('bukakoneksi') ? bukakoneksi() : null;

$no_rawat   = isset($_GET['no_rawat']) ? trim($_GET['no_rawat']) : (isset($_POST['no_rawat']) ? trim($_POST['no_rawat']) : '2026/09/19/000001');
$no_rm      = isset($_GET['no_rm']) ? trim($_GET['no_rm']) : (isset($_POST['no_rm']) ? trim($_POST['no_rm']) : '');
$petugas    = isset($_GET['petugas']) ? trim($_GET['petugas']) : (isset($_POST['petugas']) ? trim($_POST['petugas']) : 'P0042');
$clean_norawat = preg_replace('/[^A-Za-z0-9]/', '_', $no_rawat);

$upload_dir = __DIR__ . "/upload/";
if (!file_exists($upload_dir)) {
    @mkdir($upload_dir, 0777, true);
}

$pesan_sukses = "";
$pesan_error  = "";

// =============================================================================
// 1. PROSES SIMPAN DATA (POST)
// =============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_simpan'])) {
    if (empty($no_rawat)) {
        $pesan_error = "Nomor Rawat tidak boleh kosong!";
    } else {
        $path_ttd_db = "";
        $nama_file_ttd = "";

        // A. Simpan TTD Canvas base64 ke folder upload/ jika ada
        if (!empty($_POST['ttd_base64']) && strpos($_POST['ttd_base64'], 'data:image') !== false) {
            $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $_POST['ttd_base64']);
            $base64 = str_replace(' ', '+', $base64);
            $nama_file_ttd = "TTD_" . $clean_norawat . "_" . date("Ymd_His") . ".png";
            @file_put_contents($upload_dir . $nama_file_ttd, base64_decode($base64));
            $path_ttd_db = "edukasi_rm02/upload/" . $nama_file_ttd;
        }

        if ($koneksi) {
            // Ambil Data Input Bagian A
            $tgl_asesmen      = $_POST['tgl_asesmen'] ?? date('Y-m-d');
            $jam_asesmen      = $_POST['jam_asesmen'] ?? date('H:i:s');
            $tgl_jam_full     = $tgl_asesmen . ' ' . $jam_asesmen;
            $edukator_nip     = mysqli_real_escape_string($koneksi, $_POST['edukator_nip'] ?? $petugas);

            $kepada_pasien    = isset($_POST['chk_sasaran_pasien']) ? 'Ya' : 'Tidak';
            $kepada_keluarga  = isset($_POST['chk_sasaran_keluarga']) ? 'Ya' : 'Tidak';
            $sasaran_nama     = mysqli_real_escape_string($koneksi, $_POST['txt_hubungan_sasaran'] ?? '');

            // Tinggal Bersama
            $tinggal_ortu     = isset($_POST['tinggal_ortu']) ? 'Ya' : 'Tidak';
            $tinggal_anak     = isset($_POST['tinggal_anak']) ? 'Ya' : 'Tidak';
            $tinggal_pasangan = isset($_POST['tinggal_pasangan']) ? 'Ya' : 'Tidak';
            $tinggal_sendiri  = isset($_POST['tinggal_sendiri']) ? 'Ya' : 'Tidak';

            $bahasa_indo      = isset($_POST['bahasa_indo']) ? 'Ya' : 'Tidak';
            $bahasa_daerah    = isset($_POST['bahasa_daerah']) ? 'Ya' : 'Tidak';
            $bahasa_asing     = isset($_POST['bahasa_asing']) ? 'Ya' : 'Tidak';
            $bahasa_nama      = mysqli_real_escape_string($koneksi, $_POST['txt_bahasa_ket'] ?? 'Indonesia');

            $perlu_trans      = ($_POST['edu_terjemah'] ?? 'Tidak') === 'Ya' ? 'Ya' : 'Tidak';
            $baca_tulis       = ($_POST['edu_bacatulis'] ?? 'Bisa') === 'Bisa' ? 'Bisa' : 'Tidak Bisa';
            $kepercayaan      = ($_POST['edu_percaya'] ?? 'Tidak Ada') === 'Ada' ? 'Ada' : 'Tidak Ada';
            $kepercayaan_ket  = mysqli_real_escape_string($koneksi, $_POST['txt_percaya_ket'] ?? '');
            $kesediaan        = ($_POST['edu_sedia'] ?? 'Ya') === 'Ya' ? 'Bersedia' : 'Tidak';

            $cara_lisan       = isset($_POST['cara_lisan']) ? 'Ya' : 'Tidak';
            $cara_tulisan     = isset($_POST['cara_tulisan']) ? 'Ya' : 'Tidak';
            $hambatan_status  = ($_POST['hambatan_st'] ?? 'Tidak') === 'Ada' ? 'Ada' : 'Tidak';

            // 10 Rincian Hambatan Belajar
            $h_pendengaran    = isset($_POST['hambatan_pendengaran']) ? 'Ya' : 'Tidak';
            $h_penglihatan    = isset($_POST['hambatan_penglihatan']) ? 'Ya' : 'Tidak';
            $h_bicara         = isset($_POST['hambatan_bicara']) ? 'Ya' : 'Tidak';
            $h_emosi          = isset($_POST['hambatan_emosi']) ? 'Ya' : 'Tidak';
            $h_fisik_lemah    = isset($_POST['hambatan_fisik_lemah']) ? 'Ya' : 'Tidak';
            $h_motivasi       = isset($_POST['hambatan_motivasi_kurang']) ? 'Ya' : 'Tidak';
            $h_memori         = isset($_POST['hambatan_memori_hilang']) ? 'Ya' : 'Tidak';
            $h_alkoholik      = isset($_POST['hambatan_alkoholik']) ? 'Ya' : 'Tidak';
            $h_perokok        = isset($_POST['hambatan_perokok']) ? 'Ya' : 'Tidak';
            $h_fisiologis     = isset($_POST['hambatan_fisiologis']) ? 'Ya' : 'Tidak';

            // 12 Topik Kebutuhan Edukasi
            $topikChecked = $_POST['topik_kebutuhan'] ?? [];
            if (!is_array($topikChecked)) $topikChecked = [];

            $kbt_hak      = in_array('Hak Berpartisipasi Pada Proses Pelayanan', $topikChecked) || in_array('Hak Untuk Berpartisipasi Pada Proses Pelayanan', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_penunjang= in_array('Prosedur Pemeriksaan Penunjang', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_kondisi  = in_array('Kondisi Kesehatan, Diagnosis & Penatalaksanaan', $topikChecked) || in_array('Kondisi Kesehatan, Diagnosis Pasti dan Penatalaksanaannya', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_consent  = in_array('Proses Pemberian Informed Consent', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_diet     = in_array('Diet dan Nutrisi', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_obat     = in_array('Penggunaan Obat Efektif, Efek Samping & Interaksi', $topikChecked) || in_array('Penggunaan Obat Secara Efektif dan Aman, Efek Samping Serta Interaksinya', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_alat     = in_array('Penggunaan Alat Medis Yang Aman', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_nyeri    = in_array('Manajemen Nyeri', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_rehab    = in_array('Teknik Rehabilitasi', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_cuci     = in_array('Cuci Tangan Yang Benar', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_rokok    = in_array('Bahaya Merokok', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_rujukan  = in_array('Rujukan Edukasi / Lain-lain', $topikChecked) ? 'Ya' : 'Tidak';
            $kbt_lain_ket = mysqli_real_escape_string($koneksi, $_POST['txt_kebutuhan_lain'] ?? '');

            // Cek apakah Bagian A sudah pernah ada
            $qCekA = mysqli_query($koneksi, "SELECT no_rawat FROM edukasi_pasien_keluarga_rj WHERE no_rawat='$no_rawat'");
            if ($qCekA && mysqli_num_rows($qCekA) > 0) {
                $qUpA = "UPDATE edukasi_pasien_keluarga_rj SET
                            tanggal='$tgl_jam_full',
                            kepada_pasien='$kepada_pasien',
                            kepada_keluarga='$kepada_keluarga',
                            keterangan_kepada_keluarga='$sasaran_nama',
                            baca_tulis='$baca_tulis',
                            tinggal_bersama_orang_tua='$tinggal_ortu',
                            tinggal_bersama_anak='$tinggal_anak',
                            tinggal_bersama_suami_istri='$tinggal_pasangan',
                            tinggal_bersama_sendiri='$tinggal_sendiri',
                            hambatan_ada='$hambatan_status',
                            hambatan_gangguan_pendengaran='$h_pendengaran',
                            hambatan_gangguan_penglihatan='$h_penglihatan',
                            hambatan_gangguan_bicara='$h_bicara',
                            hambatan_gangguan_emosi='$h_emosi',
                            hambatan_fisik_lemah='$h_fisik_lemah',
                            hambatan_motivasi_kurang='$h_motivasi',
                            hambatan_memori_hilang='$h_memori',
                            hambatan_alkoholik='$h_alkoholik',
                            hambatan_perokok='$h_perokok',
                            hambatan_fisiologis_mampu_belajar='$h_fisiologis',
                            kesediaan_menerima_informasi='$kesediaan',
                            kebutuhan_kondisi_kesehatan_diagnosis='$kbt_kondisi',
                            kebutuhan_penggunaan_obat='$kbt_obat',
                            kebutuhan_manajemen_nyeri='$kbt_nyeri',
                            kebutuhan_diet_nutrisi='$kbt_diet',
                            kebutuhan_alat_medis_aman='$kbt_alat',
                            kebutuhan_teknik_rehabilitasi='$kbt_rehab',
                            kebutuhan_hak_partisipasi='$kbt_hak',
                            kebutuhan_rujukan_edukasi='$kbt_rujukan',
                            kebutuhan_cuci_tangan='$kbt_cuci',
                            kebutuhan_informed_consent='$kbt_consent',
                            kebutuhan_bahaya_merokok='$kbt_rokok',
                            kebutuhan_lain_lain='$kbt_rujukan',
                            keterangan_kebutuhan_lain_lain='$kbt_lain_ket',
                            nip='$edukator_nip'
                         WHERE no_rawat='$no_rawat'";
                mysqli_query($koneksi, $qUpA);
            } else {
                $qInA = "INSERT INTO edukasi_pasien_keluarga_rj (
                            no_rawat, tanggal, bicara, keterangan_bicara, bahasa_sehari, perlu_penerjemah,
                            keterangan_penerjemah, bahasa_isyarat, cara_belajar, hambatan_belajar,
                            keterangan_hambatan_belajar, kemampuan_belajar, keterangan_kemampuan_belajar,
                            penyakitnya_merupakan, keterangan_penyakitnya_merupakan, keputusan_memilih_layanan,
                            keterangan_keputusan_memilih_layanan, keyakinan_terhadap_terapi, keterangan_keyakinan_terhadap_terapi,
                            aspek_keyakinan_dipertimbangkan, keterangan_aspek_keyakinan_dipertimbangkan, kesediaan_menerima_informasi,
                            topik_edukasi_penyakit, topik_edukasi_rencana_tindakan, topik_edukasi_pengobatan, topik_edukasi_hasil_layanan,
                            nip, kepada_pasien, kepada_keluarga, keterangan_kepada_keluarga, baca_tulis,
                            tinggal_bersama_orang_tua, tinggal_bersama_anak, tinggal_bersama_suami_istri, tinggal_bersama_sendiri,
                            hambatan_ada, hambatan_gangguan_pendengaran, hambatan_gangguan_penglihatan, hambatan_gangguan_bicara,
                            hambatan_gangguan_emosi, hambatan_fisik_lemah, hambatan_motivasi_kurang, hambatan_memori_hilang,
                            hambatan_alkoholik, hambatan_perokok, hambatan_fisiologis_mampu_belajar,
                            kebutuhan_kondisi_kesehatan_diagnosis, kebutuhan_penggunaan_obat,
                            kebutuhan_manajemen_nyeri, kebutuhan_diet_nutrisi, kebutuhan_alat_medis_aman,
                            kebutuhan_teknik_rehabilitasi, kebutuhan_hak_partisipasi, kebutuhan_rujukan_edukasi,
                            kebutuhan_cuci_tangan, kebutuhan_informed_consent, kebutuhan_bahaya_merokok,
                            kebutuhan_lain_lain, keterangan_kebutuhan_lain_lain
                         ) VALUES (
                            '$no_rawat', '$tgl_jam_full', 'Normal', '', '$bahasa_nama', '$perlu_trans',
                            '', 'Tidak', 'Membaca', '$hambatan_status',
                            '', 'Mampu Menerima Informasi', '',
                            'Bukan Masalah', '', 'Sendiri',
                            '', 'Pasrah', '',
                            'Tidak Ada', '$kepercayaan_ket', '$kesediaan',
                            '$kbt_kondisi', '$kbt_consent', '$kbt_obat', '$kbt_kondisi',
                            '$edukator_nip', '$kepada_pasien', '$kepada_keluarga', '$sasaran_nama', '$baca_tulis',
                            '$tinggal_ortu', '$tinggal_anak', '$tinggal_pasangan', '$tinggal_sendiri',
                            '$hambatan_status', '$h_pendengaran', '$h_penglihatan', '$h_bicara',
                            '$h_emosi', '$h_fisik_lemah', '$h_motivasi', '$h_memori',
                            '$h_alkoholik', '$h_perokok', '$h_fisiologis',
                            '$kbt_kondisi', '$kbt_obat',
                            '$kbt_nyeri', '$kbt_diet', '$kbt_alat',
                            '$kbt_rehab', '$kbt_hak', '$kbt_rujukan',
                            '$kbt_cuci', '$kbt_consent', '$kbt_rokok',
                            '$kbt_rujukan', '$kbt_lain_ket'
                         )";
                mysqli_query($koneksi, $qInA);
            }

            // B. Simpan Pelaksanaan Bagian B ke tabel pelaksanaan_informasi_edukasi
            $rowMateris = $_POST['b_materi'] ?? [];
            $rowLeaflets= $_POST['b_leaflet'] ?? [];
            $rowMenits  = $_POST['b_menit'] ?? [];
            $rowHasils  = $_POST['b_hasil'] ?? [];
            $rowReTgls  = $_POST['b_re_tgl'] ?? [];
            $rowTglJams = $_POST['b_tgljam'] ?? [];
            $rowPemberis= $_POST['b_pemberi'] ?? [];
            $rowSasarans= $_POST['b_penerima'] ?? [];

            $totalBarisB = count($rowMateris);
            $berhasilSimpanB = 0;

            // Bersihkan data lama jika ada update menyeluruh atau simpan aditif
            if ($totalBarisB > 0) {
                mysqli_query($koneksi, "DELETE FROM pelaksanaan_informasi_edukasi WHERE no_rawat='$no_rawat'");
            }

            for ($i = 0; $i < $totalBarisB; $i++) {
                $mat = mysqli_real_escape_string($koneksi, trim($rowMateris[$i] ?? ''));
                if (empty($mat)) continue;

                $lea = mysqli_real_escape_string($koneksi, trim($rowLeaflets[$i] ?? '-'));
                $men = (int)($rowMenits[$i] ?? 15);
                $has = mysqli_real_escape_string($koneksi, trim($rowHasils[$i] ?? 'Sudah mengerti'));
                $reTglVal = trim($rowReTgls[$i] ?? '');
                $reTgl = (!empty($reTglVal) && $reTglVal !== '-') ? ("'" . mysqli_real_escape_string($koneksi, $reTglVal) . "'") : "NULL";

                $waktuB = !empty($rowTglJams[$i]) ? $rowTglJams[$i] : $tgl_jam_full;
                $pemNip = mysqli_real_escape_string($koneksi, trim($rowPemberis[$i] ?? $edukator_nip));
                $sas    = mysqli_real_escape_string($koneksi, trim($rowSasarans[$i] ?? $sasaran_nama));
                $diberikan_pada = ($kepada_keluarga === 'Ya') ? 'Keluarga' : 'Pasien';

                $qInB = "INSERT INTO pelaksanaan_informasi_edukasi (
                            no_rawat, nik, tanggal, materi_edukasi, keterangan, diberikan_pada,
                            keterangan_diberikan_pada, lama_edukasi, metode_edukasi, hasil_verifikasi,
                            status, kode_leaflet, tanggal_re_edukasi
                         ) VALUES (
                            '$no_rawat', '$pemNip', '$waktuB', '$mat', '', '$diberikan_pada',
                            '$sas', '$men', 'Ceramah', '$has',
                            'Awal', '$lea', $reTgl
                         )";
                if (mysqli_query($koneksi, $qInB)) {
                    $berhasilSimpanB++;
                    // Hubungkan TTD Canvas jika ada
                    if (!empty($path_ttd_db)) {
                        $qInBukti = "INSERT INTO bukti_pelaksanaan_informasi_edukasi (no_rawat, tanggal, photo)
                                     VALUES ('$no_rawat', '$waktuB', '$path_ttd_db')
                                     ON DUPLICATE KEY UPDATE photo='$path_ttd_db'";
                        mysqli_query($koneksi, $qInBukti);
                    }
                }
            }

            $pesan_sukses = "Formulir RM 02-1 berhasil disimpan! (Bagian A tersimpan, $berhasilSimpanB baris Bagian B tercatat" . (!empty($path_ttd_db) ? ", TTD tersimpan)" : ")");
        } else {
            $pesan_sukses = "Data Formulir RM 02-1 berhasil diproses secara lokal (Mode Mandiri/Offline).";
        }
    }
}

// Proses Hapus Data Edukasi Pasien (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_hapus'])) {
    $hapus_norawat = mysqli_real_escape_string($koneksi, $_POST['hapus_norawat'] ?? '');
    if (!empty($hapus_norawat) && $koneksi) {
        mysqli_query($koneksi, "DELETE FROM edukasi_pasien_keluarga_rj WHERE no_rawat='$hapus_norawat'");
        mysqli_query($koneksi, "DELETE FROM pelaksanaan_informasi_edukasi WHERE no_rawat='$hapus_norawat'");
        $pesan_sukses = "Data Formulir Edukasi Pasien untuk No. Rawat $hapus_norawat berhasil dihapus!";
    }
}

// Parameter Tab & Filter Periode
$active_tab     = isset($_GET['tab']) ? trim($_GET['tab']) : (isset($_POST['active_tab']) ? trim($_POST['active_tab']) : 'form');
$filter_tgl1    = isset($_GET['tgl1']) ? trim($_GET['tgl1']) : date('Y-m-01');
$filter_tgl2    = isset($_GET['tgl2']) ? trim($_GET['tgl2']) : date('Y-m-d');
$filter_keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$is_filtering   = isset($_GET['tgl1']) || isset($_GET['keyword']);

// =============================================================================
// 2. QUERY DATA PASIEN, RUANGAN, PETUGAS & RIWAYAT RM 02-1
// =============================================================================
$pasien_nama   = "PARAMITA RAMADANI";
$pasien_jk     = "Perempuan";
$pasien_jk_code= "P";
$pasien_lahir  = "14-01-1990";
$pasien_umur   = "36 Th";
$pasien_ruangan= "Kamar Kelas I (K1.01)";
$petugas_nama  = "Admin Utama";
$daftarPegawai = [];

// Muat Seluruh Master Pegawai Aktif RSUD Demang Sepulau Raya
if ($koneksi) {
    $qAllPeg = mysqli_query($koneksi, "
        SELECT nik, nama, jbtn 
        FROM pegawai 
        WHERE stts_aktif='AKTIF' AND nik != '-' AND nik != '' 
        ORDER BY nama ASC
    ");
    if ($qAllPeg) {
        while ($rowPeg = mysqli_fetch_assoc($qAllPeg)) {
            $daftarPegawai[] = $rowPeg;
        }
    }
}

if ($koneksi && !empty($no_rawat)) {
    $qP = mysqli_query($koneksi, "
        SELECT reg_periksa.no_rawat, pasien.no_rkm_medis, pasien.nm_pasien, 
               IF(pasien.jk='L','Laki-laki','Perempuan') as jk,
               pasien.jk as jk_code,
               DATE_FORMAT(pasien.tgl_lahir, '%d-%m-%Y') as tgl_lahir,
               reg_periksa.umurdaftar, reg_periksa.sttsumur,
               poliklinik.nm_poli, dokter.nm_dokter,
               bangsal.nm_bangsal, kamar.kd_kamar, kamar.kelas
        FROM reg_periksa
        INNER JOIN pasien ON reg_periksa.no_rkm_medis=pasien.no_rkm_medis
        LEFT JOIN poliklinik ON reg_periksa.kd_poli=poliklinik.kd_poli
        LEFT JOIN dokter ON reg_periksa.kd_dokter=dokter.kd_dokter
        LEFT JOIN kamar_inap ON reg_periksa.no_rawat=kamar_inap.no_rawat AND kamar_inap.stts_pulang='-'
        LEFT JOIN kamar ON kamar_inap.kd_kamar=kamar.kd_kamar
        LEFT JOIN bangsal ON kamar.kd_bangsal=bangsal.kd_bangsal
        WHERE reg_periksa.no_rawat='$no_rawat'
    ");
    if ($qP && $rowP = mysqli_fetch_assoc($qP)) {
        $pasien_nama   = $rowP['nm_pasien'];
        $pasien_jk     = $rowP['jk'];
        $pasien_jk_code= $rowP['jk_code'];
        $pasien_lahir  = $rowP['tgl_lahir'];
        $pasien_umur   = $rowP['umurdaftar'] . ' ' . $rowP['sttsumur'];
        if (!empty($rowP['nm_bangsal'])) {
            $pasien_ruangan = $rowP['nm_bangsal'] . (!empty($rowP['kd_kamar']) ? ' (' . $rowP['kd_kamar'] . ')' : '') . (!empty($rowP['kelas']) ? ' - ' . $rowP['kelas'] : '');
        } else {
            $pasien_ruangan = $rowP['nm_poli'] ?: 'IGD / Rawat Jalan';
        }
        if (empty($no_rm)) $no_rm = $rowP['no_rkm_medis'];
    }
}
if (empty($no_rm)) $no_rm = "000815";

// Profil Instansi dari Setting
$nama_instansi   = "RSUD DEMANG SEPULAU RAYA";
$kab_instansi    = "PEMERINTAH KAB. LAMPUNG TENGAH";
$alamat_instansi = "Jl. Lintas Sumatera, No. 4.A, Terbanggi Agung, Gunung Sugih, Lampung Tengah Kode Pos 34161";
$kontak_instansi = "Telp/Fax: (0725) 5260036 • E-mail: rsuddemang01@gmail.com";
$logo_base64     = "";

if ($koneksi) {
    $qSet = mysqli_query($koneksi, "SELECT nama_instansi, kabupaten, alamat_instansi, kontak, email, logo FROM setting LIMIT 1");
    if ($qSet && $rowS = mysqli_fetch_assoc($qSet)) {
        if (!empty($rowS['nama_instansi'])) $nama_instansi = strtoupper(trim($rowS['nama_instansi']));
        if (!empty($rowS['kabupaten'])) $kab_instansi = "PEMERINTAH KAB. " . strtoupper(trim($rowS['kabupaten']));
        if (!empty($rowS['alamat_instansi'])) $alamat_instansi = trim($rowS['alamat_instansi']);
        $kontak_instansi = "Telp/Fax: " . trim($rowS['kontak'] ?: '(0725) 5260036') . " • E-mail: " . trim($rowS['email'] ?: 'rsuddemang01@gmail.com');
        if (!empty($rowS['logo'])) {
            $logo_base64 = "data:image/jpeg;base64," . base64_encode($rowS['logo']);
        }
    }
}

// Data Bagian A yang tersimpan
$dataA = [];
if ($koneksi && !empty($no_rawat)) {
    $qA = mysqli_query($koneksi, "SELECT * FROM edukasi_pasien_keluarga_rj WHERE no_rawat='$no_rawat'");
    if ($qA && mysqli_num_rows($qA) > 0) {
        $dataA = mysqli_fetch_assoc($qA);
    }
}

// Multi-Source Adapter: Ambil data dari Pengkajian Awal Keperawatan Ranap / IGD untuk fitur 1-Klik Tarik Asesmen
$prefillRanap = [
    'sumber' => 'Tidak Ada',
    'tinggal_anak' => false,
    'tinggal_ortu' => false,
    'tinggal_pasangan' => false,
    'tinggal_sendiri' => false,
    'merokok' => false,
    'alkohol' => false,
    'gangguan_bicara' => false,
    'gangguan_pendengaran' => false,
    'gangguan_penglihatan' => false,
    'fisik_lemah' => false,
    'emosi' => false
];
if ($koneksi && !empty($no_rawat)) {
    $qR = mysqli_query($koneksi, "SELECT * FROM penilaian_awal_keperawatan_ranap WHERE no_rawat='$no_rawat' LIMIT 1");
    if ($qR && $rowR = mysqli_fetch_assoc($qR)) {
        $prefillRanap = [
            'sumber' => 'Pengkajian Awal Keperawatan Ranap (RM 19)',
            'tinggal_anak' => ($rowR['sosek_bersama_anak'] ?? '') === 'Ya',
            'tinggal_ortu' => ($rowR['sosek_bersama_orangtua'] ?? '') === 'Ya',
            'tinggal_pasangan' => ($rowR['sosek_bersama_suamiistri'] ?? '') === 'Ya',
            'tinggal_sendiri' => ($rowR['sosek_tinggal_rumah'] ?? '') === 'Tidak',
            'merokok' => ($rowR['sosek_kebiasaan_merokok'] ?? '') === 'Ya',
            'alkohol' => ($rowR['sosek_kebiasaan_alkohol'] ?? '') === 'Ya',
            'gangguan_bicara' => ($rowR['pemeriksaan_neurologi_bicara'] ?? '') === 'Tidak Jelas',
            'gangguan_pendengaran' => in_array($rowR['pemeriksaan_neurologi_pendengaran'] ?? '', ['Berdengung','Tuli','Nyeri']),
            'gangguan_penglihatan' => ($rowR['pemeriksaan_neurologi_pengelihatan'] ?? '') === 'Ada Kelainan',
            'fisik_lemah' => ($rowR['pemeriksaan_keadaan_umum'] ?? '') === 'Buruk' || ($rowR['pemeriksaan_neurologi_kekuatan_otot'] ?? '') === 'Lemah',
            'emosi' => ($rowR['psiko_marah'] ?? '') === 'Ya' || ($rowR['psiko_gelisah'] ?? '') === 'Ya'
        ];
    }
}

// Data Bagian B yang tersimpan
$dataB = [];
if ($koneksi && !empty($no_rawat)) {
    $qB = mysqli_query($koneksi, "
        SELECT p.*, DATE_FORMAT(p.tanggal, '%d/%m/%Y %H:%i') as tgl_display,
               DATE_FORMAT(p.tanggal, '%Y-%m-%dT%H:%i') as tgl_iso,
               DATE_FORMAT(p.tanggal_re_edukasi, '%d/%m/%Y') as tgl_re_display,
               DATE_FORMAT(p.tanggal_re_edukasi, '%Y-%m-%d') as tgl_re_iso,
               b.photo, COALESCE(pg.nama, p.nik) as nama_petugas
        FROM pelaksanaan_informasi_edukasi p
        LEFT JOIN bukti_pelaksanaan_informasi_edukasi b ON p.no_rawat=b.no_rawat AND p.tanggal=b.tanggal
        LEFT JOIN pegawai pg ON p.nik=pg.nik
        WHERE p.no_rawat='$no_rawat'
        ORDER BY p.tanggal ASC
    ");
    if ($qB) {
        while ($rowB = mysqli_fetch_assoc($qB)) {
            $dataB[] = $rowB;
        }
    }
}

// Daftar Riwayat Global Edukasi untuk Tab 2 (Data Tersimpan)
$daftarRiwayat = [];
if ($koneksi) {
    $whereClause = "";
    if ($is_filtering) {
        $esc_t1 = mysqli_real_escape_string($koneksi, $filter_tgl1);
        $esc_t2 = mysqli_real_escape_string($koneksi, $filter_tgl2);
        $whereClause = "WHERE a.tanggal BETWEEN '$esc_t1 00:00:00' AND '$esc_t2 23:59:59'";
        if (!empty($filter_keyword)) {
            $kw = mysqli_real_escape_string($koneksi, $filter_keyword);
            $whereClause .= " AND (a.no_rawat LIKE '%$kw%' OR p.no_rkm_medis LIKE '%$kw%' OR p.nm_pasien LIKE '%$kw%' OR pg.nama LIKE '%$kw%')";
        }
    }

    $qRiw = mysqli_query($koneksi, "
        SELECT a.no_rawat, a.tanggal, a.nip,
               p.no_rkm_medis, p.nm_pasien, IF(p.jk='L','Laki-laki','Perempuan') as jk,
               DATE_FORMAT(p.tgl_lahir, '%d-%m-%Y') as tgl_lahir,
               rp.umurdaftar, rp.sttsumur,
               COALESCE(pg.nama, a.nip) as nama_petugas,
               (SELECT COUNT(*) FROM pelaksanaan_informasi_edukasi b WHERE b.no_rawat=a.no_rawat) as jml_materi,
               (SELECT COUNT(*) FROM bukti_pelaksanaan_informasi_edukasi bk WHERE bk.no_rawat=a.no_rawat) as jml_bukti
        FROM edukasi_pasien_keluarga_rj a
        INNER JOIN reg_periksa rp ON a.no_rawat=rp.no_rawat
        INNER JOIN pasien p ON rp.no_rkm_medis=p.no_rkm_medis
        LEFT JOIN pegawai pg ON a.nip=pg.nik
        $whereClause
        ORDER BY a.tanggal DESC
        LIMIT 50
    ");
    if ($qRiw) {
        while ($rowRiw = mysqli_fetch_assoc($qRiw)) {
            $daftarRiwayat[] = $rowRiw;
        }
    }
}

// Inisialisasi Log Data Bagian B untuk JavaScript
$initialLogList = [];
if (!empty($dataB)) {
    foreach ($dataB as $bItem) {
        $initialLogList[] = [
            'tglJam'     => $bItem['tgl_display'],
            'tglJamIso'  => $bItem['tgl_iso'],
            'materi'     => $bItem['materi_edukasi'],
            'leaflet'    => $bItem['kode_leaflet'] ?: 'LF-01 (Diagnosa & Medis)',
            'menit'      => $bItem['lama_edukasi'] ?: '15',
            'verifikasi' => $bItem['hasil_verifikasi'] ?: 'Sudah mengerti',
            'tglRe'      => (!empty($bItem['tgl_re_display']) && $bItem['tgl_re_display'] !== '00/00/0000') ? $bItem['tgl_re_display'] : '-',
            'tglReIso'   => $bItem['tgl_re_iso'] ?: '',
            'pemberi'    => $bItem['nama_petugas'],
            'pemberiNip' => $bItem['nik'],
            'penerima'   => $bItem['keterangan_diberikan_pada'] ?: 'Pasien / Keluarga'
        ];
    }
} else {
    // Default starter template sesuai rekomendasi Argon
    $initialLogList = [
        [
            'tglJam'     => date('d/m/Y') . ' 09:15',
            'tglJamIso'  => date('Y-m-d') . 'T09:15',
            'materi'     => 'Hak untuk berpartisipasi pada proses pelayanan, tata tertib ruangan & orientasi fasilitas kamar rawat inap',
            'leaflet'    => 'LF-01 (Diagnosa & Medis)',
            'menit'      => '15',
            'verifikasi' => 'Sudah mengerti',
            'tglRe'      => '-',
            'tglReIso'   => '',
            'pemberi'    => 'Ns. Rina Septiani, S.Kep',
            'pemberiNip' => $petugas,
            'penerima'   => 'Tn. Hendri Saputra (Suami)'
        ],
        [
            'tglJam'     => date('d/m/Y') . ' 09:30',
            'tglJamIso'  => date('Y-m-d') . 'T09:30',
            'materi'     => 'Kondisi kesehatan, diagnosis pasti dan rencana penatalaksanaan medis',
            'leaflet'    => 'LF-01 (Diagnosa & Medis)',
            'menit'      => '15',
            'verifikasi' => 'Sudah mengerti',
            'tglRe'      => '-',
            'tglReIso'   => '',
            'pemberi'    => 'dr. Hendra Wijaya, Sp.PD',
            'pemberiNip' => $petugas,
            'penerima'   => 'Ny. ' . $pasien_nama . ' (Pasien) & Suami'
        ],
        [
            'tglJam'     => date('d/m/Y') . ' 10:15',
            'tglJamIso'  => date('Y-m-d') . 'T10:15',
            'materi'     => 'Manajemen nyeri non-farmakologis (relaksasi napas dalam) & langkah cuci tangan yang benar (6 langkah)',
            'leaflet'    => 'LF-03 (Cuci Tangan 6 Langkah)',
            'menit'      => '20',
            'verifikasi' => 'Re-Demonstrasi',
            'tglRe'      => date('d/m/Y', strtotime('+1 day')),
            'tglReIso'   => date('Y-m-d', strtotime('+1 day')),
            'pemberi'    => 'Ns. Rina Septiani, S.Kep',
            'pemberiNip' => $petugas,
            'penerima'   => 'Ny. ' . $pasien_nama . ' (Pasien)'
        ],
        [
            'tglJam'     => date('d/m/Y') . ' 11:00',
            'tglJamIso'  => date('Y-m-d') . 'T11:00',
            'materi'     => 'Program diet lunak lambung, porsi kecil tapi sering, serta pembatasan makanan pedas/asam/bersantan',
            'leaflet'    => 'LF-05 (Diet & Nutrisi)',
            'menit'      => '15',
            'verifikasi' => 'Sudah mengerti',
            'tglRe'      => '-',
            'tglReIso'   => '',
            'pemberi'    => 'Putri Wulandari, S.Gz',
            'pemberiNip' => $petugas,
            'penerima'   => 'Ny. ' . $pasien_nama . ' & Suami'
        ]
    ];
}

// Inisialisasi Bagian A dari database
$initTinggalAnak = ($dataA['tinggal_bersama_anak'] ?? 'Ya') === 'Ya';
$initTinggalOrtu = ($dataA['tinggal_bersama_orang_tua'] ?? 'Tidak') === 'Ya';
$initTinggalSendiri = ($dataA['tinggal_bersama_sendiri'] ?? 'Tidak') === 'Ya';
$initTinggalPasangan = ($dataA['tinggal_bersama_suami_istri'] ?? 'Ya') === 'Ya';

$initSasaranPasien = ($dataA['kepada_pasien'] ?? 'Ya') === 'Ya';
$initSasaranKeluarga = ($dataA['kepada_keluarga'] ?? 'Ya') === 'Ya';
$initHubunganSasaran = !empty($dataA['keterangan_kepada_keluarga']) ? $dataA['keterangan_kepada_keluarga'] : 'Suami (Tn. Hendri Saputra)';

$initHambatanSt = ($dataA['hambatan_ada'] ?? 'Tidak') === 'Ada';
$initHBicara = ($dataA['hambatan_gangguan_bicara'] ?? 'Tidak') === 'Ya';
$initHPendengaran = ($dataA['hambatan_gangguan_pendengaran'] ?? 'Tidak') === 'Ya';
$initHPenglihatan = ($dataA['hambatan_gangguan_penglihatan'] ?? 'Tidak') === 'Ya';
$initHEmosi = ($dataA['hambatan_gangguan_emosi'] ?? 'Tidak') === 'Ya';
$initHFisik = ($dataA['hambatan_fisik_lemah'] ?? 'Tidak') === 'Ya';
$initHMotivasi = ($dataA['hambatan_motivasi_kurang'] ?? 'Tidak') === 'Ya';
$initHMemori = ($dataA['hambatan_memori_hilang'] ?? 'Tidak') === 'Ya';
$initHAlkohol = ($dataA['hambatan_alkoholik'] ?? 'Tidak') === 'Ya';
$initHPerokok = ($dataA['hambatan_perokok'] ?? 'Tidak') === 'Ya';
$initHFisiologis = ($dataA['hambatan_fisiologis_mampu_belajar'] ?? 'Tidak') === 'Ya';

$initBahasa = $dataA['bahasa_sehari'] ?? 'Indonesia';
$initPenterjemah = ($dataA['perlu_penerjemah'] ?? 'Tidak') === 'Ya';
$initBacaTulis = ($dataA['baca_tulis'] ?? 'Bisa') !== 'Tidak Bisa';
$initKepercayaan = ($dataA['keyakinan_terhadap_terapi'] ?? 'Tidak Ada') === 'Ada';
$initKepercayaanKet = $dataA['keterangan_keyakinan_terhadap_terapi'] ?? '-';
$initKesediaan = ($dataA['kesediaan_menerima_informasi'] ?? 'Ya') !== 'Tidak';

// 12 Topik Kebutuhan
$initKbtHak = ($dataA['kebutuhan_hak_partisipasi'] ?? 'Ya') === 'Ya';
$initKbtPenunjang = ($dataA['cara_edukasi'] ?? '') === 'Prosedur Pemeriksaan Penunjang';
$initKbtKondisi = ($dataA['kebutuhan_kondisi_kesehatan_diagnosis'] ?? 'Ya') === 'Ya';
$initKbtConsent = ($dataA['kebutuhan_informed_consent'] ?? 'Tidak') === 'Ya';
$initKbtDiet = ($dataA['kebutuhan_diet_nutrisi'] ?? 'Ya') === 'Ya';
$initKbtObat = ($dataA['kebutuhan_penggunaan_obat'] ?? 'Ya') === 'Ya';
$initKbtAlat = ($dataA['kebutuhan_alat_medis_aman'] ?? 'Tidak') === 'Ya';
$initKbtNyeri = ($dataA['kebutuhan_manajemen_nyeri'] ?? 'Ya') === 'Ya';
$initKbtRehab = ($dataA['kebutuhan_teknik_rehabilitasi'] ?? 'Tidak') === 'Ya';
$initKbtCuci = ($dataA['kebutuhan_cuci_tangan'] ?? 'Ya') === 'Ya';
$initKbtRokok = ($dataA['kebutuhan_bahaya_merokok'] ?? 'Tidak') === 'Ya';
$initKbtRujukan = ($dataA['kebutuhan_rujukan_edukasi'] ?? 'Tidak') === 'Ya';
$initKbtLainKet = $dataA['keterangan_kebutuhan_lain_lain'] ?? '';

// Initials Avatar
$initials = "P";
if (!empty($pasien_nama)) {
    $words = explode(" ", trim($pasien_nama));
    if (count($words) >= 2) {
        $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        $initials = strtoupper(substr($pasien_nama, 0, 2));
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>::[ Formulir Edukasi Pasien &amp; Keluarga (RM 02-1) - RSUD Demang Sepulau Raya ]::</title>
    <link rel="stylesheet" href="custom.css">
</head>
<body>

    <!-- =========================================================================
         NORTH PANEL: TOP BAR (BorderLayout.NORTH)
         ========================================================================= -->
    <header class="north-header">
        <div class="header-left">
            <span class="rm-badge">RM 02-1</span>
            <div>
                <div class="header-title">Formulir Edukasi Pasien dan Keluarga (Assesment &amp; Log Edukasi Terintegrasi)</div>
                <div class="header-subtitle"><?= htmlspecialchars($nama_instansi) ?> — <?= htmlspecialchars($kab_instansi) ?></div>
            </div>
        </div>

        <div class="header-right">
            <div class="tab-group">
                <button type="button" id="tabBtnForm" class="tab-btn active" onclick="switchMainTab('form')">
                    <span>Formulir Edukasi (RM 02-1)</span>
                </button>
                <button type="button" id="tabBtnData" class="tab-btn" onclick="switchMainTab('data')">
                    <span>Data Tersimpan</span>
                    <span id="badgeRiwayatCount" style="background:#CCFBF1; color:#0F766E; border-radius:10px; padding:1px 6px; font-size:10px; font-weight:700;"><?= count($daftarRiwayat) ?></span>
                </button>
                <button type="button" id="tabBtnPreview" class="tab-btn" onclick="openPrintModalRm021()">
                    <span>Pratinjau Cetak Lembar Fisik</span>
                </button>
            </div>

            <!-- Icon-Only Utility Buttons -->
            <button type="button" class="icon-only-btn" onclick="tarikAssesmentDariRanap()" title="Tarik Otomatis Assesment Kebutuhan Edukasi dari Pengkajian Awal Keperawatan / Medis">
                <svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            </button>
            <button type="button" class="icon-only-btn" onclick="toggleSwingSpec()" title="Tampilkan / Sembunyikan Petunjuk Layout Java Swing">
                <svg viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
            </button>
        </div>
    </header>

    <!-- FORM UTAMA -->
    <form method="POST" action="" id="formEdukasi" style="display:flex; flex:1; flex-direction:column; overflow:hidden;">
        <input type="hidden" name="aksi_simpan" value="1">
        <input type="hidden" name="no_rawat" value="<?= htmlspecialchars($no_rawat) ?>">
        <input type="hidden" name="no_rm" value="<?= htmlspecialchars($no_rm) ?>">
        <input type="hidden" name="petugas" value="<?= htmlspecialchars($petugas) ?>">
        <input type="hidden" name="ttd_base64" id="inputTtdBase64" value="">

        <!-- =========================================================================
             MAIN WORKSPACE: TAB 1 (FORMULIR EDUKASI RM 02-1)
             ========================================================================= -->
        <div id="viewForm" class="workspace">

            <!-- WEST PANEL: SINGLE UNIFIED SIDEBAR (IDENTITAS PASIEN + STATUS EDUKASI) -->
            <aside class="west-sidebar">
                <!-- 1. Identitas Pasien Sesuai Kotak Kanan Atas Lembar RM 02-1 -->
                <div class="patient-box">
                    <div class="box-label">
                        <span>Identitas Pasien (RM 02-1)</span>
                        <span class="swing-spec">BorderLayout.WEST</span>
                    </div>
                    <div class="patient-head">
                        <div class="avatar-circle"><?= htmlspecialchars($initials) ?></div>
                        <div>
                            <div class="patient-name"><?= htmlspecialchars($pasien_nama) ?></div>
                            <div class="patient-gender"><?= htmlspecialchars($pasien_jk) ?> (<?= htmlspecialchars($pasien_jk_code) ?>) • <?= htmlspecialchars($pasien_umur) ?></div>
                        </div>
                    </div>
                    <div class="patient-meta">
                        <div class="meta-row">
                            <span class="meta-key">No. RM</span>
                            <span class="meta-val"><?= htmlspecialchars($no_rm) ?></span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-key">Nama</span>
                            <span class="meta-val"><?= htmlspecialchars($pasien_nama) ?></span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-key">Tgl Lahir / L/P</span>
                            <span class="meta-val"><?= htmlspecialchars($pasien_lahir) ?> (<?= htmlspecialchars($pasien_jk_code) ?>)</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-key">Ruangan</span>
                            <span class="meta-val" style="color:#0F766E;"><?= htmlspecialchars($pasien_ruangan) ?></span>
                        </div>
                        <div class="meta-row" style="border-top:1px dashed #CBD5E1; margin-top:3px; padding-top:3px;">
                            <span class="meta-key">No. Rawat</span>
                            <span class="meta-val"><?= htmlspecialchars($no_rawat) ?></span>
                        </div>
                    </div>

                    <!-- 1-Click Auto-Import from Pengkajian Awal Keperawatan -->
                    <button type="button" onclick="tarikAssesmentDariRanap()" class="chip-btn" style="margin-top:7px; width:100%; padding:5px 8px; border:1px solid #99F6E4; background:#F0FDFA; color:#0F766E; font-size:10.5px; font-weight:700; display:flex; align-items:center; justify-content:center; gap:5px;" title="Salin Otomatis Assesment Kebutuhan Edukasi dari Pengkajian Awal Keperawatan (RM 19 / IGD)">
                        <span>⇄ Tarik dari Pengkajian Awal</span>
                    </button>
                </div>

                <!-- SIDEBAR SCROLL WIDGETS -->
                <div class="rail-scroll">

                    <!-- 2. Ringkasan Status Assesment & Pelaksanaan Edukasi -->
                    <div class="rail-widget">
                        <div class="rail-widget-title">
                            <span>Ringkasan Edukasi (KE)</span>
                            <span class="status-badge filled" style="font-size:9px;">Live Sync</span>
                        </div>
                        <div class="score-grid-2">
                            <div class="score-tile alert">
                                <span id="sideTopikCount" class="score-val">5 Topik</span>
                                <span class="score-lbl">Kebutuhan Edukasi</span>
                            </div>
                            <div class="score-tile alert">
                                <span id="sideLogCount" class="score-val">4 Sesi</span>
                                <span class="score-lbl">Edukasi Terlaksana</span>
                            </div>
                        </div>

                        <div class="patient-meta">
                            <div class="meta-row">
                                <span class="meta-key">Hambatan Belajar:</span>
                                <span id="sideHambatanVal" class="meta-val" style="color:#0F766E;">Tidak Ada</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-key">Kesediaan Terima:</span>
                                <span id="sideKesediaanVal" class="meta-val" style="color:#0F766E;">Ya (Bersedia)</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-key">Sasaran Edukasi:</span>
                                <span id="sideSasaranVal" class="meta-val">Pasien &amp; Keluarga</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-key">Perlu Re-Edukasi:</span>
                                <span id="sideReEdukasiVal" class="meta-val">1 Materi</span>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Tambah Cepat Paket Materi Edukasi Berdasarkan PPA -->
                    <div class="rail-widget">
                        <div class="rail-widget-title">
                            <span>Paket Cepat Materi PPA</span>
                        </div>
                        <div style="display:flex; flex-direction:column; gap:5px;">
                            <button type="button" class="chip-btn" style="text-align:left; padding:5px 8px; font-weight:600;" onclick="fillQuickEduDraft('dpjp')">
                                👨‍⚕️ <strong>DPJP:</strong> Diagnosa Pasti, Penatalaksanaan &amp; Informed Consent
                            </button>
                            <button type="button" class="chip-btn" style="text-align:left; padding:5px 8px; font-weight:600;" onclick="fillQuickEduDraft('perawat')">
                                👩‍⚕️ <strong>Perawat:</strong> Manajemen Nyeri, Cuci Tangan &amp; Alat Medis
                            </button>
                            <button type="button" class="chip-btn" style="text-align:left; padding:5px 8px; font-weight:600;" onclick="fillQuickEduDraft('farmasi')">
                                💊 <strong>Farmasi:</strong> Penggunaan Obat Efektif, Efek Samping &amp; Interaksi
                            </button>
                            <button type="button" class="chip-btn" style="text-align:left; padding:5px 8px; font-weight:600;" onclick="fillQuickEduDraft('gizi')">
                                🥗 <strong>Ahli Gizi:</strong> Program Diet &amp; Nutrisi Selama Perawatan
                            </button>
                        </div>
                    </div>

                    <!-- 4. Daftar Kebutuhan Edukasi Aktif -->
                    <div class="rail-widget">
                        <div class="rail-widget-title">
                            <span>Kebutuhan Edukasi Aktif</span>
                        </div>
                        <div id="sideKebutuhanList" style="font-size:10.5px; color:#334155; display:flex; flex-direction:column; gap:4px;">
                            <!-- Synced dynamically from Section A.4 -->
                        </div>
                    </div>

                </div>
            </aside>

            <!-- CENTER SCROLL PANE: FORMULIR EDUKASI (BAGIAN A & BAGIAN B) -->
            <main class="center-scroll">

                <!-- =============================================================
                     BAGIAN A: ASSESMENT KEBUTUHAN EDUKASI (SESUAI RM 02-1)
                     ============================================================= -->
                <section class="jpanel-card">
                    <div class="jpanel-header">
                        <div class="jpanel-title-wrap">
                            <span class="sec-num">A</span>
                            <span class="jpanel-title">A. ASSESMENT KEBUTUHAN EDUKASI (Data Pasien, Hambatan, Bahasa, Kesediaan &amp; Topik Kebutuhan Edukasi — RM 02-1)</span>
                            <span class="swing-spec">Strict Uniform GridLayout</span>
                        </div>
                        <div class="jpanel-actions">
                            <span class="status-badge filled">Beri ceklis (✓) untuk pengisian formulir</span>
                            <button type="button" class="chip-btn" style="color:#0F766E; font-weight:700;" onclick="setAssesmentNormal()">✓ Set Normal / Tanpa Hambatan</button>
                        </div>
                    </div>

                    <div class="jpanel-body" style="display:flex; flex-direction:column; gap:10px;">

                        <!-- SUB-PANEL A.1: TINGGAL BERSAMA & EDUKASI DIBERIKAN KEPADA -->
                        <div class="grid-2">
                            <!-- Tinggal Bersama -->
                            <div class="sub-jpanel">
                                <div>
                                    <div class="sub-jpanel-header">
                                        <span>1. TINGGAL BERSAMA (4 KOLOM SERAGAM)</span>
                                        <span class="swing-spec">GridLayout(1, 4)</span>
                                    </div>
                                    <div class="choice-grid-4">
                                        <label class="jchoice"><input type="checkbox" name="tinggal_anak" value="Ya" <?= $initTinggalAnak ? 'checked' : '' ?>> Anak</label>
                                        <label class="jchoice"><input type="checkbox" name="tinggal_ortu" value="Ya" <?= $initTinggalOrtu ? 'checked' : '' ?>> Orang Tua</label>
                                        <label class="jchoice"><input type="checkbox" name="tinggal_sendiri" value="Ya" <?= $initTinggalSendiri ? 'checked' : '' ?>> Sendiri</label>
                                        <label class="jchoice"><input type="checkbox" name="tinggal_pasangan" value="Ya" <?= $initTinggalPasangan ? 'checked' : '' ?>> Suami / Istri *)</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Edukasi Diberikan Kepada -->
                            <div class="sub-jpanel">
                                <div>
                                    <div class="sub-jpanel-header">
                                        <span>2. EDUKASI DIBERIKAN KEPADA *</span>
                                        <span class="swing-spec">GridLayout(1, 3)</span>
                                    </div>
                                    <div class="grid-3">
                                        <label class="jchoice"><input type="checkbox" id="chkSasaranPasien" name="chk_sasaran_pasien" value="Ya" <?= $initSasaranPasien ? 'checked' : '' ?> onchange="syncEduSidebar()"> Pasien</label>
                                        <label class="jchoice"><input type="checkbox" id="chkSasaranKeluarga" name="chk_sasaran_keluarga" value="Ya" <?= $initSasaranKeluarga ? 'checked' : '' ?> onchange="syncEduSidebar()"> Keluarga (Suami/Istri/Kakak/Adik)</label>
                                        <input type="text" id="txtHubunganSasaran" name="txt_hubungan_sasaran" class="jtextfield" value="<?= htmlspecialchars($initHubunganSasaran) ?>" placeholder="Sebutkan nama/hubungan keluarga...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SUB-PANEL A.2: HAMBATAN DALAM PEMBELAJARAN (GRID 2x5 SERAGAM) -->
                        <div class="sub-jpanel">
                            <div class="sub-jpanel-header">
                                <span>3. HAMBATAN DALAM PEMBELAJARAN / EDUKASI (GRID 2x5 SERAGAM — RM 02-1)</span>
                                <div style="display:flex; gap:12px; text-transform:none;">
                                    <label style="cursor:pointer; font-weight:700; color:#0F766E; display:inline-flex; align-items:center; gap:4px;">
                                        <input type="radio" name="hambatan_st" value="Tidak" <?= !$initHambatanSt ? 'checked' : '' ?> onchange="toggleHambatanGrid(false)"> Tidak Ada Hambatan
                                    </label>
                                    <label style="cursor:pointer; font-weight:700; color:#991B1B; display:inline-flex; align-items:center; gap:4px;">
                                        <input type="radio" name="hambatan_st" value="Ada" <?= $initHambatanSt ? 'checked' : '' ?> onchange="toggleHambatanGrid(true)"> Ada Hambatan (Pilih di bawah)
                                    </label>
                                </div>
                            </div>
                            <!-- 10 Item Hambatan pada Lembar Fisik RM 02-1 -->
                            <div id="gridHambatanItems" class="choice-grid-5" style="<?= !$initHambatanSt ? 'opacity:0.6;' : '' ?>">
                                <label class="jchoice"><input type="checkbox" name="hambatan_pendengaran" value="Ya" <?= $initHPendengaran ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Gangguan Pendengaran</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_emosi" value="Ya" <?= $initHEmosi ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Gangguan Emosi</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_penglihatan" value="Ya" <?= $initHPenglihatan ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Gangguan Penglihatan</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_bicara" value="Ya" <?= $initHBicara ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Gangguan Bicara</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_motivasi_kurang" value="Ya" <?= $initHMotivasi ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Motivasi kurang / buruk</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_memori_hilang" value="Ya" <?= $initHMemori ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Memori Hilang</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_fisik_lemah" value="Ya" <?= $initHFisik ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Fisik Lemah</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_alkoholik" value="Ya" <?= $initHAlkohol ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Alkoholik</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_fisiologis" value="Ya" <?= $initHFisiologis ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Fisiologis tdk mampu belajar</label>
                                <label class="jchoice"><input type="checkbox" name="hambatan_perokok" value="Ya" <?= $initHPerokok ? 'checked' : '' ?> onchange="onHambatanItemCheck()"> Perokok aktif / pasif *)</label>
                            </div>
                        </div>

                        <!-- SUB-PANEL A.3: KEMAMPUAN BAHASA, BACA & TULIS, KEPERCAYAAN, KESEDIAAN & CARA EDUKASI -->
                        <div class="sub-jpanel" style="background:#F8FAFC;">
                            <div class="sub-jpanel-header">
                                <span>4. KEMAMPUAN BAHASA, BACA &amp; TULIS, KEPERCAYAAN, KESEDIAAN &amp; CARA EDUKASI (6 KOTAK SERAGAM)</span>
                                <span class="swing-spec">GridLayout(2, 3)</span>
                            </div>
                            <div class="grid-3" style="margin-bottom:8px;">
                                <!-- Kemampuan Bahasa -->
                                <div class="field-group">
                                    <label class="field-label">Kemampuan Bahasa (3 Kolom + Ket. Daerah/Asing):</label>
                                    <div class="choice-grid-3" style="margin-bottom:4px;">
                                        <label class="jchoice"><input type="checkbox" name="bahasa_indo" value="Ya" checked> Indonesia</label>
                                        <label class="jchoice"><input type="checkbox" name="bahasa_daerah" value="Ya"> Daerah</label>
                                        <label class="jchoice"><input type="checkbox" name="bahasa_asing" value="Ya"> Asing</label>
                                    </div>
                                    <input type="text" name="txt_bahasa_ket" class="jtextfield" placeholder="Sebutkan bahasa daerah / asing bila ada..." value="<?= htmlspecialchars($initBahasa) ?>">
                                </div>

                                <!-- Perlu Penterjemah & Baca Tulis -->
                                <div class="field-group">
                                    <label class="field-label">Perlu Penterjemah &amp; Kemampuan Baca Tulis:</label>
                                    <div class="choice-grid-2" style="margin-bottom:4px;">
                                        <label class="jchoice"><input type="radio" name="edu_terjemah" value="Ya" <?= $initPenterjemah ? 'checked' : '' ?>> Penterjemah: Ya</label>
                                        <label class="jchoice"><input type="radio" name="edu_terjemah" value="Tidak" <?= !$initPenterjemah ? 'checked' : '' ?>> Penterjemah: Tidak</label>
                                    </div>
                                    <div class="choice-grid-2">
                                        <label class="jchoice"><input type="radio" name="edu_bacatulis" value="Bisa" <?= $initBacaTulis ? 'checked' : '' ?>> Baca &amp; Tulis: Bisa</label>
                                        <label class="jchoice"><input type="radio" name="edu_bacatulis" value="Tidak Bisa" <?= !$initBacaTulis ? 'checked' : '' ?>> Tidak Bisa</label>
                                    </div>
                                </div>

                                <!-- Kepercayaan, Kesediaan & Cara Edukasi -->
                                <div class="field-group">
                                    <label class="field-label">Kepercayaan, Kesediaan Menerima &amp; Cara Edukasi:</label>
                                    <div class="choice-grid-2" style="margin-bottom:4px;">
                                        <label class="jchoice"><input type="radio" name="edu_percaya" value="Ada" <?= $initKepercayaan ? 'checked' : '' ?>> Kepercayaan: Ada</label>
                                        <label class="jchoice"><input type="radio" name="edu_percaya" value="Tidak Ada" <?= !$initKepercayaan ? 'checked' : '' ?>> Kepercayaan: Tdk Ada</label>
                                    </div>
                                    <div class="grid-2">
                                        <div class="choice-grid-2">
                                            <label class="jchoice"><input type="radio" name="edu_sedia" value="Ya" <?= $initKesediaan ? 'checked' : '' ?> onchange="syncEduSidebar()"> Sedia: Ya</label>
                                            <label class="jchoice"><input type="radio" name="edu_sedia" value="Tidak" <?= !$initKesediaan ? 'checked' : '' ?> onchange="syncEduSidebar()"> Tdk</label>
                                        </div>
                                        <div class="choice-grid-2">
                                            <label class="jchoice"><input type="checkbox" name="cara_lisan" value="Ya" checked> Lisan</label>
                                            <label class="jchoice"><input type="checkbox" name="cara_tulisan" value="Ya" checked> Tulisan</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SUB-PANEL A.4: KEBUTUHAN EDUKASI (12 TOPIK BAKU RM 02-1 GRID 4x3) -->
                        <div class="sub-jpanel">
                            <div class="sub-jpanel-header">
                                <span>5. KEBUTUHAN EDUKASI PASIEN &amp; KELUARGA * (12 TOPIK RM 02-1 — GRID 4x3 SERAGAM)</span>
                                <span class="swing-spec">GridLayout(4, 3, 6, 6)</span>
                            </div>
                            <div class="choice-grid-3" style="margin-bottom:6px;">
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Hak Berpartisipasi Pada Proses Pelayanan" <?= $initKbtHak ? 'checked' : '' ?> onchange="syncEduSidebar()"> Hak Berpartisipasi Pada Proses Pelayanan</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Prosedur Pemeriksaan Penunjang" <?= $initKbtPenunjang ? 'checked' : '' ?> onchange="syncEduSidebar()"> Prosedur Pemeriksaan Penunjang</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Kondisi Kesehatan, Diagnosis &amp; Penatalaksanaan" <?= $initKbtKondisi ? 'checked' : '' ?> onchange="syncEduSidebar()"> Kondisi Kesehatan, Diagnosis &amp; Penatalaksanaan</label>

                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Proses Pemberian Informed Consent" <?= $initKbtConsent ? 'checked' : '' ?> onchange="syncEduSidebar()"> Proses Pemberian Informed Consent</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Diet dan Nutrisi" <?= $initKbtDiet ? 'checked' : '' ?> onchange="syncEduSidebar()"> Diet dan Nutrisi</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Penggunaan Obat Efektif, Efek Samping &amp; Interaksi" <?= $initKbtObat ? 'checked' : '' ?> onchange="syncEduSidebar()"> Penggunaan Obat Efektif, Efek Samping &amp; Interaksi</label>

                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Penggunaan Alat Medis Yang Aman" <?= $initKbtAlat ? 'checked' : '' ?> onchange="syncEduSidebar()"> Penggunaan Alat Medis Yang Aman</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Manajemen Nyeri" <?= $initKbtNyeri ? 'checked' : '' ?> onchange="syncEduSidebar()"> Manajemen Nyeri</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Teknik Rehabilitasi" <?= $initKbtRehab ? 'checked' : '' ?> onchange="syncEduSidebar()"> Teknik Rehabilitasi</label>

                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Cuci Tangan Yang Benar" <?= $initKbtCuci ? 'checked' : '' ?> onchange="syncEduSidebar()"> Cuci Tangan Yang Benar</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Bahaya Merokok" <?= $initKbtRokok ? 'checked' : '' ?> onchange="syncEduSidebar()"> Bahaya Merokok</label>
                                <label class="jchoice"><input type="checkbox" name="topik_kebutuhan[]" value="Rujukan Edukasi / Lain-lain" <?= $initKbtRujukan ? 'checked' : '' ?> onchange="toggleKetField('txtKebutuhanLain', this.checked); syncEduSidebar()"> Rujukan Edukasi / Lain-lain</label>
                            </div>
                            <input type="text" id="txtKebutuhanLain" name="txt_kebutuhan_lain" class="jtextfield <?= !$initKbtRujukan ? 'disabled-ket' : '' ?>" placeholder="Sebutkan kebutuhan edukasi lain-lain atau detail rujukan edukasi..." value="<?= htmlspecialchars($initKbtLainKet) ?>" <?= !$initKbtRujukan ? 'disabled' : '' ?>>
                        </div>

                    </div>
                </section>

                <!-- =============================================================
                     BAGIAN B.1: INPUT PELAKSANAAN & VERIFIKASI EDUKASI BARU
                     ============================================================= -->
                <section class="jpanel-card">
                    <div class="jpanel-header">
                        <div class="jpanel-title-wrap">
                            <span class="sec-num">B.1</span>
                            <span class="jpanel-title">Input Pelaksanaan &amp; Verifikasi Edukasi Baru (Sesuai Kolom Tabel B. Edukasi pada RM 02-1)</span>
                            <span class="swing-spec">GridLayout(2, 4)</span>
                        </div>
                        <div class="jpanel-actions">
                            <button type="button" class="chip-btn" style="background:#0F766E; color:#FFFFFF; border-color:#0F766E; font-weight:700; padding:3px 10px;" onclick="addOrUpdateEduRow()">+ Tambahkan ke Tabel B. Edukasi</button>
                        </div>
                    </div>

                    <div class="jpanel-body">
                        <!-- Baris 1: Tgl & Jam Edukasi, Materi Edukasi, Kode Leaflet, Lama Edukasi (Menit) -->
                        <div style="display:grid; grid-template-columns: 2.2fr 4.8fr 2.2fr 2.8fr; gap:8px; margin-bottom:8px;">
                            <div class="field-group">
                                <label class="field-label">1. Tgl &amp; Jam Edukasi *</label>
                                <input type="datetime-local" id="inEduTglJam" class="jtextfield" value="<?= date('Y-m-d\TH:i') ?>">
                            </div>
                            <div class="field-group">
                                <label class="field-label">2. Materi Edukasi Berdasarkan Kebutuhan *</label>
                                <input type="text" id="inEduMateri" class="jtextfield" value="Kondisi kesehatan, diagnosis pasti dan rencana penatalaksanaan medis" placeholder="Ketik atau pilih materi edukasi berdasarkan kebutuhan...">
                            </div>
                            <div class="field-group">
                                <label class="field-label">3. Kode Leaflet / Media</label>
                                <select id="inEduLeaflet" class="jcombobox">
                                    <option value="LF-01 (Diagnosa & Medis)">LF-01 (Diagnosa &amp; Medis)</option>
                                    <option value="LF-02 (Manajemen Nyeri)">LF-02 (Manajemen Nyeri)</option>
                                    <option value="LF-03 (Cuci Tangan 6 Langkah)">LF-03 (Cuci Tangan 6 Langkah)</option>
                                    <option value="LF-04 (Obat Efektif & Aman)">LF-04 (Obat Efektif &amp; Aman)</option>
                                    <option value="LF-05 (Diet & Nutrisi)">LF-05 (Diet &amp; Nutrisi)</option>
                                    <option value="Lisan / Peragaan Langsung">Lisan / Peragaan Langsung</option>
                                </select>
                            </div>
                            <div class="field-group">
                                <label class="field-label">4. Lama Edukasi (Menit) *</label>
                                <div style="display:grid; grid-template-columns: 1fr auto; gap:4px;">
                                    <input type="number" id="inEduMenit" class="jtextfield" value="15" min="5" max="120">
                                    <div style="display:flex; gap:3px;">
                                        <button type="button" class="chip-btn" onclick="document.getElementById('inEduMenit').value=10">10m</button>
                                        <button type="button" class="chip-btn" onclick="document.getElementById('inEduMenit').value=15">15m</button>
                                        <button type="button" class="chip-btn" onclick="document.getElementById('inEduMenit').value=20">20m</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Baris 2: Hasil Verifikasi, Tgl Re-Edukasi, Pemberi Edukasi, Pasien/Keluarga -->
                        <div class="grid-4">
                            <div class="field-group">
                                <label class="field-label">5. Hasil Verifikasi *</label>
                                <select id="inEduVerifikasi" class="jcombobox" onchange="onVerifikasiChange(this.value)">
                                    <option value="Sudah mengerti">● Sudah mengerti</option>
                                    <option value="Re-Edukasi">● Re-Edukasi</option>
                                    <option value="Re-Demonstrasi">● Re-Demonstrasi</option>
                                </select>
                            </div>
                            <div class="field-group">
                                <label class="field-label">6. Tgl Re-Edukasi / Re-Demonstrasi</label>
                                <input type="date" id="inEduTglRe" class="jtextfield disabled-ket" disabled>
                            </div>
                            <div class="field-group">
                                <label class="field-label">7. TTD &amp; Nama Jelas Pemberi Edukasi *</label>
                                <select id="inEduPemberi" class="jcombobox">
                                    <?php if (!empty($daftarPegawai)): ?>
                                        <?php foreach ($daftarPegawai as $peg): ?>
                                            <option value="<?= htmlspecialchars($peg['nik']) ?>" <?= ($peg['nik'] === $petugas) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($peg['nama']) ?> (<?= htmlspecialchars($peg['jbtn'] ?: 'PPA') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="<?= htmlspecialchars($petugas) ?>">dr. Hendra Wijaya, Sp.PD (DPJP)</option>
                                        <option value="P0043">Ns. Rina Septiani, S.Kep (Perawat)</option>
                                        <option value="P0044">apt. Rahmat Hidayat, S.Farm (Apoteker)</option>
                                        <option value="P0045">Putri Wulandari, S.Gz (Ahli Gizi)</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="field-group">
                                <label class="field-label">8. TTD &amp; Nama Pasien / Keluarga (Hubungan) *</label>
                                <input type="text" id="inEduPenerima" class="jtextfield" value="<?= htmlspecialchars($initHubunganSasaran) ?>" placeholder="Nama jelas penerima &amp; hubungan...">
                            </div>
                        </div>
                    </div>
                </section>

                <!-- =============================================================
                     BAGIAN B.2: TABEL B. EDUKASI (8 KOLOM PERSIS LEMBAR FISIK RM 02-1)
                     ============================================================= -->
                <section class="jpanel-card">
                    <div class="jpanel-header">
                        <div class="jpanel-title-wrap">
                            <span class="sec-num">B.2</span>
                            <span class="jpanel-title">B. EDUKASI — Tabel Log Pelaksanaan &amp; Verifikasi Edukasi Terintegrasi (Persis Struktur Tabel RM 02-1)</span>
                            <span class="swing-spec">JScrollPane + JTable Multi-Header</span>
                        </div>
                        <span id="badgeTableEduCount" class="status-badge filled">0 Baris Edukasi Tercatat</span>
                    </div>

                    <div class="jpanel-body" style="padding:0;">
                        <div style="overflow-x:auto;">
                            <table class="jtable">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="width:115px;">TGL &amp; JAM<br>EDUKASI</th>
                                        <th rowspan="2" style="width:260px;">MATERI EDUKASI BERDASARKAN KEBUTUHAN</th>
                                        <th rowspan="2" style="width:115px;">KODE<br>LEAFLET</th>
                                        <th rowspan="2" style="width:85px;">LAMA<br>EDUKASI<br>(MENIT)</th>
                                        <th rowspan="2" style="width:155px;">HASIL VERIFIKASI</th>
                                        <th rowspan="2" style="width:110px;">TGL RE-EDUKASI<br>RE-DEMONSTRASI</th>
                                        <th colspan="2">TTD &amp; NAMA JELAS</th>
                                        <th rowspan="2" style="width:45px;">AKSI</th>
                                    </tr>
                                    <tr>
                                        <th style="width:160px;">PEMBERI EDUKASI</th>
                                        <th style="width:160px;">PASIEN / KELUARGA<br>(HUBUNGAN)</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyEdukasiRm021">
                                    <!-- Populated dynamically by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- =============================================================
                     BAGIAN B.3: TTD DIGITAL PASIEN / KELUARGA & FOTO DOKUMENTASI
                     ============================================================= -->
                <section class="jpanel-card">
                    <div class="jpanel-header">
                        <div class="jpanel-title-wrap">
                            <span class="sec-num">B.3</span>
                            <span class="jpanel-title">Tanda Tangan Digital Pasien / Keluarga &amp; Dokumentasi Bukti Edukasi</span>
                            <span class="swing-spec">HTML5 Canvas / Webcam</span>
                        </div>
                        <div class="jpanel-actions">
                            <button type="button" class="chip-btn" onclick="clearTtdCanvas()">Bersihkan TTD</button>
                            <a href="kamera.php?no_rawat=<?= urlencode($no_rawat) ?>&buka_browser_kamera=1" target="_blank" class="chip-btn" style="text-decoration:none; color:#0F766E; font-weight:700;">📷 Buka Kamera Webcam</a>
                        </div>
                    </div>

                    <div class="jpanel-body">
                        <div class="grid-2">
                            <!-- Canvas TTD Pasien / Keluarga -->
                            <div class="sub-jpanel">
                                <div class="sub-jpanel-header">
                                    <span>Tanda Tangan Digital Pasien / Keluarga (Goreskan di bawah)</span>
                                </div>
                                <div style="display:flex; flex-direction:column; align-items:center; gap:6px;">
                                    <canvas id="canvasTtd" width="450" height="130" style="border:1px dashed #CBD5E1; border-radius:5px; background:#FFFFFF; cursor:crosshair; width:100%; max-width:450px;"></canvas>
                                    <div style="font-size:10px; color:#64748B;">Goreskan tanda tangan pasien / keluarga di dalam kotak di atas</div>
                                </div>
                            </div>

                            <!-- Pratinjau Bukti Edukasi yang Tersimpan -->
                            <div class="sub-jpanel">
                                <div class="sub-jpanel-header">
                                    <span>Bukti Edukasi Tersimpan / Terkini</span>
                                </div>
                                <div style="display:flex; align-items:center; justify-content:center; height:130px; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:5px;">
                                    <?php
                                    $fotoTerkini = "";
                                    if ($koneksi && !empty($no_rawat)) {
                                        $qFoto = mysqli_query($koneksi, "SELECT photo FROM bukti_pelaksanaan_informasi_edukasi WHERE no_rawat='$no_rawat' ORDER BY tanggal DESC LIMIT 1");
                                        if ($qFoto && $rF = mysqli_fetch_assoc($qFoto)) {
                                            $fotoTerkini = $rF['photo'];
                                        }
                                    }
                                    ?>
                                    <?php if (!empty($fotoTerkini)): ?>
                                        <img src="../../<?= htmlspecialchars($fotoTerkini) ?>" alt="Bukti Edukasi" style="max-height:120px; max-width:90%; border-radius:4px; box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                                    <?php else: ?>
                                        <span style="color:#94A3B8; font-size:11px; text-align:center;">
                                            Belum ada foto webcam tersimpan.<br>Gunakan tombol <strong>📷 Buka Kamera Webcam</strong> untuk dokumentasi foto.
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <div id="hiddenInputsContainer"></div>

            </main>
        </div>

        <!-- =========================================================================
             TAB 2: DATA TERSIMPAN / RIWAYAT (DUAL-PANE LAYOUT)
             ========================================================================= -->
        <div id="viewData" class="workspace hidden" style="height: calc(100vh - 92px);">
            <div class="dual-pane-container" style="width:100%;">
                
                <!-- PANE KIRI: TABEL RIWAYAT + FILTER TANGGAL & PENCARIAN -->
                <div class="pane-card">
                    <div class="jpanel-header">
                        <span class="jpanel-title">Daftar Riwayat Edukasi Pasien (RM 02-1)</span>
                        <span class="status-badge filled"><?= count($daftarRiwayat) ?> Data Ditemukan</span>
                    </div>

                    <!-- Filter Bar -->
                    <div style="padding:8px 10px; background:#F8FAFC; border-bottom:1px solid #CBD5E1; display:flex; flex-wrap:wrap; align-items:center; gap:6px; font-size:11px;">
                        <span>Periode:</span>
                        <input type="date" id="filterTgl1" value="<?= htmlspecialchars($filter_tgl1) ?>" class="jtextfield" style="width:125px; height:26px;">
                        <span>s.d</span>
                        <input type="date" id="filterTgl2" value="<?= htmlspecialchars($filter_tgl2) ?>" class="jtextfield" style="width:125px; height:26px;">
                        <input type="text" id="filterKeyword" value="<?= htmlspecialchars($filter_keyword) ?>" placeholder="Cari No.RM / Nama / NIP..." class="jtextfield" style="width:170px; height:26px;">
                        <button type="button" class="chip-btn" style="background:#0F766E; color:#FFFFFF; border-color:#0F766E; font-weight:700; height:26px; padding:0 9px;" onclick="applyFilterRiwayat()">Filter</button>
                        <button type="button" class="chip-btn" style="height:26px; padding:0 9px;" onclick="resetFilterRiwayat()">Reset</button>
                    </div>

                    <!-- Tabel Riwayat Data -->
                    <div class="pane-card-body" style="padding:0;">
                        <table class="jtable">
                            <thead>
                                <tr>
                                    <th style="width:110px;">TGL ASESMEN</th>
                                    <th style="width:115px;">NO. RAWAT</th>
                                    <th>PASIEN</th>
                                    <th style="width:120px;">EDUKATOR</th>
                                    <th style="width:75px; text-align:center;">SESI</th>
                                    <th style="width:65px; text-align:center;">BUKTI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftarRiwayat)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center; padding:16px; color:#94A3B8;">Belum ada data riwayat edukasi pada periode ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($daftarRiwayat as $rIdx => $rw): ?>
                                        <tr onclick="selectRiwayatItem('<?= htmlspecialchars($rw['no_rawat']) ?>', '<?= htmlspecialchars($rw['no_rkm_medis']) ?>')" style="cursor:pointer;" class="<?= ($rw['no_rawat'] === $no_rawat) ? 'selected-row' : '' ?>">
                                            <td style="font-family:Consolas,monospace; font-size:10.5px;"><?= date('d/m/Y H:i', strtotime($rw['tanggal'])) ?></td>
                                            <td style="font-family:Consolas,monospace; font-weight:700; color:#0F766E;"><?= htmlspecialchars($rw['no_rawat']) ?></td>
                                            <td>
                                                <div style="font-weight:700; color:#0F172A;"><?= htmlspecialchars($rw['nm_pasien']) ?></div>
                                                <div style="font-size:10px; color:#64748B;">RM: <?= htmlspecialchars($rw['no_rkm_medis']) ?> • <?= htmlspecialchars($rw['jk']) ?> • <?= htmlspecialchars($rw['umurdaftar']) ?> <?= htmlspecialchars($rw['sttsumur']) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($rw['nama_petugas']) ?></td>
                                            <td style="text-align:center;"><span class="status-badge filled" style="font-size:9.5px;"><?= $rw['jml_materi'] ?> Topik</span></td>
                                            <td style="text-align:center;">
                                                <?php if ($rw['jml_bukti'] > 0): ?>
                                                    <span class="status-badge filled" style="font-size:9.5px;">✓ Ada</span>
                                                <?php else: ?>
                                                    <span class="status-badge" style="font-size:9.5px; color:#DC2626;">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- PANE KANAN: PRATINJAU DOKUMEN CETAK LEMBAR FISIK RM 02-1 REAL-TIME -->
                <div class="pane-card">
                    <div class="jpanel-header">
                        <span class="jpanel-title">Pratinjau Dokumen Lembar Cetak (RM 02-1)</span>
                        <div class="jpanel-actions">
                            <button type="button" class="chip-btn" onclick="openPrintModalRm021()">⛶ Layar Penuh</button>
                            <button type="button" class="chip-btn" style="background:#0F766E; color:#FFFFFF; border-color:#0F766E; font-weight:700;" onclick="openPrintModalRm021()">🖨️ Cetak</button>
                        </div>
                    </div>
                    <div id="rightPreviewPane" class="pane-card-body" style="background:#FFFFFF; font-size:11px; padding:12px;">
                        <!-- Rendered by JavaScript -->
                    </div>
                </div>

            </div>
        </div>

        <!-- =========================================================================
             SOUTH PANEL: ERGONOMIC FOOTER TOOLBAR (6 TOMBOL STANDAR KLINIS)
             ========================================================================= -->
        <footer class="south-toolbar">
            <div class="toolbar-left">
                <!-- 1. Simpan -->
                <button type="button" class="footer-btn primary-save" onclick="submitFormEdukasi()" title="Simpan Assesment &amp; Seluruh Baris Edukasi RM 02-1 (Alt+S)">
                    <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span>Simpan</span>
                </button>

                <!-- 2. Baru -->
                <button type="button" class="footer-btn" onclick="clearEduInputRow()" title="Kosongkan Input Pelaksanaan untuk Sesi Baru (Alt+B)">
                    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Baru</span>
                </button>

                <!-- 3. Ganti -->
                <button type="button" class="footer-btn" onclick="updateSelectedEduRow()" title="Update Baris Edukasi yang Dipilih (Alt+G)">
                    <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span>Ganti</span>
                </button>

                <div class="toolbar-divider"></div>

                <!-- 4. Cetak RM 02-1 -->
                <button type="button" class="footer-btn" onclick="openPrintModalRm021()" title="Pratinjau &amp; Cetak Lembar Fisik Formulir Edukasi RM 02-1 (Alt+C)">
                    <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Cetak RM 02-1</span>
                </button>

                <!-- 5. Salin Ringkasan Edukasi -->
                <button type="button" class="footer-btn sbar-btn" onclick="copyEduSummaryToClipboard()" title="Salin Ringkasan Edukasi Pasien &amp; Keluarga ke Clipboard">
                    <svg viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    <span>Salin Ringkasan</span>
                </button>

                <div class="toolbar-divider"></div>

                <!-- 6. Keluar -->
                <button type="button" class="footer-btn danger-btn" onclick="tutupFormulir()" title="Keluar Modul (Esc)">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Keluar</span>
                </button>
            </div>

            <div class="toolbar-right">
                <span>Admin: <strong style="color:#1E293B;">Admin Utama</strong></span>
                <span>|</span>
                <span><?= date('d/m/Y') ?></span>
                <span>|</span>
                <span><?= $_SERVER['SERVER_ADDR'] ?? '127.0.0.1' ?></span>
                <span>|</span>
                <span>KhanzaHMS — IT RSUD Demang Sepulau Raya</span>
                <span class="status-badge filled">RM 02-1 • Standar Akreditasi KE</span>
            </div>
        </footer>
    </form>

    <!-- =========================================================================
         MODAL PRATINJAU CETAK LEMBAR FISIK RM 02-1 (IDENTIK LEMBAR KERTAS ASLI)
         ========================================================================= -->
    <div id="modalPrintRm021" class="modal-backdrop">
        <div class="modal-dialog">
            <div class="jpanel-header">
                <span class="jpanel-title">Pratinjau Cetak Lembar Fisik — Formulir Edukasi Pasien dan Keluarga (RM 02-1)</span>
                <button type="button" class="icon-only-btn" style="width:26px; height:26px;" onclick="closePrintModalRm021()">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div id="printAreaRm021" style="padding:16px 20px; overflow-y:auto; font-size:11px; line-height:1.4; color:#0F172A; background:#FFFFFF;">
                <!-- Populated dynamically by openPrintModalRm021() -->
            </div>
            <div style="padding:10px 16px; border-top:1px solid #CBD5E1; background:#F8FAFC; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="footer-btn" onclick="closePrintModalRm021()">Tutup</button>
                <button type="button" class="footer-btn" onclick="triggerJasperReport()" title="Cetak Format Jasper PDF Resmi di Desktop SIMRS">
                    <span>🖨️ Cetak Jasper PDF</span>
                </button>
                <button type="button" class="footer-btn primary-save" onclick="window.print()">
                    <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Cetak Lembar RM 02-1</span>
                </button>
            </div>
        </div>
    </div>

    <!-- TOAST NOTIFIKASI -->
    <div id="toastBox" class="toast-box">Tersimpan</div>

    <!-- =========================================================================
         JAVASCRIPT CONTROLLER FOR FORMULIR EDUKASI (RM 02-1)
         ========================================================================= -->
    <script>
        var selectedEduIdx = -1;
        var edukasiLogList = <?= json_encode($initialLogList) ?>;
        var prefillPengkajianRanap = <?= json_encode($prefillRanap) ?>;

        var patientInfo = {
            noRawat : <?= json_encode($no_rawat) ?>,
            noRm    : <?= json_encode($no_rm) ?>,
            nama    : <?= json_encode($pasien_nama) ?>,
            gender  : <?= json_encode($pasien_jk) ?>,
            jkCode  : <?= json_encode($pasien_jk_code) ?>,
            tglLahir: <?= json_encode($pasien_lahir) ?>,
            umur    : <?= json_encode($pasien_umur) ?>,
            ruangan : <?= json_encode($pasien_ruangan) ?>,
            instansi: <?= json_encode($nama_instansi) ?>,
            kab     : <?= json_encode($kab_instansi) ?>,
            alamat  : <?= json_encode($alamat_instansi) ?>
        };

        function switchMainTab(tab) {
            document.getElementById('tabBtnForm').classList.toggle('active', tab === 'form');
            document.getElementById('tabBtnData').classList.toggle('active', tab === 'data');
            document.getElementById('tabBtnPreview').classList.toggle('active', tab === 'preview');

            document.getElementById('viewForm').classList.toggle('hidden', tab !== 'form');
            document.getElementById('viewData').classList.toggle('hidden', tab !== 'data');

            if (tab === 'data') {
                renderRightPreviewDoc();
            }
        }

        function toggleSwingSpec() {
            document.body.classList.toggle('show-swing-spec');
            showToast(document.body.classList.contains('show-swing-spec')
                ? 'Petunjuk Layout Java Swing Ditampilkan'
                : 'Petunjuk Layout Java Swing Disembunyikan');
        }

        function toggleKetField(id, enable) {
            var el = document.getElementById(id);
            if (!el) return;
            el.disabled = !enable;
            if (enable) {
                el.classList.remove('disabled-ket');
                el.focus();
            } else {
                el.classList.add('disabled-ket');
                el.value = '';
            }
        }

        function toggleHambatanGrid(hasHambatan) {
            var grid = document.getElementById('gridHambatanItems');
            grid.style.opacity = hasHambatan ? '1' : '0.6';
            if (!hasHambatan) {
                var checks = grid.querySelectorAll('input[type="checkbox"]');
                for (var i = 0; i < checks.length; i++) checks[i].checked = false;
            }
            syncEduSidebar();
        }

        function onHambatanItemCheck() {
            var grid = document.getElementById('gridHambatanItems');
            var checkedCount = grid.querySelectorAll('input[type="checkbox"]:checked').length;
            if (checkedCount > 0) {
                document.querySelector('input[name="hambatan_st"][value="Ada"]').checked = true;
                grid.style.opacity = '1';
            }
            syncEduSidebar();
        }

        function setAssesmentNormal() {
            document.querySelector('input[name="hambatan_st"][value="Tidak"]').checked = true;
            toggleHambatanGrid(false);
            var radSedia = document.querySelector('input[name="edu_sedia"][value="Ya"]');
            if (radSedia) radSedia.checked = true;
            syncEduSidebar();
            showToast('Assesment Kebutuhan Edukasi Diset Normal / Tanpa Hambatan');
        }

        function tarikAssesmentDariRanap() {
            if (prefillPengkajianRanap && prefillPengkajianRanap.sumber !== 'Tidak Ada') {
                if (prefillPengkajianRanap.tinggal_anak) document.querySelector('input[name="tinggal_anak"]').checked = true;
                if (prefillPengkajianRanap.tinggal_ortu) document.querySelector('input[name="tinggal_ortu"]').checked = true;
                if (prefillPengkajianRanap.tinggal_pasangan) document.querySelector('input[name="tinggal_pasangan"]').checked = true;
                if (prefillPengkajianRanap.tinggal_sendiri) document.querySelector('input[name="tinggal_sendiri"]').checked = true;

                if (prefillPengkajianRanap.merokok) document.querySelector('input[name="hambatan_perokok"]').checked = true;
                if (prefillPengkajianRanap.alkohol) document.querySelector('input[name="hambatan_alkoholik"]').checked = true;
                if (prefillPengkajianRanap.gangguan_bicara) document.querySelector('input[name="hambatan_bicara"]').checked = true;
                if (prefillPengkajianRanap.gangguan_pendengaran) document.querySelector('input[name="hambatan_pendengaran"]').checked = true;
                if (prefillPengkajianRanap.gangguan_penglihatan) document.querySelector('input[name="hambatan_penglihatan"]').checked = true;
                if (prefillPengkajianRanap.fisik_lemah) document.querySelector('input[name="hambatan_fisik_lemah"]').checked = true;
                if (prefillPengkajianRanap.emosi) document.querySelector('input[name="hambatan_emosi"]').checked = true;

                onHambatanItemCheck();
                showToast('Data Assesment Berhasil Ditarik dari ' + prefillPengkajianRanap.sumber);
            } else {
                setAssesmentNormal();
                showToast('Data Pengkajian Awal Tidak Ditemukan. Diset Normal / Tanpa Hambatan');
            }
        }

        function syncEduSidebar() {
            // 1. Hambatan
            var hSt = document.querySelector('input[name="hambatan_st"]:checked');
            var grid = document.getElementById('gridHambatanItems');
            var hChecks = grid.querySelectorAll('input[type="checkbox"]:checked');
            var hValEl = document.getElementById('sideHambatanVal');
            if (hSt && hSt.value === 'Ada' && hChecks.length > 0) {
                hValEl.textContent = 'Ada (' + hChecks.length + ' Hambatan)';
                hValEl.style.color = '#DC2626';
            } else {
                hValEl.textContent = 'Tidak Ada';
                hValEl.style.color = '#0F766E';
            }

            // 2. Kesediaan
            var sedia = document.querySelector('input[name="edu_sedia"]:checked');
            var sediaEl = document.getElementById('sideKesediaanVal');
            sediaEl.textContent = sedia ? (sedia.value === 'Ya' ? 'Ya (Bersedia)' : 'Tidak') : 'Ya (Bersedia)';

            // 3. Sasaran
            var sPasien = document.getElementById('chkSasaranPasien').checked;
            var sKel = document.getElementById('chkSasaranKeluarga').checked;
            var sasaranTxt = (sPasien && sKel) ? 'Pasien & Keluarga' : (sPasien ? 'Pasien' : (sKel ? 'Keluarga' : '-'));
            document.getElementById('sideSasaranVal').textContent = sasaranTxt;

            // 4. Kebutuhan Edukasi Aktif
            var topiks = document.querySelectorAll('input[name="topik_kebutuhan[]"]:checked');
            document.getElementById('sideTopikCount').textContent = topiks.length + ' Topik';
            var listHtml = '';
            for (var i = 0; i < topiks.length; i++) {
                listHtml += '<div style="padding:4px 6px; background:#F0FDFA; border:1px solid #99F6E4; border-radius:4px; color:#0F766E; font-weight:600;">✓ ' + topiks[i].value + '</div>';
            }
            document.getElementById('sideKebutuhanList').innerHTML = listHtml || '<div style="color:#94A3B8;">Belum ada topik dipilih</div>';
        }

        function onVerifikasiChange(val) {
            var tglRe = document.getElementById('inEduTglRe');
            if (val === 'Sudah mengerti') {
                tglRe.disabled = true;
                tglRe.classList.add('disabled-ket');
                tglRe.value = '';
            } else {
                tglRe.disabled = false;
                tglRe.classList.remove('disabled-ket');
                if (!tglRe.value) {
                    var tomorrow = new Date();
                    tomorrow.setDate(tomorrow.getDate() + 1);
                    var yyyy = tomorrow.getFullYear();
                    var mm = String(tomorrow.getMonth() + 1).padStart(2, '0');
                    var dd = String(tomorrow.getDate()).padStart(2, '0');
                    tglRe.value = yyyy + '-' + mm + '-' + dd;
                }
            }
        }

        function fillQuickEduDraft(role) {
            var selPemberi = document.getElementById('inEduPemberi');
            if (role === 'dpjp') {
                document.getElementById('inEduMateri').value = 'Kondisi kesehatan, diagnosis pasti, rencana penatalaksanaan medis & proses pemberian Informed Consent';
                document.getElementById('inEduLeaflet').value = 'LF-01 (Diagnosa & Medis)';
                document.getElementById('inEduMenit').value = '15';
            } else if (role === 'perawat') {
                document.getElementById('inEduMateri').value = 'Manajemen nyeri non-farmakologis, penggunaan alat medis yang aman & cuci tangan 6 langkah yang benar';
                document.getElementById('inEduLeaflet').value = 'LF-03 (Cuci Tangan 6 Langkah)';
                document.getElementById('inEduMenit').value = '20';
            } else if (role === 'farmasi') {
                document.getElementById('inEduMateri').value = 'Penggunaan obat secara efektif dan aman, dosis, waktu minum obat, potensi efek samping serta interaksinya';
                document.getElementById('inEduLeaflet').value = 'LF-04 (Obat Efektif & Aman)';
                document.getElementById('inEduMenit').value = '15';
            } else if (role === 'gizi') {
                document.getElementById('inEduMateri').value = 'Edukasi program diet dan nutrisi selama perawatan serta pantangan makanan di rumah';
                document.getElementById('inEduLeaflet').value = 'LF-05 (Diet & Nutrisi)';
                document.getElementById('inEduMenit').value = '15';
            }
            showToast('Draft Materi Edukasi ' + role.toUpperCase() + ' Dimasukkan ke Form Input B.1');
        }

        /* Render Tabel B. Edukasi */
        function renderEdukasiTable() {
            var tbody = document.getElementById('tbodyEdukasiRm021');
            var html = '';
            var reEduCount = 0;

            for (var i = 0; i < edukasiLogList.length; i++) {
                var item = edukasiLogList[i];
                if (item.verifikasi !== 'Sudah mengerti') reEduCount++;
                var rowCls = (i === selectedEduIdx) ? 'selected-row' : '';

                var sMengerti = item.verifikasi === 'Sudah mengerti' ? 'checked' : '';
                var sReEdu = item.verifikasi === 'Re-Edukasi' ? 'checked' : '';
                var sReDem = item.verifikasi === 'Re-Demonstrasi' ? 'checked' : '';

                html += '<tr class="' + rowCls + '" onclick="selectEduRow(' + i + ')">' +
                    '<td style="text-align:center; font-family:Consolas,monospace; font-weight:700;">' + item.tglJam + '</td>' +
                    '<td style="font-weight:600; color:#0F172A;">' + item.materi + '</td>' +
                    '<td style="text-align:center;"><span class="status-badge">' + item.leaflet + '</span></td>' +
                    '<td style="text-align:center; font-family:Consolas,monospace; font-weight:700;">' + item.menit + ' mnt</td>' +
                    '<td>' +
                        '<div class="verif-radio-stack" onclick="event.stopPropagation()">' +
                            '<label class="verif-radio-item"><input type="radio" name="verif_row_' + i + '" ' + sMengerti + ' onchange="changeRowVerifikasi(' + i + ', \'Sudah mengerti\')"> <span>Sudah mengerti</span></label>' +
                            '<label class="verif-radio-item"><input type="radio" name="verif_row_' + i + '" ' + sReEdu + ' onchange="changeRowVerifikasi(' + i + ', \'Re-Edukasi\')"> <span>Re-Edukasi</span></label>' +
                            '<label class="verif-radio-item"><input type="radio" name="verif_row_' + i + '" ' + sReDem + ' onchange="changeRowVerifikasi(' + i + ', \'Re-Demonstrasi\')"> <span>Re-Demonstrasi</span></label>' +
                        '</div>' +
                    '</td>' +
                    '<td style="text-align:center; font-family:Consolas,monospace; color:' + (item.tglRe !== '-' ? '#991B1B; font-weight:700;' : '#64748B;') + '">' + item.tglRe + '</td>' +
                    '<td><span class="status-badge filled" style="display:inline-block;">✓ ' + item.pemberi + '</span></td>' +
                    '<td><strong>✓ ' + item.penerima + '</strong></td>' +
                    '<td style="text-align:center;">' +
                        '<button type="button" onclick="deleteEduRow(event, ' + i + ')" style="border:none; background:none; color:#DC2626; cursor:pointer; font-weight:bold; font-size:14px;" title="Hapus baris edukasi ini">✕</button>' +
                    '</td>' +
                    '</tr>';
            }

            tbody.innerHTML = html;
            document.getElementById('badgeTableEduCount').textContent = edukasiLogList.length + ' Baris Edukasi Tercatat';
            document.getElementById('sideLogCount').textContent = edukasiLogList.length + ' Sesi';
            document.getElementById('sideReEdukasiVal').textContent = reEduCount + ' Materi';

            syncHiddenPostInputs();
        }

        function changeRowVerifikasi(idx, newVal) {
            edukasiLogList[idx].verifikasi = newVal;
            if (newVal === 'Sudah mengerti') {
                edukasiLogList[idx].tglRe = '-';
                edukasiLogList[idx].tglReIso = '';
            } else if (edukasiLogList[idx].tglRe === '-') {
                var tmr = new Date();
                tmr.setDate(tmr.getDate() + 1);
                var dStr = String(tmr.getDate()).padStart(2, '0') + '/' + String(tmr.getMonth() + 1).padStart(2, '0') + '/' + tmr.getFullYear();
                edukasiLogList[idx].tglRe = dStr;
                edukasiLogList[idx].tglReIso = tmr.getFullYear() + '-' + String(tmr.getMonth() + 1).padStart(2, '0') + '-' + String(tmr.getDate()).padStart(2, '0');
            }
            renderEdukasiTable();
            showToast('Hasil Verifikasi Baris #' + (idx + 1) + ' Diubah: ' + newVal);
        }

        function selectEduRow(idx) {
            selectedEduIdx = idx;
            var item = edukasiLogList[idx];
            document.getElementById('inEduMateri').value = item.materi;
            document.getElementById('inEduLeaflet').value = item.leaflet;
            document.getElementById('inEduMenit').value = item.menit;
            document.getElementById('inEduVerifikasi').value = item.verifikasi;
            onVerifikasiChange(item.verifikasi);
            document.getElementById('inEduPenerima').value = item.penerima;
            renderEdukasiTable();
        }

        function formatIsoToDisplay(isoStr) {
            if (!isoStr) return '<?= date('d/m/Y H:i') ?>';
            var p = isoStr.split('T');
            var d = p[0].split('-');
            return d[2] + '/' + d[1] + '/' + d[0] + ' ' + (p[1] || '<?= date('H:i') ?>');
        }

        function addOrUpdateEduRow() {
            var materi = document.getElementById('inEduMateri').value.trim();
            if (!materi) {
                showToast('Materi Edukasi Berdasarkan Kebutuhan wajib diisi!');
                document.getElementById('inEduMateri').focus();
                return;
            }
            var verif = document.getElementById('inEduVerifikasi').value;
            var tglReRaw = document.getElementById('inEduTglRe').value;
            var tglReDisp = '-';
            if (verif !== 'Sudah mengerti' && tglReRaw) {
                var dp = tglReRaw.split('-');
                tglReDisp = dp[2] + '/' + dp[1] + '/' + dp[0];
            }

            var selP = document.getElementById('inEduPemberi');
            var pTxt = selP.options[selP.selectedIndex].text.split(' (')[0];
            var pNip = selP.value;

            edukasiLogList.push({
                tglJam: formatIsoToDisplay(document.getElementById('inEduTglJam').value),
                tglJamIso: document.getElementById('inEduTglJam').value,
                materi: materi,
                leaflet: document.getElementById('inEduLeaflet').value,
                menit: document.getElementById('inEduMenit').value || '15',
                verifikasi: verif,
                tglRe: tglReDisp,
                tglReIso: tglReRaw,
                pemberi: pTxt,
                pemberiNip: pNip,
                penerima: document.getElementById('inEduPenerima').value || 'Pasien / Keluarga'
            });

            renderEdukasiTable();
            showToast('Sesi Edukasi Baru Berhasil Ditambahkan ke Tabel B. Edukasi');
        }

        function updateSelectedEduRow() {
            if (selectedEduIdx < 0 || selectedEduIdx >= edukasiLogList.length) {
                showToast('Klik salah satu baris pada tabel B. Edukasi terlebih dahulu');
                return;
            }
            var selP = document.getElementById('inEduPemberi');
            edukasiLogList[selectedEduIdx].materi = document.getElementById('inEduMateri').value;
            edukasiLogList[selectedEduIdx].leaflet = document.getElementById('inEduLeaflet').value;
            edukasiLogList[selectedEduIdx].menit = document.getElementById('inEduMenit').value;
            edukasiLogList[selectedEduIdx].verifikasi = document.getElementById('inEduVerifikasi').value;
            edukasiLogList[selectedEduIdx].penerima = document.getElementById('inEduPenerima').value;
            edukasiLogList[selectedEduIdx].pemberi = selP.options[selP.selectedIndex].text.split(' (')[0];
            edukasiLogList[selectedEduIdx].pemberiNip = selP.value;

            var verif = edukasiLogList[selectedEduIdx].verifikasi;
            var tglReRaw = document.getElementById('inEduTglRe').value;
            if (verif !== 'Sudah mengerti' && tglReRaw) {
                var dp = tglReRaw.split('-');
                edukasiLogList[selectedEduIdx].tglRe = dp[2] + '/' + dp[1] + '/' + dp[0];
                edukasiLogList[selectedEduIdx].tglReIso = tglReRaw;
            } else {
                edukasiLogList[selectedEduIdx].tglRe = '-';
                edukasiLogList[selectedEduIdx].tglReIso = '';
            }

            renderEdukasiTable();
            showToast('Baris Edukasi #' + (selectedEduIdx + 1) + ' Berhasil Diperbarui');
        }

        function deleteEduRow(evt, idx) {
            evt.stopPropagation();
            edukasiLogList.splice(idx, 1);
            if (selectedEduIdx === idx) selectedEduIdx = -1;
            renderEdukasiTable();
            showToast('1 Baris Edukasi Dihapus');
        }

        function clearEduInputRow() {
            selectedEduIdx = -1;
            document.getElementById('inEduMateri').value = '';
            document.getElementById('inEduMenit').value = '15';
            document.getElementById('inEduVerifikasi').value = 'Sudah mengerti';
            onVerifikasiChange('Sudah mengerti');
            renderEdukasiTable();
            showToast('Form Input Pelaksanaan Edukasi Dikosongkan');
        }

        function syncHiddenPostInputs() {
            var c = document.getElementById('hiddenInputsContainer');
            var h = '';
            for (var i = 0; i < edukasiLogList.length; i++) {
                var item = edukasiLogList[i];
                var tIso = item.tglJamIso ? item.tglJamIso.replace('T', ' ') + ':00' : '<?= date('Y-m-d H:i:s') ?>';
                h += '<input type="hidden" name="b_materi[]" value="' + escapeHtml(item.materi) + '">';
                h += '<input type="hidden" name="b_leaflet[]" value="' + escapeHtml(item.leaflet) + '">';
                h += '<input type="hidden" name="b_menit[]" value="' + escapeHtml(item.menit) + '">';
                h += '<input type="hidden" name="b_hasil[]" value="' + escapeHtml(item.verifikasi) + '">';
                h += '<input type="hidden" name="b_re_tgl[]" value="' + escapeHtml(item.tglReIso || '') + '">';
                h += '<input type="hidden" name="b_tgljam[]" value="' + escapeHtml(tIso) + '">';
                h += '<input type="hidden" name="b_pemberi[]" value="' + escapeHtml(item.pemberiNip || patientInfo.petugas || '') + '">';
                h += '<input type="hidden" name="b_penerima[]" value="' + escapeHtml(item.penerima) + '">';
            }
            c.innerHTML = h;
        }

        function escapeHtml(text) {
            if (!text) return '';
            return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function submitFormEdukasi() {
            syncHiddenPostInputs();

            // Tangkap TTD Canvas jika ada goresan
            var canvas = document.getElementById('canvasTtd');
            if (canvas && isCanvasBlank(canvas) === false) {
                document.getElementById('inputTtdBase64').value = canvas.toDataURL('image/png');
            }

            document.getElementById('formEdukasi').submit();
        }

        /* Pratinjau Dokumen Cetak Lembar Fisik RM 02-1 */
        function generatePrintHtml() {
            var topiks = document.querySelectorAll('input[name="topik_kebutuhan[]"]:checked');
            var topikArr = [];
            for (var t = 0; t < topiks.length; t++) topikArr.push('☑ ' + topiks[t].value);

            var rowsHtml = '';
            for (var i = 0; i < edukasiLogList.length; i++) {
                var e = edukasiLogList[i];
                var c1 = e.verifikasi === 'Sudah mengerti' ? '●' : '○';
                var c2 = e.verifikasi === 'Re-Edukasi' ? '●' : '○';
                var c3 = e.verifikasi === 'Re-Demonstrasi' ? '●' : '○';

                rowsHtml += '<tr>' +
                    '<td style="border:1px solid #0F172A; padding:5px; text-align:center;">' + e.tglJam + '</td>' +
                    '<td style="border:1px solid #0F172A; padding:5px;">' + e.materi + '</td>' +
                    '<td style="border:1px solid #0F172A; padding:5px; text-align:center;">' + e.leaflet + '</td>' +
                    '<td style="border:1px solid #0F172A; padding:5px; text-align:center;">' + e.menit + ' mnt</td>' +
                    '<td style="border:1px solid #0F172A; padding:5px; font-size:10px;">' +
                        '<div>' + c1 + ' Sudah mengerti</div>' +
                        '<div>' + c2 + ' Re-Edukasi</div>' +
                        '<div>' + c3 + ' Re-Demonstrasi</div>' +
                    '</td>' +
                    '<td style="border:1px solid #0F172A; padding:5px; text-align:center;">' + e.tglRe + '</td>' +
                    '<td style="border:1px solid #0F172A; padding:5px; text-align:center;">( ' + e.pemberi + ' )</td>' +
                    '<td style="border:1px solid #0F172A; padding:5px; text-align:center;">( ' + e.penerima + ' )</td>' +
                    '</tr>';
            }

            return '<div style="text-align:right; font-weight:800; font-size:12px; margin-bottom:3px;">RM 02-1</div>' +
                '<div style="border:1.5px solid #0F172A; display:grid; grid-template-columns: 4.2fr 3.8fr 4fr; margin-bottom:8px;">' +
                    '<div style="padding:6px 8px; border-right:1px solid #0F172A;">' +
                        '<div style="font-weight:700; font-size:10.5px;">' + patientInfo.kab + '</div>' +
                        '<div style="font-weight:800; font-size:12px;">' + patientInfo.instansi + '</div>' +
                        '<div style="font-size:9.5px;">' + patientInfo.alamat + '</div>' +
                    '</div>' +
                    '<div style="padding:6px 8px; border-right:1px solid #0F172A; display:flex; align-items:center; justify-content:center; text-align:center; font-weight:800; font-size:13px;">' +
                        'FORMULIR EDUKASI<br>PASIEN DAN KELUARGA' +
                    '</div>' +
                    '<div style="padding:6px 10px; font-size:10.5px;">' +
                        '<div>No. RM &nbsp;&nbsp;&nbsp;&nbsp;: <strong>' + patientInfo.noRm + '</strong></div>' +
                        '<div>Nama &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <strong>' + patientInfo.nama + '</strong></div>' +
                        '<div>Tgl Lahir : <strong>' + patientInfo.tglLahir + ' &nbsp;(' + patientInfo.jkCode + ')</strong></div>' +
                        '<div>Ruangan : <strong>' + patientInfo.ruangan + '</strong></div>' +
                    '</div>' +
                '</div>' +

                '<div style="border:1.5px solid #0F172A; padding:8px 10px; margin-bottom:8px;">' +
                    '<div style="font-weight:800; margin-bottom:5px;">A. ASSESMENT KEBUTUHAN EDUKASI</div>' +
                    '<div style="display:grid; grid-template-columns: 170px 1fr; row-gap:3px;">' +
                        '<span>Tinggal Bersama</span><span>: ' + (document.querySelector('input[name="tinggal_pasangan"]').checked ? '☑ Suami/Istri ' : '') + (document.querySelector('input[name="tinggal_anak"]').checked ? '☑ Anak ' : '') + (document.querySelector('input[name="tinggal_ortu"]').checked ? '☑ Orang Tua ' : '') + '</span>' +
                        '<span>Hambatan</span><span>: ' + document.getElementById('sideHambatanVal').textContent + '</span>' +
                        '<span>Edukasi diberikan kepada</span><span>: ' + document.getElementById('sideSasaranVal').textContent + ' (' + document.getElementById('txtHubunganSasaran').value + ')</span>' +
                        '<span>Kemampuan Bahasa</span><span>: ☑ Indonesia &nbsp; | Perlu Penterjemah: ' + (document.querySelector('input[name="edu_terjemah"]:checked') ? document.querySelector('input[name="edu_terjemah"]:checked').value : 'Tidak') + ' &nbsp; | Baca & Tulis: ' + (document.querySelector('input[name="edu_bacatulis"]:checked') ? document.querySelector('input[name="edu_bacatulis"]:checked').value : 'Bisa') + '</span>' +
                        '<span>Kesediaan Menerima Edukasi</span><span>: ☑ ' + document.getElementById('sideKesediaanVal').textContent + ' &nbsp; | Cara Edukasi: ☑ Lisan &nbsp; ☑ Tulisan</span>' +
                        '<span>Kebutuhan Edukasi</span><span>: ' + (topikArr.join(' &nbsp;&bull;&nbsp; ') || '-') + '</span>' +
                    '</div>' +
                '</div>' +

                '<div style="font-weight:800; margin-bottom:4px;">B. EDUKASI</div>' +
                '<table style="width:100%; border-collapse:collapse; font-size:10px;">' +
                    '<thead>' +
                        '<tr style="background:#F1F5F9;">' +
                            '<th rowspan="2" style="border:1px solid #0F172A; padding:4px;">TGL &amp; JAM<br>EDUKASI</th>' +
                            '<th rowspan="2" style="border:1px solid #0F172A; padding:4px;">MATERI EDUKASI BERDASARKAN KEBUTUHAN</th>' +
                            '<th rowspan="2" style="border:1px solid #0F172A; padding:4px;">KODE<br>LEAFLET</th>' +
                            '<th rowspan="2" style="border:1px solid #0F172A; padding:4px;">LAMA<br>EDUKASI<br>(MENIT)</th>' +
                            '<th rowspan="2" style="border:1px solid #0F172A; padding:4px;">HASIL VERIFIKASI</th>' +
                            '<th rowspan="2" style="border:1px solid #0F172A; padding:4px;">TGL RE-EDUKASI<br>RE-DEMONSTRASI</th>' +
                            '<th colspan="2" style="border:1px solid #0F172A; padding:4px;">TTD &amp; NAMA JELAS</th>' +
                        '</tr>' +
                        '<tr style="background:#F1F5F9;">' +
                            '<th style="border:1px solid #0F172A; padding:4px;">PEMBERI EDUKASI</th>' +
                            '<th style="border:1px solid #0F172A; padding:4px;">PASIEN / KELUARGA<br>(HUBUNGAN)</th>' +
                        '</tr>' +
                    '</thead>' +
                    '<tbody>' + rowsHtml + '</tbody>' +
                '</table>';
        }

        function openPrintModalRm021() {
            document.getElementById('printAreaRm021').innerHTML = generatePrintHtml();
            document.getElementById('modalPrintRm021').classList.add('open');
        }

        function closePrintModalRm021() {
            document.getElementById('modalPrintRm021').classList.remove('open');
            switchMainTab('form');
        }

        function renderRightPreviewDoc() {
            var pane = document.getElementById('rightPreviewPane');
            if (pane) pane.innerHTML = generatePrintHtml();
        }

        function copyEduSummaryToClipboard() {
            var temp = document.createElement('textarea');
            var lines = [];
            for (var i = 0; i < edukasiLogList.length; i++) {
                var e = edukasiLogList[i];
                lines.push((i + 1) + ". [" + e.tglJam + "] " + e.materi + " (" + e.menit + " mnt) -> " + e.verifikasi + " | Edukator: " + e.pemberi);
            }
            temp.value = "=== RINGKASAN FORMULIR EDUKASI PASIEN & KELUARGA (RM 02-1) ===\n" +
                "Pasien   : " + patientInfo.nama + " (No. RM: " + patientInfo.noRm + " | " + patientInfo.ruangan + ")\n" +
                "Hambatan : " + document.getElementById('sideHambatanVal').textContent + " | Sasaran: " + document.getElementById('sideSasaranVal').textContent + "\n\n" +
                "[LOG PELAKSANAAN EDUKASI]\n" + lines.join("\n");
            document.body.appendChild(temp);
            temp.select();
            document.execCommand('copy');
            document.body.removeChild(temp);
            showToast('Ringkasan Edukasi RM 02-1 Disalin ke Clipboard!');
        }

        function triggerJasperReport() {
            alert("CETAK_RM021:" + patientInfo.noRawat);
        }

        function tutupFormulir() {
            alert("CLOSE_WINDOW");
        }

        function selectRiwayatItem(noRawat, noRm) {
            window.location.href = 'index.php?no_rawat=' + encodeURIComponent(noRawat) + '&no_rm=' + encodeURIComponent(noRm) + '&petugas=' + encodeURIComponent(patientInfo.petugas || 'P0042');
        }

        function applyFilterRiwayat() {
            var t1 = document.getElementById('filterTgl1').value;
            var t2 = document.getElementById('filterTgl2').value;
            var kw = document.getElementById('filterKeyword').value;
            window.location.href = 'index.php?tab=data&no_rawat=' + encodeURIComponent(patientInfo.noRawat) + '&no_rm=' + encodeURIComponent(patientInfo.noRm) + '&tgl1=' + encodeURIComponent(t1) + '&tgl2=' + encodeURIComponent(t2) + '&keyword=' + encodeURIComponent(kw);
        }

        function resetFilterRiwayat() {
            window.location.href = 'index.php?tab=data&no_rawat=' + encodeURIComponent(patientInfo.noRawat) + '&no_rm=' + encodeURIComponent(patientInfo.noRm);
        }

        // Canvas Signature Pad Logic
        var canvas = document.getElementById('canvasTtd');
        var ctx = canvas ? canvas.getContext('2d') : null;
        var drawing = false;

        if (canvas && ctx) {
            ctx.lineWidth = 2;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#0F172A';

            function getCanvasPos(e) {
                var rect = canvas.getBoundingClientRect();
                var clientX = e.clientX || (e.touches && e.touches[0].clientX);
                var clientY = e.clientY || (e.touches && e.touches[0].clientY);
                return {
                    x: clientX - rect.left,
                    y: clientY - rect.top
                };
            }

            canvas.addEventListener('mousedown', function(e) {
                drawing = true;
                var pos = getCanvasPos(e);
                ctx.beginPath();
                ctx.moveTo(pos.x, pos.y);
            });
            canvas.addEventListener('mousemove', function(e) {
                if (!drawing) return;
                var pos = getCanvasPos(e);
                ctx.lineTo(pos.x, pos.y);
                ctx.stroke();
            });
            window.addEventListener('mouseup', function() {
                drawing = false;
            });

            // Touch support
            canvas.addEventListener('touchstart', function(e) {
                drawing = true;
                var pos = getCanvasPos(e);
                ctx.beginPath();
                ctx.moveTo(pos.x, pos.y);
                e.preventDefault();
            });
            canvas.addEventListener('touchmove', function(e) {
                if (!drawing) return;
                var pos = getCanvasPos(e);
                ctx.lineTo(pos.x, pos.y);
                ctx.stroke();
                e.preventDefault();
            });
            canvas.addEventListener('touchend', function() {
                drawing = false;
            });
        }

        function clearTtdCanvas() {
            if (canvas && ctx) {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                document.getElementById('inputTtdBase64').value = '';
                showToast('Canvas Tanda Tangan Dibersihkan');
            }
        }

        function isCanvasBlank(cnv) {
            var blank = document.createElement('canvas');
            blank.width = cnv.width;
            blank.height = cnv.height;
            return cnv.toDataURL() === blank.toDataURL();
        }

        var toastTimer;
        function showToast(msg) {
            var box = document.getElementById('toastBox');
            box.textContent = msg;
            box.classList.add('show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function() {
                box.classList.remove('show');
            }, 2200);
        }

        // Keyboard Shortcuts: Alt+S (Simpan), Alt+B (Baru), Alt+G (Ganti), Alt+C (Cetak), Esc (Keluar)
        document.addEventListener('keydown', function(e) {
            if (e.altKey && (e.key === 's' || e.key === 'S')) {
                e.preventDefault();
                submitFormEdukasi();
            } else if (e.altKey && (e.key === 'b' || e.key === 'B')) {
                e.preventDefault();
                clearEduInputRow();
            } else if (e.altKey && (e.key === 'g' || e.key === 'G')) {
                e.preventDefault();
                updateSelectedEduRow();
            } else if (e.altKey && (e.key === 'c' || e.key === 'C')) {
                e.preventDefault();
                openPrintModalRm021();
            } else if (e.key === 'Escape') {
                var modal = document.getElementById('modalPrintRm021');
                if (modal && modal.classList.contains('open')) {
                    closePrintModalRm021();
                } else {
                    tutupFormulir();
                }
            }
        });

        // Inisialisasi awal
        syncEduSidebar();
        renderEdukasiTable();
        <?php if ($active_tab === 'data'): ?>
            switchMainTab('data');
        <?php endif; ?>
        <?php if (!empty($pesan_sukses)): ?>
            showToast(<?= json_encode($pesan_sukses) ?>);
        <?php elseif (!empty($pesan_error)): ?>
            showToast(<?= json_encode($pesan_error) ?>);
        <?php endif; ?>
    </script>
</body>
</html>
