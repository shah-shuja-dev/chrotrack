/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackReloadPageWidget: a simple helper to reload the page on events
 */

export default class ChroTrackReloadPageWidget {

    constructor(events, fullReload) {
        const reloadPage = () => {
            if (fullReload) {
                document.location.reload();
            } else {
                this._loadPage(document.location);
            }
        };

        for (const eventName of events.split(' ')) {
            document.addEventListener(eventName, reloadPage);
        }
    }
    
    static create(events, fullReload) {
        if (fullReload === undefined || fullReload === null) {
            fullReload = false;
        }
        return new ChroTrackReloadPageWidget(events, fullReload);
    }
    
    _showOverlay() {
        document.dispatchEvent(new CustomEvent('chrotrack.reloadContent', {detail: 'div.page-wrapper'}));
    }

    _hideOverlay() {
        document.dispatchEvent(new Event('chrotrack.reloadedContent'));
    }

    _loadPage(url) {
        this._showOverlay();

        window.chrotrack.getPlugin('fetch').fetch(url)
            .then(response => {
                response.text().then((text) => {
                    const temp = document.createElement('div');
                    temp.innerHTML = text;
                    const newContent = temp.querySelector('section.content');
                    document.querySelector('section.content').replaceWith(newContent);
                    document.dispatchEvent(new Event('chrotrack.reloadPage'));
                    this._hideOverlay();
                });
            })
            .catch(() => {
                this._hideOverlay();
                document.location = url;
            });
    }

}
