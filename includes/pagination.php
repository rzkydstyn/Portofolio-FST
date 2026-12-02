<?php
/**
 * Komponen pagination berbasis LIMIT/OFFSET.
 */

declare(strict_types=1);

function render_pagination(
    int $total,
    int $perPage,
    int $currentPage,
    string $path,
    array $query = []
): string {
    $pages = total_pages($total, $perPage);
    if ($pages <= 1) {
        return '';
    }

    $currentPage = min(max(1, $currentPage), $pages);
    $windowStart = max(1, $currentPage - 2);
    $windowEnd = min($pages, $currentPage + 2);

    $link = static function (int $page) use ($path, $query): string {
        $query['page'] = $page;
        return query_url($path, $query);
    };

    $html = '<nav aria-label="' . e(__('pagination.label')) . '"><ul class="pagination pagination-sm justify-content-center mb-0">';

    $html .= '<li class="page-item' . ($currentPage <= 1 ? ' disabled' : '') . '">'
        . '<a class="page-link" href="' . ($currentPage <= 1 ? '#' : e($link($currentPage - 1))) . '" aria-label="Previous">'
        . '<i class="bi bi-chevron-left"></i></a></li>';

    if ($windowStart > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($link(1)) . '">1</a></li>';
        if ($windowStart > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }

    for ($page = $windowStart; $page <= $windowEnd; $page++) {
        $html .= '<li class="page-item' . ($page === $currentPage ? ' active' : '') . '">'
            . '<a class="page-link" href="' . e($link($page)) . '">' . $page . '</a></li>';
    }

    if ($windowEnd < $pages) {
        if ($windowEnd < $pages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . e($link($pages)) . '">' . $pages . '</a></li>';
    }

    $html .= '<li class="page-item' . ($currentPage >= $pages ? ' disabled' : '') . '">'
        . '<a class="page-link" href="' . ($currentPage >= $pages ? '#' : e($link($currentPage + 1))) . '" aria-label="Next">'
        . '<i class="bi bi-chevron-right"></i></a></li>';

    $html .= '</ul></nav>';

    return $html;
}
