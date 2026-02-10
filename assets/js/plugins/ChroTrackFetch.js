/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*!
 * [CHROTRACK] ChroTrackEscape: sanitize strings
 */

import ChroTrackPlugin from "../ChroTrackPlugin";

export default class ChroTrackFetch extends ChroTrackPlugin {

    getId() {
        return 'fetch';
    }

    /**
     * @param {string} url
     * @param {object} options
     * @returns {Promise<Response>}
     */
    fetch(url, options = {}) {
        if (options.headers === undefined) {
            options.headers = new Headers();
        }
        options.headers.append('X-Requested-With', 'ChroTrack');

        options = {...{
            redirect: 'follow',
        }, ...options};

        return new Promise((resolve, reject) => {
            fetch(url, options).then(response => {
                if (response.ok) {
                    if (response.status === 201 && response.headers.has('x-modal-redirect')) {
                        window.location = response.headers.get('x-modal-redirect');
                        return;
                    }

                    // "ok" is only in status code range of 2xx
                    resolve(response);
                    return;
                }

                let stopPropagation = false;
                switch (response.status) {
                    case 403: {
                        if (response.headers.has('login-required')) {
                            const loginUrl = this.getConfiguration('login').toString();
                            /** @type {ChroTrackAlert} alert */
                            const alert = this.getContainer().getPlugin('alert');
                            alert.question(this.translate('login.required'), (result) => {
                                if (result === true) {
                                    window.location.replace(loginUrl);
                                }
                            });
                            stopPropagation = true;
                        }
                        break;
                    }
                    default: {
                        console.log('Some error occurred');
                        break;
                    }
                }

                if (!stopPropagation) {
                    reject(response);
                }
            })
            .catch(error => {
                console.log('Error occurred while talking to ChroTrack backend', error);
                reject(error);
            });
        });
    }
}
