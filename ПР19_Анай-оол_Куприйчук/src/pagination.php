<?php
declare(strict_types=1);

/** Сформировать ссылку с сохранением текущих GET-параметров */
function page_url(array $params, int $page): string
{
    $params['page'] = $page;
    return '?' . http_build_query($params);
}

/** HTML-навигация по страницам */
function pagination_links(int $total, int $perPage, int $current, array $params): string
{
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination">';
    if ($current > 1) {
        $html .= '<a href="' . h(page_url($params, $current - 1)) . '">« Назад</a>';
    }
    for ($p = 1; $p <= $pages; $p++) {
        if ($p === $current) {
            $html .= '<span class="current">' . $p . '</span>';
        } else {
            $html .= '<a href="' . h(page_url($params, $p)) . '">' . $p . '</a>';
        }
    }
    if ($current < $pages) {
        $html .= '<a href="' . h(page_url($params, $current + 1)) . '">Вперёд »</a>';
    }
    $html .= '</nav>';
    return $html;
}