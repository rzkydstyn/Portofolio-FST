<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$filters = normalize_prestasi_filters($_GET);
[$where, $params] = prestasi_where_sql($filters);

$sql = "SELECT p.nama_kegiatan, p.kategori, p.tingkat, p.penyelenggara, p.tanggal, p.peringkat,
               p.status, p.catatan_admin, u.name AS nama_mahasiswa, mp.nim, mp.program_studi
        FROM prestasi p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN mahasiswa_profiles mp ON mp.user_id = p.user_id
        $where
        ORDER BY p.tanggal DESC, p.id DESC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$safe = static function ($value): string {
    $value = (string) $value;
    if ($value !== '' && preg_match('/^[=+\-@]/', $value)) {
        return "'" . $value;
    }
    return $value;
};

$filename = __('report.export_filename') . '-' . date('Ymd-His') . '.csv';

log_activity('export', 'prestasi', null, 'Mengekspor ' . count($rows) . ' data prestasi ke format CSV.');

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');
if ($output === false) {
    exit;
}

fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, [
    __('common.student'),
    __('common.nim'),
    __('common.prodi'),
    __('prestasi.name'),
    __('common.category'),
    __('common.level'),
    __('prestasi.organizer'),
    __('common.date'),
    __('prestasi.rank'),
    __('common.status'),
    __('prestasi.admin_note'),
], ',', '"', '\\');

foreach ($rows as $row) {
    fputcsv($output, [
        $safe($row['nama_mahasiswa']),
        $safe($row['nim']),
        $safe($row['program_studi']),
        $safe($row['nama_kegiatan']),
        $safe(category_label($row['kategori'])),
        $safe(level_label($row['tingkat'])),
        $safe($row['penyelenggara']),
        $safe($row['tanggal']),
        $safe($row['peringkat'] ?? ''),
        $safe(status_label($row['status'])),
        $safe($row['catatan_admin'] ?? ''),
    ], ',', '"', '\\');
}

fclose($output);
exit;
