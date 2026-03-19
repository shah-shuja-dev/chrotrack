<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Export\Renderer;

use App\Export\Base\HtmlRenderer as BaseHtmlRenderer;
use App\Export\ExportRendererInterface;

final class HtmlRenderer extends BaseHtmlRenderer implements ExportRendererInterface
{
    public function getIcon(): string
    {
        return 'print';
    }

    public function getTitle(): string
    {
        return 'print';
    }
}
