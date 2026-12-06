/* VELTREX — optional analytics hook. No third-party trackers bundled.
   If `data-id` is provided, you can wire your analytics provider here. */
(function () {
    'use strict';
    var el = document.currentScript;
    var id = el ? el.getAttribute('data-id') : null;
    if (!id) return;
    // Intentionally no-op: integrate your provider without weakening CSP.
    window.VTX_ANALYTICS_ID = id;
})();
