/**
 * Universal Legacy Browser & Old Smartphone Compatibility Shim (Pure ES5)
 * Ensures Chrome/Android WebView 5-8, Safari iOS 10-13, UC Browser, Opera Mini,
 * Firefox, and Edge Legacy run all PMR Wira SMAN 1 Ciawi modules smoothly
 * without altering any existing visual design.
 */
(function (global) {
    'use strict';

    // 1. Element.prototype.matches & closest
    if (global.Element && !Element.prototype.matches) {
        Element.prototype.matches =
            Element.prototype.msMatchesSelector ||
            Element.prototype.webkitMatchesSelector ||
            function (selector) {
                var matches = (this.document || this.ownerDocument).querySelectorAll(selector);
                var i = matches.length;
                while (--i >= 0 && matches.item(i) !== this) {}
                return i > -1;
            };
    }

    if (global.Element && !Element.prototype.closest) {
        Element.prototype.closest = function (selector) {
            var el = this;
            while (el && el.nodeType === 1) {
                if (el.matches(selector)) {
                    return el;
                }
                el = el.parentElement || el.parentNode;
            }
            return null;
        };
    }

    // 2. NodeList.prototype.forEach (Android 5/6 WebView & IE11)
    if (global.NodeList && !NodeList.prototype.forEach) {
        NodeList.prototype.forEach = function (callback, thisArg) {
            thisArg = thisArg || global;
            for (var i = 0; i < this.length; i++) {
                callback.call(thisArg, this[i], i, this);
            }
        };
    }

    // 3. String helpers (startsWith, endsWith, includes, replaceAll)
    if (!String.prototype.startsWith) {
        String.prototype.startsWith = function (search, pos) {
            pos = !pos || pos < 0 ? 0 : +pos;
            return this.substring(pos, pos + search.length) === search;
        };
    }

    if (!String.prototype.endsWith) {
        String.prototype.endsWith = function (search, thisLen) {
            if (thisLen === undefined || thisLen > this.length) {
                thisLen = this.length;
            }
            return this.substring(thisLen - search.length, thisLen) === search;
        };
    }

    if (!String.prototype.includes) {
        String.prototype.includes = function (search, start) {
            if (typeof start !== 'number') {
                start = 0;
            }
            if (start + search.length > this.length) {
                return false;
            }
            return this.indexOf(search, start) !== -1;
        };
    }

    if (!String.prototype.replaceAll) {
        String.prototype.replaceAll = function (search, replacement) {
            if (search instanceof RegExp) {
                return this.replace(search, replacement);
            }
            return this.split(String(search)).join(String(replacement));
        };
    }

    // 4. Array & Object helpers
    if (!Array.prototype.includes) {
        Array.prototype.includes = function (searchElement, fromIndex) {
            var len = this.length >>> 0;
            if (len === 0) return false;
            var n = fromIndex | 0;
            var k = Math.max(n >= 0 ? n : len - Math.abs(n), 0);
            while (k < len) {
                if (this[k] === searchElement || (this[k] !== this[k] && searchElement !== searchElement)) {
                    return true;
                }
                k++;
            }
            return false;
        };
    }

    if (!Array.from) {
        Array.from = function (arrayLike) {
            return Array.prototype.slice.call(arrayLike);
        };
    }

    if (typeof Object.assign !== 'function') {
        Object.assign = function (target) {
            if (target == null) {
                throw new TypeError('Cannot convert undefined or null to object');
            }
            var to = Object(target);
            for (var index = 1; index < arguments.length; index++) {
                var nextSource = arguments[index];
                if (nextSource != null) {
                    for (var nextKey in nextSource) {
                        if (Object.prototype.hasOwnProperty.call(nextSource, nextKey)) {
                            to[nextKey] = nextSource[nextKey];
                        }
                    }
                }
            }
            return to;
        };
    }

    if (!Object.values) {
        Object.values = function (obj) {
            var vals = [];
            for (var key in obj) {
                if (Object.prototype.hasOwnProperty.call(obj, key)) {
                    vals.push(obj[key]);
                }
            }
            return vals;
        };
    }

    if (!Object.entries) {
        Object.entries = function (obj) {
            var entries = [];
            for (var key in obj) {
                if (Object.prototype.hasOwnProperty.call(obj, key)) {
                    entries.push([key, obj[key]]);
                }
            }
            return entries;
        };
    }

    // 5. Lightweight window.fetch fallback via XMLHttpRequest for ultra-old browsers
    if (typeof global.fetch !== 'function' && typeof global.XMLHttpRequest === 'function' && typeof global.Promise === 'function') {
        global.fetch = function (url, options) {
            options = options || {};
            return new Promise(function (resolve, reject) {
                var xhr = new XMLHttpRequest();
                xhr.open(options.method || 'GET', url, true);
                xhr.withCredentials = options.credentials === 'include' || options.credentials === 'same-origin';

                if (options.headers) {
                    for (var h in options.headers) {
                        if (Object.prototype.hasOwnProperty.call(options.headers, h)) {
                            xhr.setRequestHeader(h, options.headers[h]);
                        }
                    }
                }

                xhr.onload = function () {
                    var status = xhr.status === 1223 ? 204 : xhr.status;
                    var body = xhr.responseText || '';
                    resolve({
                        ok: status >= 200 && status < 300,
                        status: status,
                        statusText: xhr.statusText || '',
                        url: xhr.responseURL || url,
                        redirected: false,
                        text: function () { return Promise.resolve(body); },
                        json: function () {
                            return new Promise(function (res, rej) {
                                try {
                                    res(JSON.parse(body));
                                } catch (e) {
                                    rej(e);
                                }
                            });
                        }
                    });
                };

                xhr.onerror = function () {
                    reject(new TypeError('Network request failed'));
                };

                xhr.send(options.body || null);
            });
        };
    }

    // 6. Universal navigator.mediaDevices.getUserMedia shim for legacy Android/iOS/Desktop browsers
    if (global.navigator) {
        if (!global.navigator.mediaDevices) {
            global.navigator.mediaDevices = {};
        }

        if (typeof global.navigator.mediaDevices.getUserMedia !== 'function') {
            var legacyGetUserMedia =
                global.navigator.getUserMedia ||
                global.navigator.webkitGetUserMedia ||
                global.navigator.mozGetUserMedia ||
                global.navigator.msGetUserMedia;

            if (legacyGetUserMedia && typeof global.Promise === 'function') {
                global.navigator.mediaDevices.getUserMedia = function (constraints) {
                    return new Promise(function (resolve, reject) {
                        legacyGetUserMedia.call(global.navigator, constraints, resolve, reject);
                    });
                };
            }
        }
    }

    // 7. Refresh stale login pages restored from back-forward cache (anti-419 on old mobile browsers)
    if (global.addEventListener) {
        global.addEventListener('pageshow', function (event) {
            if (event && event.persisted) {
                var hasLoginForm = document.querySelector('form[action*="/login"]');
                if (hasLoginForm) {
                    global.location.reload();
                }
            }
        });
    }
})(window);
