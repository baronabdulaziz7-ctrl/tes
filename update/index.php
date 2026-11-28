<?php
// Dashboard Pemantauan Auto-Update SIMRS Khanza - RSUD Demang Sepulau Raya
header("Content-Type: text/html; charset=UTF-8");

$versionFile = __DIR__ . '/version.json';
$jarFile     = __DIR__ . '/SIMRS_Khanza_Edit.jar';

$versionData = [];
if (file_exists($versionFile)) {
    $versionData = json_decode(file_get_contents($versionFile), true) ?: [];
}

$jarExists   = file_exists($jarFile);
$jarSize     = $jarExists ? round(filesize($jarFile) / (1024 * 1024), 2) . ' MB' : 'Belum diunggah';
$jarModified = $jarExists ? date("Y-m-d H:i:s", filemtime($jarFile)) : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Server Auto-Update SIMRS Khanza</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; background: #f0f2f5; margin: 0; padding: 30px; color: #333; }
        .card { max-width: 650px; margin: 0 auto; background: #fff; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); padding: 25px 30px; }
        h2 { color: #0056b3; margin-top: 0; display: flex; align-items: center; gap: 10px; border-bottom: 2px solid #e9ecef; padding-bottom: 12px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: bold; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        td { padding: 10px 12px; border-bottom: 1px solid #f0f0f0; }
        td:first-child { font-weight: 600; width: 35%; color: #555; }
        .btn { display: inline-block; padding: 10px 18px; background: #0069d9; color: white; text-decoration: none; border-radius: 6px; font-weight: bold; margin-top: 20px; }
        .btn:hover { background: #0052a8; }
        .note { margin-top: 20px; font-size: 13px; color: #666; background: #f8f9fa; border-left: 4px solid #0069d9; padding: 10px 15px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>🚀 Server Auto-Update SIMRS Khanza</h2>
        <p>Halaman ini memantau kesiapan file update untuk PC klien di seluruh ruangan RSUD Demang Sepulau Raya.</p>

        <table>
            <tr>
                <td>Versi Aktif di Server</td>
                <td><strong><?= htmlspecialchars($versionData['version'] ?? 'Belum diset') ?></strong></td>
            </tr>
            <tr>
                <td>Tanggal Rilis</td>
                <td><?= htmlspecialchars($versionData['release_date'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>Target File JAR</td>
                <td><code><?= htmlspecialchars($versionData['target_jar'] ?? 'SIMRS_Khanza_Edit.jar') ?></code></td>
            </tr>
            <tr>
                <td>Status File JAR</td>
                <td>
                    <?php if ($jarExists): ?>
                        <span class="badge badge-success">✓ Siap Digunakan (<?= $jarSize ?>)</span>
                    <?php else: ?>
                        <span class="badge badge-warning">⚠ File JAR Belum Diletakkan</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>Waktu Modifikasi Terakhir</td>
                <td><?= $jarModified ?></td>
            </tr>
            <tr>
                <td>Catatan Rilis</td>
                <td><?= htmlspecialchars($versionData['notes'] ?? '-') ?></td>
            </tr>
        </table>

        <?php if ($jarExists): ?>
            <a href="SIMRS_Khanza_Edit.jar" class="btn">⬇ Unduh Manual JAR Terbaru</a>
        <?php endif; ?>

        <div class="note">
            <strong>Petunjuk Tim IT:</strong><br>
            1. Setiap ada update, salin file <code>SIMRS_Khanza_Edit.jar</code> ke folder ini.<br>
            2. Edit file <code>version.json</code> untuk menaikkan nomor versi.<br>
            3. Seluruh PC ruangan dengan folder SIMRS baru akan otomatis mengunduh pembaruan ini saat aplikasi dibuka.
        </div>
    </div>
</body>
</html>
