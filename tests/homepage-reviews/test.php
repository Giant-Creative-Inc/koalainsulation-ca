<?php
$front = false;
$corporate_page = false;
$test_home = 'https://example.test/ca';
$hooks = $removed = $scripts = [];
function add_action(...$args) { $GLOBALS['hooks'][] = $args; }
function add_filter(...$args) { $GLOBALS['hooks'][] = $args; }
function remove_filter(...$args) { $GLOBALS['removed'][] = $args; }
function is_front_page() { return $GLOBALS['front']; }
function is_page($slug) { return ($slug === 'testimonials' && $GLOBALS['corporate_page']) || ($slug === 'why-koala' && !empty($GLOBALS['why_page'])); }
function is_singular($type) { return ($GLOBALS['singular_type'] ?? '') === $type; }
function home_url($path = '') { return $GLOBALS['test_home'] . $path; }
function wp_deregister_script($handle) { unset($GLOBALS['scripts'][$handle]); }
function wp_enqueue_script($handle, $src, ...$args) { $GLOBALS['scripts'][$handle] = $src; }
function wp_add_inline_script($handle, $script, $position) { $GLOBALS["inline_scripts"][$handle] = [$script, $position]; }
function check($value, $message) { if (!$value) throw new RuntimeException($message); }
define('ABSPATH', __DIR__);
$plugin = dirname(__DIR__, 2) . '/wp-content/mu-plugins/koala-homepage-nicejob.php';
check(file_exists($plugin), 'Homepage NiceJob integration is missing');
require $plugin;
koala_homepage_nicejob_setup();
check(!$removed, 'Other pages must keep their Google reviews filter');
koala_homepage_nicejob_enqueue();
check(!$scripts, 'Other pages must not load the national SDK');
check(koala_homepage_nicejob_exclusions(['existing.js']) === ['existing.js'], 'Other pages must keep optimization settings');
$front = true;
check(in_array('cdn.nicejob.co/js/sdk.min.js', koala_homepage_nicejob_exclusions([]), true), 'Homepage SDK must retain its account query and initialize reliably');
koala_homepage_nicejob_setup();
check($removed[0][0] === 'bricks/frontend/render_data', 'Homepage must stop the Google replacement');
$html = '<h2>Reviews</h2><div id="main-page-widget"><div class="nj-badge" data-source="123,456"></div></div><div id="main-page-stories-widget"><div class="nj-stories" data-branding="bottom"></div></div><div id="local-page-stories-widget"><div class="nj-stories"></div></div><div id="google-review-shortcode-wrapper"></div>';
$result = koala_homepage_nicejob_markup($html);
$canadian_sources = ['5874493730193408', '1aa5fef1-8840-48ee-bf61-ceaf243c9ab3', '8160e237-77ef-4496-bad4-522bcc964e54', '978635f4-9c6c-4a51-80c0-84c963a20f73', '9fc38486-1539-4ebc-8253-a6f4f06071a0', '795e7402-d694-4e04-9fbf-65cce1b08cd8'];
$canadian_source_list = implode(',', $canadian_sources);
check(str_contains($result, 'class="nj-badge" data-source="' . $canadian_source_list . '"'), 'Canadian rating must use only the six verified Canadian companies');
check(str_contains($result, 'data-branding="bottom" data-source="' . $canadian_source_list . '"'), 'Canadian cards must use the same Canadian sources as the badge');
check(!str_contains($result, 'data-source="123,456"'), 'Saved legacy company lists must not leak into Canadian reviews');
check(str_contains($result, 'data-show="reviews"'), 'Stories must explicitly request review cards rather than the default story feed');
check(!str_contains($result, 'id="local-page-stories-widget"'), 'Homepage must expose only one stories widget to the SDK');
check(str_contains($result, '#main-page-widget{display:flex!important'), 'Aggregate badge must remain visible after location selection');
check(str_contains($result, 'max-height:400px;overflow-y:auto;overflow-x:hidden'), 'Review cards must stay in a short scrollable panel');
check(str_contains($result, 'tabindex="0" role="region" aria-label="Customer reviews"'), 'Scrollable reviews must be reachable by keyboard');
check(str_contains($result, '#google-review-shortcode-wrapper'), 'Google placeholder must be hidden on homepage');
check(koala_homepage_nicejob_markup('<header>Header</header>') === '<header>Header</header>', 'Unrelated render areas must stay unchanged');
$us_html = str_replace('123,456', '5343641076236288,6112224302596096,6069682734366720', $html);
$canada_result = koala_homepage_nicejob_markup($us_html);
foreach (['5343641076236288', '6112224302596096', '6069682734366720'] as $us_id) {
    check(!str_contains($canada_result, $us_id), 'US company IDs must not appear in the Canadian widget markup');
}
koala_homepage_nicejob_enqueue();
check(count($scripts) === 1 && str_contains($scripts['nicejob-sdk'], 'id=5874493730193408'), 'Homepage must enqueue one Canadian company SDK');
echo "PASS: Canadian-only badge, cards, SDK, scrolling and non-homepage isolation\n";

