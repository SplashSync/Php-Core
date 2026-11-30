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

use Splash\Core\Helpers\Debug\Html;

/**
 * A card of the debug page: a title and a body
 *
 * A card may throw: the debug page leaves it out and shows the error in the logs.
 */
abstract class AbstractCard
{
    /**
     * Render the card
     */
    final public function render(): string
    {
        return Html::card($this->getTitle(), $this->getBody());
    }

    /**
     * Title of the card
     */
    abstract public function getTitle(): string;

    /**
     * HTML body of the card, texts escaped
     */
    abstract protected function getBody(): string;
}
