/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackAlternativeLinks
 *
 * allows to assign the given selector to any element, which then is used as click-handler
 * redirecting to the URL given in the elements 'data-href' or 'href' attribute
 */

import ChroTrackReducedClickHandler from "./ChroTrackReducedClickHandler";

export default class ChroTrackAlternativeLinks extends ChroTrackReducedClickHandler {

    constructor(selector) {
        super();
        this._selector = selector;
    }

    init() {
        this.addClickHandler(this._selector, function(href) {
            window.location = href;
        });
    }

}
