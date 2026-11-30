<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App;

/**
 * Some "very" global constants for ChroTrack.
 */
class Constants
{
    /**
     * The current release version
     */
    public const VERSION = '1.0.0';
    /**
     * The current release: major * 10000 + minor * 100 + patch
     */
    public const VERSION_ID = 10000;
    /**
     * The software name
     */
    public const SOFTWARE = 'ChroTrack';
    /**
     * Used in multiple views
     */
    public const GITHUB = 'https://github.com/shah-shuja-dev/chrotrack';
    /**
     * The Github repository name
     */
    public const GITHUB_REPO = 'shah-shuja-dev/chrotrack';
    /**
     * Homepage, used in multiple views
     */
    public const HOMEPAGE = 'https://github.com/shah-shuja-dev/chrotrack';
    /**
     * Application wide default locale
     */
    public const DEFAULT_LOCALE = 'en';
    /**
     * Default color for Customer, Project and Worktype entities
     */
    public const DEFAULT_COLOR = '#d2d6de';
}
