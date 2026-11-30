<?php

/*
 *  This file is part of SplashSync Project.
 *
 *  Copyright (C) Splash Sync  <www.splashsync.com>
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *  For the full copyright and license information, please view the LICENSE
 *  file that was distributed with this source code.
 */

namespace Splash\Core\Helpers\Debug;

/**
 * Bootstrap 5 HTML pieces of the debug page, every text escaped
 */
class Html
{
    /**
     * Render a card
     */
    public static function card(string $title, string $body): string
    {
        return '<div class="card h-100"><div class="card-header fw-bold">'.self::escape($title).'</div>'
            .'<div class="card-body">'.$body.'</div></div>'
        ;
    }

    /**
     * Render cards side by side, stacked on small screens; a missing card leaves the row to the others
     *
     * @param string[] $cards
     */
    public static function row(array $cards): string
    {
        $cols = array_filter($cards);
        if (empty($cols)) {
            return "";
        }
        $html = '<div class="row g-3 mb-3">';
        foreach ($cols as $col) {
            $html .= '<div class="col-lg-'.intdiv(12, count($cols)).'">'.$col.'</div>';
        }

        return $html.'</div>';
    }

    /**
     * Render a two columns table
     *
     * @param array<string, mixed> $rows Label => value
     */
    public static function table(array $rows): string
    {
        if (empty($rows)) {
            return '<p class="text-muted mb-0">Nothing to show</p>';
        }
        $html = '<table class="table table-sm table-striped mb-0"><tbody>';
        foreach ($rows as $label => $value) {
            $html .= '<tr><th scope="row">'.self::escape((string) $label).'</th>'
                .'<td class="text-break">'.self::escape(is_scalar($value) ? (string) $value : "").'</td></tr>';
        }

        return $html.'</tbody></table>';
    }

    /**
     * Render a row of badges
     *
     * @param array<string, string> $badges Text => Bootstrap color
     */
    public static function badges(array $badges): string
    {
        $html = '<div class="d-flex flex-wrap gap-2 mb-3">';
        foreach ($badges as $text => $color) {
            $html .= self::badge((string) $text, $color);
        }

        return $html.'</div>';
    }

    /**
     * Render a badge
     */
    public static function badge(string $text, string $color): string
    {
        return '<span class="badge bg-'.$color.'">'.self::escape($text).'</span>';
    }

    /**
     * Escape a text for HTML
     */
    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    }
}
