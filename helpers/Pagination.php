<?php

class Pagination {
    public static function getParams($defaultPerPage = 25, $prefix = '') {
        $pageKey = $prefix ? $prefix . '_p' : 'p';
        $ppKey   = $prefix ? $prefix . '_pp' : 'pp';
        $page = max(1, (int)($_GET[$pageKey] ?? 1));
        $perPage = max(5, min(200, (int)($_GET[$ppKey] ?? $defaultPerPage)));
        $offset = ($page - 1) * $perPage;
        return [$page, $perPage, $offset];
    }

    public static function render($currentPage, $totalPages, $baseUrl, $total = 0, $perPage = 25, $prefix = '') {
        if ($totalPages <= 1 && $total <= $perPage) return '';

        $sep = strpos($baseUrl, '?') === false ? '?' : '&';
        $pKey  = $prefix ? $prefix . '_p' : 'p';
        $ppKey = $prefix ? $prefix . '_pp' : 'pp';
        $ppParam = $ppKey . '=' . $perPage;

        // Barra principal
        $html = '<div class="pagination-wrap">';

        // Info de registros
        $inicio = (($currentPage - 1) * $perPage) + 1;
        $fin = min($currentPage * $perPage, $total);
        $html .= '<div class="pagination-info">';
        $html .= "Mostrando <strong>$inicio</strong>-<strong>$fin</strong> de <strong>" . number_format($total) . "</strong> registros";
        $html .= '</div>';

        // Selector de registros por pagina
        $html .= '<div class="pagination-perpage">';
        $html .= '<label>Mostrar:</label> ';
        $html .= '<select onchange="window.location=this.value">';
        foreach ([10, 25, 50, 100, 200] as $pp) {
            $selected = $pp == $perPage ? ' selected' : '';
            $url = $baseUrl . $sep . $pKey . '=1&' . $ppKey . '=' . $pp;
            $html .= '<option value="' . htmlspecialchars($url) . '"' . $selected . '>' . $pp . '</option>';
        }
        $html .= '</select>';
        $html .= '</div>';

        // Navegacion
        if ($totalPages > 1) {
            $html .= '<div class="pagination-nav">';

            // Primera pagina
            if ($currentPage > 1) {
                $html .= '<a href="' . $baseUrl . $sep . $pKey . '=1&' . $ppParam . '" class="page-btn" title="Primera">&laquo;</a>';
                $html .= '<a href="' . $baseUrl . $sep . $pKey . '=' . ($currentPage - 1) . '&' . $ppParam . '" class="page-btn" title="Anterior">&lsaquo;</a>';
            }

            // Numeros de pagina
            $start = max(1, $currentPage - 3);
            $end = min($totalPages, $currentPage + 3);

            if ($start > 1) {
                $html .= '<a href="' . $baseUrl . $sep . $pKey . '=1&' . $ppParam . '" class="page-btn">1</a>';
                if ($start > 2) $html .= '<span class="page-dots">...</span>';
            }

            for ($i = $start; $i <= $end; $i++) {
                $active = $i == $currentPage ? ' active' : '';
                $html .= '<a href="' . $baseUrl . $sep . $pKey . '=' . $i . '&' . $ppParam . '" class="page-btn' . $active . '">' . $i . '</a>';
            }

            if ($end < $totalPages) {
                if ($end < $totalPages - 1) $html .= '<span class="page-dots">...</span>';
                $html .= '<a href="' . $baseUrl . $sep . $pKey . '=' . $totalPages . '&' . $ppParam . '" class="page-btn">' . $totalPages . '</a>';
            }

            // Siguiente y ultima pagina
            if ($currentPage < $totalPages) {
                $html .= '<a href="' . $baseUrl . $sep . $pKey . '=' . ($currentPage + 1) . '&' . $ppParam . '" class="page-btn" title="Siguiente">&rsaquo;</a>';
                $html .= '<a href="' . $baseUrl . $sep . $pKey . '=' . $totalPages . '&' . $ppParam . '" class="page-btn" title="Ultima">&raquo;</a>';
            }

            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }
}
