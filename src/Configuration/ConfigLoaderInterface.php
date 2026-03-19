<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Configuration;

/**
 * @internal
 */
interface ConfigLoaderInterface
{
    /**
     * @return array<string, string|null>
     */
    public function getConfigurations(): array;
}
