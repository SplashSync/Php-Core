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

namespace Splash\Core\Helpers\Debug\Cards;

use Splash\Core\Client\Splash;
use Splash\Core\Helpers\Debug\Html;

/**
 * Module logs, by level: read last, so they show every failure of the page
 */
class LogsCard extends AbstractCard
{
    /**
     * Log levels: key in the raw log => title & Bootstrap color
     */
    const LEVELS = array(
        "err" => array("Errors", "danger"),
        "war" => array("Warnings", "warning"),
        "msg" => array("Messages", "success"),
        "deb" => array("Debug", "secondary"),
    );

    /**
     * {@inheritDoc}
     */
    public function getTitle(): string
    {
        return "Logs";
    }

    /**
     * {@inheritDoc}
     */
    protected function getBody(): string
    {
        $logs = Splash::log()->getRawLog(true);
        $badges = array();
        $lists = "";
        foreach (self::LEVELS as $level => list($title, $color)) {
            $messages = is_array($logs[$level] ?? null) ? $logs[$level] : array();
            $badges[$title." ".count($messages)] = count($messages) ? $color : "secondary";
            if (!empty($messages)) {
                $lists .= self::getList($title, $color, $messages);
            }
        }

        return Html::badges($badges).$lists;
    }

    /**
     * Messages of one level, as plain text
     *
     * @param array<mixed> $messages
     */
    private static function getList(string $title, string $color, array $messages): string
    {
        $html = '<h6 class="text-'.$color.' mt-3">'.Html::escape($title).'</h6><ul class="list-group">';
        foreach ($messages as $message) {
            $text = is_scalar($message) ? (string) $message : "";
            $html .= '<li class="list-group-item log border-start border-3 border-'.$color.'">'
                .Html::escape(html_entity_decode(strip_tags($text)))
                .'</li>';
        }

        return $html.'</ul>';
    }
}
