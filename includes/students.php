<?php
/**
 * Query dan helper data mahasiswa/portofolio.
 */

declare(strict_types=1);

function get_student_by_nim(string $nim): ?array
{
    $stmt = db()->prepare(
        "SELECT u.id, u.name, u.email, u.created_at AS joined_at, u.is_active,
                mp.nim, mp.program_studi, mp.fakultas, mp.foto, mp.bio, mp.telepon,
                mp.instagram, mp.linkedin, mp.updated_at AS profile_updated_at
         FROM users u
         JOIN mahasiswa_profiles mp ON mp.user_id = u.id
         WHERE mp.nim = ? AND u.role = 'mahasiswa'
         LIMIT 1"
    );
    $stmt->execute([$nim]);
    $student = $stmt->fetch();

    return $student ?: null;
}

function get_student_profile(int $userId): ?array
{
    $stmt = db()->prepare(
        "SELECT u.id, u.name, u.email, u.created_at AS joined_at, u.last_login_at, u.is_active,
                mp.nim, mp.program_studi, mp.fakultas, mp.foto, mp.bio, mp.telepon,
                mp.instagram, mp.linkedin, mp.updated_at AS profile_updated_at
         FROM users u
         LEFT JOIN mahasiswa_profiles mp ON mp.user_id = u.id
         WHERE u.id = ? AND u.role = 'mahasiswa'
         LIMIT 1"
    );
    $stmt->execute([$userId]);
    $student = $stmt->fetch();

    return $student ?: null;
}

function student_stats(int $userId): array
{
    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'Terverifikasi' THEN 1 ELSE 0 END) AS verified,
            SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) AS rejected
         FROM prestasi WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch() ?: [];

    $stmt = db()->prepare('SELECT COUNT(*) FROM organisasi WHERE user_id = ?');
    $stmt->execute([$userId]);
    $organizations = (int) $stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM pelatihan WHERE user_id = ?');
    $stmt->execute([$userId]);
    $trainings = (int) $stmt->fetchColumn();

    return [
        'total'         => (int) ($row['total'] ?? 0),
        'verified'      => (int) ($row['verified'] ?? 0),
        'pending'       => (int) ($row['pending'] ?? 0),
        'rejected'      => (int) ($row['rejected'] ?? 0),
        'organizations' => $organizations,
        'trainings'     => $trainings,
    ];
}

function student_achievements(int $userId, bool $verifiedOnly = false): array
{
    $sql = 'SELECT * FROM prestasi WHERE user_id = ?';
    if ($verifiedOnly) {
        $sql .= " AND status = 'Terverifikasi'";
    }
    $sql .= ' ORDER BY tanggal DESC, id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function student_organizations(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM organisasi WHERE user_id = ? ORDER BY periode DESC, id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function student_trainings(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM pelatihan WHERE user_id = ? ORDER BY tanggal DESC, id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function student_gallery(int $userId): array
{
    $stmt = db()->prepare(
        "SELECT nama_kegiatan, foto_dokumentasi, tanggal
         FROM prestasi
         WHERE user_id = ? AND status = 'Terverifikasi' AND foto_dokumentasi IS NOT NULL AND foto_dokumentasi <> ''
         ORDER BY tanggal DESC, id DESC"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function is_bookmarked(int $userId, int $portfolioUserId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM bookmarks WHERE user_id = ? AND portfolio_user_id = ? LIMIT 1');
    $stmt->execute([$userId, $portfolioUserId]);
    return (bool) $stmt->fetchColumn();
}

function bookmark_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM bookmarks WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Query ranking dengan pencarian opsional.
 *
 * @return array{0: array<int, array>, 1: int}
 */
function get_ranking(string $q = '', string $prodi = '', int $limit = 10, int $offset = 0, bool $onlyAchievers = true): array
{
    $where = ["u.role = 'mahasiswa'", 'u.is_active = 1'];
    $params = [];

    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(u.name LIKE ? OR mp.nim LIKE ? OR mp.program_studi LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if ($prodi !== '') {
        $where[] = 'mp.program_studi = ?';
        $params[] = $prodi;
    }

    $whereSql = implode(' AND ', $where);
    $having = $onlyAchievers ? 'HAVING verified_count > 0' : '';

    $sql = "SELECT u.id, u.name, u.created_at AS joined_at, mp.nim, mp.program_studi, mp.foto, mp.bio,
                   COUNT(pr.id) AS verified_count, MAX(pr.tanggal) AS latest_achievement
            FROM users u
            JOIN mahasiswa_profiles mp ON mp.user_id = u.id
            LEFT JOIN prestasi pr ON pr.user_id = u.id AND pr.status = 'Terverifikasi'
            WHERE $whereSql
            GROUP BY u.id, u.name, u.created_at, mp.nim, mp.program_studi, mp.foto, mp.bio
            $having
            ORDER BY verified_count DESC, latest_achievement DESC, u.name ASC";

    $limit = max(1, min(500, $limit));
    $offset = max(0, $offset);
    $sql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    if ($onlyAchievers) {
        $countSql = "SELECT COUNT(*) FROM (
                        SELECT u.id
                        FROM users u
                        JOIN mahasiswa_profiles mp ON mp.user_id = u.id
                        LEFT JOIN prestasi pr ON pr.user_id = u.id AND pr.status = 'Terverifikasi'
                        WHERE $whereSql
                        GROUP BY u.id
                        HAVING COUNT(pr.id) > 0
                    ) AS ranked";
    } else {
        $countSql = "SELECT COUNT(*)
                     FROM users u
                     JOIN mahasiswa_profiles mp ON mp.user_id = u.id
                     WHERE $whereSql";
    }

    $countStmt = db()->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    return [$rows, $total];
}

function top_students(int $limit = 3): array
{
    [$rows] = get_ranking('', '', $limit, 0, true);
    return $rows;
}

function student_rank_position(int $userId): ?int
{
    $all = get_ranking('', '', 500, 0, true)[0];
    foreach ($all as $index => $row) {
        if ((int) $row['id'] === $userId) {
            return $index + 1;
        }
    }

    return null;
}

function student_rank_total(): int
{
    return get_ranking('', '', 1, 0, true)[1];
}

function profile_completeness(array $profile): int
{
    $fields = ['foto', 'bio', 'telepon', 'instagram', 'linkedin'];
    $filled = 0;
    foreach ($fields as $field) {
        if (!empty($profile[$field])) {
            $filled++;
        }
    }

    $base = 50;
    $extra = (int) round(($filled / count($fields)) * 50);
    return min(100, $base + $extra);
}

function ensure_external_url(?string $value): ?string
{
    if (!$value) {
        return null;
    }

    if (!preg_match('~^https?://~i', $value)) {
        return 'https://' . ltrim($value, '/');
    }

    return $value;
}

function instagram_url(?string $handle): ?string
{
    if (!$handle) {
        return null;
    }

    return 'https://instagram.com/' . rawurlencode(ltrim($handle, '@'));
}
