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

use Splash\Core\Client\Splash;
use Throwable;

/**
 * Debug page of the module, shown on soap.php?node=<WsIdentifier>
 *
 * A standalone HTML page (Bootstrap 5, dark theme, loaded from a CDN): checks, server, module,
 * features & extensions cards, then the module logs on full width.
 *
 * Never a blank page: each block is built on its own, a failing block is left out and its error
 * is shown in the logs, read last. Never shows keys, identifiers or file system paths.
 */
class DebugPage
{
    /**
     * Bootstrap theme stylesheet (Bootswatch Darkly)
     */
    const STYLESHEET = "https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/darkly/bootstrap.min.css";

    /**
     * Page styles, on top of Bootstrap
     */
    const STYLES = "body{padding-bottom:2rem}.log{font-family:monospace;font-size:.85rem;word-break:break-word}"
        ."th{white-space:nowrap;width:1%}";

    /**
     * Build the debug page
     *
     * @param bool $runChecks Run the module checks (system, SOAP, self-test, connection to Splash)
     */
    public static function render(bool $runChecks = true): string
    {
        try {
            return self::build($runChecks);
        } catch (Throwable $throwable) {
            return "<pre>Debug page failed: ".Html::escape($throwable->getMessage())."</pre>"
                .Splash::log()->getHtmlLogList(true);
        }
    }

    /**
     * Build the whole page: checks & cards first, logs last, so they show every failure
     */
    private static function build(bool $runChecks): string
    {
        $navbar = self::block("Navbar", function () {
            return Header::getNavbar();
        });
        $checks = $runChecks ? self::block("Checks", function () {
            return Checks::render();
        }) : "";
        $cards = Html::row(array(self::card(new Cards\ServerCard()), self::card(new Cards\ModuleCard())))
            .Html::row(array(self::card(new Cards\FeaturesCard()), self::card(new Cards\ExtensionsCard())))
        ;

        return '<!DOCTYPE html><html lang="en" data-bs-theme="dark"><head>'
            .'<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<meta name="robots" content="noindex, nofollow">'
            .'<title>Splash Debug</title>'
            .Header::getFavicon()
            .'<link rel="stylesheet" href="'.self::STYLESHEET.'">'
            .'<style>'.self::STYLES.'</style>'
            .'</head><body>'
            .$navbar
            .'<div class="container-fluid px-3">'
            .$checks
            .$cards
            .self::getLogs()
            .'</div></body></html>'
        ;
    }

    /**
     * Render one card: on failure, the card is left out and the error is logged
     */
    private static function card(Cards\AbstractCard $card): string
    {
        return self::block($card->getTitle(), function () use ($card) {
            return $card->render();
        });
    }

    /**
     * Build one block of the page: on failure, the block is left out and the error is logged
     */
    private static function block(string $name, callable $builder): string
    {
        try {
            $html = $builder();

            return is_string($html) ? $html : "";
        } catch (Throwable $throwable) {
            Splash::log()->err(sprintf(
                "Debug page: %s block failed: %s (%s:%d)",
                $name,
                $throwable->getMessage(),
                basename($throwable->getFile()),
                $throwable->getLine()
            ));

            return "";
        }
    }

    /**
     * Logs card, built last: on failure, the raw logs instead
     */
    private static function getLogs(): string
    {
        try {
            return (new Cards\LogsCard())->render();
        } catch (Throwable $throwable) {
            return '<pre class="text-danger">Logs block failed: '.Html::escape($throwable->getMessage()).'</pre>'
                .Splash::log()->getHtmlLogList(true);
        }
    }
}
