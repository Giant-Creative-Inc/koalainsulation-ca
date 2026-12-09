<?php
$local = ($argv[1] ?? 'local') === 'local';
$base = $local ? 'https://koala-insulation-ca.local' : 'https://example.test/ca';
$_SERVER['REQUEST_URI'] = $local ? '/testimonials' : '/ca/testimonials';
$_SERVER['REQUEST_METHOD'] = 'HEAD';
function home_url($path = '') { return $GLOBALS['base'] . $path; }
function get_header() {}
function get_footer() {}
function nocache_headers() {}
function get_template_part($part) {}
function status_header($code) { $GLOBALS['status'] = $code; }
register_shutdown_function(function () {
    if (($GLOBALS['status'] ?? null) !== 200) {
        fwrite(STDERR, "FAIL: corporate testimonials must return HTTP 200 on the site's own home URL\n");
        exit(1);
    }
    echo "PASS: corporate testimonials route on " . $GLOBALS['base'] . "\n";
});
require dirname(__DIR__, 2) . '/wp-content/themes/bricks/page-testimonials.php';
