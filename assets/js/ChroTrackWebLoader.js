/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * Main JS application file for ChroTrack 2. This file should be included in all pages.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] Wrapper class for loading ChroTrack app in browser script scope
 */

import ChroTrackLoader from "./ChroTrackLoader";

(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], function () {
            return (root.ChroTrackWebLoader = factory());
        });
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.ChroTrackWebLoader = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {

    class ChroTrackWebLoader extends ChroTrackLoader {
    }

    return ChroTrackWebLoader;

}));