$front = false;
$corporate_page = true;
$_SERVER['REQUEST_URI'] = '/ca/testimonials/?preview=1';
check(koala_corporate_nicejob_enabled(), 'Corporate testimonial page must enable the aggregate integration');
$corporate_markup = koala_corporate_testimonials_reviews('5343641076236288,6069682734366720,6112224302596096');
check(str_contains($corporate_markup, 'id="main-page-widget"'), 'Corporate testimonials must render the aggregate badge');
check(str_contains($corporate_markup, 'id="main-page-stories-widget"'), 'Corporate testimonials must render the scrollable cards');
check(!str_contains($corporate_markup, 'hidden class="nj-'), 'Corporate widgets must be visible');
$_SERVER['REQUEST_URI'] = '/ca/london/testimonials';
check(!koala_corporate_nicejob_enabled(), 'Location testimonial URLs must retain their own review provider');
$_SERVER['REQUEST_URI'] = '/ca/testimonials/';
$corporate_page = false;
check(!koala_corporate_nicejob_enabled(), 'Unrelated pages must not activate corporate reviews by URL alone');
echo "PASS: corporate testimonial integration and location page isolation\n";
check(!str_contains($corporate_markup, '5343641076236288'), 'Canadian corporate testimonials must not include US review sources');
check(str_contains($corporate_markup, '978635f4-9c6c-4a51-80c0-84c963a20f73'), 'Canadian corporate testimonials must include Canadian sources');

$corporate_page = true;
$_SERVER["REQUEST_URI"] = "/ca/testimonials";
koala_homepage_nicejob_setup();
$corporate_page = false;
check(in_array("cdn.nicejob.co/js/sdk.min.js", koala_homepage_nicejob_exclusions([]), true), "Late optimization must retain exclusions after template query context changes");

$GLOBALS["koala_corporate_nicejob_request"] = false;
check(in_array("cdn.nicejob.co/js/sdk.min.js", koala_homepage_nicejob_exclusions([]), true), "Early Rocket settings must exclude the SDK before the query exists on the exact corporate URL");

check(in_array(["rocket_minify_excluded_external_js", "koala_homepage_nicejob_exclusions"], $hooks, true), "External SDK minification must be explicitly excluded");

check(str_contains($GLOBALS["inline_scripts"]["nicejob-sdk"][0] ?? "", "koalaCanadianReviewDedup"), "Corporate feeds must install pagination deduplication");
check($GLOBALS["inline_scripts"]["nicejob-sdk"][1] === "before", "Deduplication must watch before vendor cards arrive");

$front = $corporate_page = false;
$GLOBALS['singular_type'] = 'service';
$_SERVER['REQUEST_URI'] = parse_url(home_url('/services/insulation-removal-services'), PHP_URL_PATH);
check(koala_corporate_nicejob_enabled(), 'Corporate service reviews must use the aggregate integration');
$_SERVER['REQUEST_URI'] = parse_url(home_url('/london/services/insulation-removal'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Location services must preserve their review provider');
$_SERVER['REQUEST_URI'] = parse_url(home_url('/services/nested/invalid'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Nested routes must not be treated as corporate services');
$GLOBALS['singular_type'] = 'location-service';
$_SERVER['REQUEST_URI'] = parse_url(home_url('/services/insulation-removal-services'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Location-service queries must not activate aggregate reviews');
$GLOBALS['singular_type'] = '';
$GLOBALS['why_page'] = true;
$_SERVER['REQUEST_URI'] = parse_url(home_url('/why-koala'), PHP_URL_PATH);
check(koala_corporate_nicejob_enabled(), 'Corporate Why Koala reviews must use the aggregate integration');
$_SERVER['REQUEST_URI'] = parse_url(home_url('/london/why-koala'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Location Why Koala pages must preserve their review provider');
echo "PASS: corporate service and Why Koala scope with location isolation\n";
