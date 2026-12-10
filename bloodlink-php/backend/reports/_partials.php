<?php
/** Small helpers shared by report views. */
function rpt_kpi(array $cards): void
{
    echo '<div class="stats rpt-stats">';
    foreach ($cards as [$label, $value, $icon, $color]) {
        echo '<div class="stat-card"><div class="stat-icon ' . htmlspecialchars($color) . '"><i class="fa-solid ' . htmlspecialchars($icon) . '"></i></div>'
           . '<div><span>' . htmlspecialchars($label) . '</span><h2>' . htmlspecialchars((string) $value) . '</h2></div></div>';
    }
    echo '</div>';
}
function rpt_open(string $title, string $class = ''): void
{
    echo '<div class="rpt-card ' . htmlspecialchars($class) . '"><h3>' . htmlspecialchars($title) . '</h3>';
}
function rpt_close(): void
{
    echo '</div>';
}
function rpt_palette(): array
{
    return ['#e63946', '#3976df', '#23a26d', '#e58a18', '#7957d5', '#8d99ae'];
}
