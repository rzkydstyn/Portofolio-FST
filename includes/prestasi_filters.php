<?php
/**
 * Filter prestasi yang dipakai bersama oleh daftar admin, verifikasi, laporan, dan ekspor.
 */

declare(strict_types=1);

function normalize_prestasi_filters(array $source): array
{
    $filters = [
        'q'          => trim((string) ($source['q'] ?? '')),
        'prodi'      => trim((string) ($source['prodi'] ?? '')),
        'kategori'   => trim((string) ($source['kategori'] ?? '')),
        'tingkat'    => trim((string) ($source['tingkat'] ?? '')),
        'tahun'      => trim((string) ($source['tahun'] ?? '')),
        'status'     => trim((string) ($source['status'] ?? '')),
        'year_start' => trim((string) ($source['year_start'] ?? '')),
        'year_end'   => trim((string) ($source['year_end'] ?? '')),
    ];

    if ($filters['kategori'] !== '' && !in_array($filters['kategori'], KATEGORI_PRESTASI, true)) {
        $filters['kategori'] = '';
    }
    if ($filters['tingkat'] !== '' && !in_array($filters['tingkat'], TINGKAT_PRESTASI, true)) {
        $filters['tingkat'] = '';
    }
    if ($filters['status'] !== '' && !in_array($filters['status'], STATUS_PRESTASI, true)) {
        $filters['status'] = '';
    }
    if ($filters['tahun'] !== '' && (!ctype_digit($filters['tahun']) || (int) $filters['tahun'] < 1990 || (int) $filters['tahun'] > 2100)) {
        $filters['tahun'] = '';
    }
    if ($filters['year_start'] !== '' && (!ctype_digit($filters['year_start']) || (int) $filters['year_start'] < 1990 || (int) $filters['year_start'] > 2100)) {
        $filters['year_start'] = '';
    }
    if ($filters['year_end'] !== '' && (!ctype_digit($filters['year_end']) || (int) $filters['year_end'] < 1990 || (int) $filters['year_end'] > 2100)) {
        $filters['year_end'] = '';
    }
    if ($filters['year_start'] !== '' && $filters['year_end'] !== '' && (int) $filters['year_start'] > (int) $filters['year_end']) {
        [$filters['year_start'], $filters['year_end']] = [$filters['year_end'], $filters['year_start']];
    }

    return $filters;
}

/**
 * @return array{0: string, 1: array<int, mixed>}
 */
function prestasi_where_sql(array $filters): array
{
    $where = [];
    $params = [];

    if ($filters['q'] !== '') {
        $like = '%' . $filters['q'] . '%';
        $where[] = '(p.nama_kegiatan LIKE ? OR p.penyelenggara LIKE ? OR p.peringkat LIKE ? OR u.name LIKE ? OR mp.nim LIKE ? OR mp.program_studi LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    if ($filters['prodi'] !== '') {
        $where[] = 'mp.program_studi = ?';
        $params[] = $filters['prodi'];
    }
    if ($filters['kategori'] !== '') {
        $where[] = 'p.kategori = ?';
        $params[] = $filters['kategori'];
    }
    if ($filters['tingkat'] !== '') {
        $where[] = 'p.tingkat = ?';
        $params[] = $filters['tingkat'];
    }
    if ($filters['tahun'] !== '') {
        $where[] = 'YEAR(p.tanggal) = ?';
        $params[] = (int) $filters['tahun'];
    }
    if ($filters['status'] !== '') {
        $where[] = 'p.status = ?';
        $params[] = $filters['status'];
    }
    if ($filters['year_start'] !== '') {
        $where[] = 'YEAR(p.tanggal) >= ?';
        $params[] = (int) $filters['year_start'];
    }
    if ($filters['year_end'] !== '') {
        $where[] = 'YEAR(p.tanggal) <= ?';
        $params[] = (int) $filters['year_end'];
    }

    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

function available_achievement_years(): array
{
    $rows = db()->query('SELECT DISTINCT YEAR(tanggal) AS tahun FROM prestasi ORDER BY tahun DESC')->fetchAll();
    return array_map(static fn(array $row): int => (int) $row['tahun'], $rows);
}

function prestasi_filter_labels(array $filters): array
{
    $labels = [];

    if ($filters['q'] !== '') {
        $labels[] = __('common.search') . ': ' . $filters['q'];
    }
    if ($filters['prodi'] !== '') {
        $labels[] = __('common.prodi') . ': ' . $filters['prodi'];
    }
    if ($filters['kategori'] !== '') {
        $labels[] = __('common.category') . ': ' . category_label($filters['kategori']);
    }
    if ($filters['tingkat'] !== '') {
        $labels[] = __('common.level') . ': ' . level_label($filters['tingkat']);
    }
    if ($filters['tahun'] !== '') {
        $labels[] = __('common.year') . ': ' . $filters['tahun'];
    }
    if ($filters['status'] !== '') {
        $labels[] = __('common.status') . ': ' . status_label($filters['status']);
    }
    if ($filters['year_start'] !== '' || $filters['year_end'] !== '') {
        $labels[] = __('report.period') . ': '
            . ($filters['year_start'] !== '' ? $filters['year_start'] : '…')
            . '–'
            . ($filters['year_end'] !== '' ? $filters['year_end'] : '…');
    }

    return $labels;
}
