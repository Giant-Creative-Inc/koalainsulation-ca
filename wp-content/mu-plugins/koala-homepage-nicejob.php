<?php
/**
 * Plugin Name: Koala Corporate Aggregate Reviews
 * Description: Show verified Canadian NiceJob companies in the homepage rating and review cards.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Enable aggregate reviews only on exact corporate routes, never location pages. */
function koala_corporate_nicejob_enabled()
{
    if (is_front_page()) {
        return true;
    }
    $request_path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    foreach (['testimonials', 'why-koala'] as $slug) {
        $corporate_path = rtrim((string) parse_url(home_url('/' . $slug), PHP_URL_PATH), '/');
        if (is_page($slug) && $request_path === $corporate_path) {
            return true;
        }
    }
    $services_path = (string) parse_url(home_url('/services/'), PHP_URL_PATH);
    return is_singular('service')
        && preg_match('~^' . preg_quote($services_path, '~') . '[^/]+$~', $request_path) === 1;
}

/** Reuse the homepage's provider, source filtering, visibility and scroll panel. */
function koala_corporate_testimonials_reviews($sources = '')
{
    $sources = htmlspecialchars($sources, ENT_QUOTES, 'UTF-8');
    return koala_homepage_nicejob_markup(
        '<div id="main-page-widget"><div class="nj-badge" data-source="' . $sources . '"></div></div>'
        . '<div id="main-page-stories-widget"><div class="nj-stories" data-branding="bottom"></div></div>'
    );
}

/** Leave location, service and City Page review providers unchanged. */
function koala_homepage_nicejob_setup()
{
    // WP Rocket optimizes the output after templates can change query context.
    $GLOBALS['koala_corporate_nicejob_request'] = koala_corporate_nicejob_enabled();
    if (!koala_corporate_nicejob_enabled()) {
        return;
    }
    remove_filter('bricks/frontend/render_data', 'koala_render_bricks_google_review_placeholder', 20);
    add_filter('bricks/frontend/render_data', 'koala_homepage_nicejob_markup', 21);
}
add_action('wp', 'koala_homepage_nicejob_setup');

/** Canadian companies verified against location_region and location_nicejob_id. */
function koala_homepage_nicejob_canadian_sources()
{
    return [
        '5874493730193408', // Kitchener-Waterloo, Ontario.
        '1aa5fef1-8840-48ee-bf61-ceaf243c9ab3', // London, Ontario.
        '8160e237-77ef-4496-bad4-522bcc964e54', // Halton, Ontario.
        '978635f4-9c6c-4a51-80c0-84c963a20f73', // Winnipeg, Manitoba.
        '9fc38486-1539-4ebc-8253-a6f4f06071a0', // Durham, Ontario.
        '795e7402-d694-4e04-9fbf-65cce1b08cd8', // Edmonton, Alberta.
    ];
}

/** Override the legacy US source list in both Canadian homepage widgets. */
function koala_homepage_nicejob_markup($content)
{
    if (strpos($content, 'id="main-page-widget"') === false) {
        return $content;
    }
    $sources = implode(',', koala_homepage_nicejob_canadian_sources());
    // Replace saved sources instead of falling back to the shared US account.
    $content = preg_replace_callback(
        '/(<div\b[^>]*class="nj-badge"[^>]*data-source=")[^"]*(")/',
        function ($match) use ($sources) {
            return $match[1] . $sources . $match[2];
        },
        $content,
        1
    );
    $content = preg_replace_callback(
        '/(<div\b[^>]*id="main-page-stories-widget"[^>]*>\s*<div\b[^>]*class="nj-stories"[^>]*)(>)/',
        function ($match) use ($sources) {
            $tag = preg_replace('/\s+data-(?:source|show|style)="[^"]*"/', '', $match[1]);
            return $tag . ' data-source="' . $sources . '" data-show="reviews" data-style="grid">';
        },
        $content,
        1
    );
    // The SDK must only see the aggregate widgets on a national homepage.
    $content = preg_replace(
        '/<div\b[^>]*id="local-page-(?:stories-)?widget"[^>]*>\s*<div\b[^>]*class="nj-(?:badge|stories)"[^>]*>.*?<\/div>\s*<\/div>/s',
        '',
        $content
    );
    $content = preg_replace_callback(
        '/<div\b[^>]*id="main-page-stories-widget"[^>]*>/',
        function ($match) {
            $tag = rtrim($match[0], '>');
            foreach (['tabindex' => '0', 'role' => 'region', 'aria-label' => 'Customer reviews'] as $name => $value) {
                if (strpos($tag, $name . '=') === false) {
                    $tag .= ' ' . $name . '="' . $value . '"';
                }
            }
            return $tag . '>';
        },
        $content,
        1
    );
    // Legacy location switching uses inline display rules. The national homepage
    // must keep its aggregate widgets even when a visitor has selected a location.
    return '<style id="koala-homepage-nicejob-visibility">'
        . '#main-page-widget{display:flex!important;visibility:visible!important}'
        . '.nicejob-embed-constraints:has(>#main-page-stories-widget){width:100%;max-height:none;overflow:visible;border:0}'
        . '#main-page-stories-widget{display:block!important;visibility:visible!important;width:100%;max-height:400px;overflow-y:auto;overflow-x:hidden;scrollbar-gutter:stable}'
        . '#local-page-widget,#local-page-stories-widget,#google-review-shortcode-wrapper{display:none!important}'
        . '</style>' . $content;
}

/** Use the existing SDK handle so the NiceJob plugin cannot enqueue a second copy. */
function koala_homepage_nicejob_enqueue()
{
    if (!koala_corporate_nicejob_enabled()) {
        return;
    }
    wp_deregister_script('nicejob-sdk');
    wp_enqueue_script('nicejob-sdk', 'https://cdn.nicejob.co/js/sdk.min.js?id=5874493730193408', [], null, true);
    wp_add_inline_script('nicejob-sdk', file_get_contents(__DIR__ . '/koala-canadian-review-dedup.js'), 'before');
}
add_action('wp_enqueue_scripts', 'koala_homepage_nicejob_enqueue', 1003);

/** Keep the vendor SDK URL and account ID intact through WP Rocket. */
function koala_homepage_nicejob_exclusions($excluded)
{
    // Rocket can read exclusions before WordPress resolves the page query.
    $path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $corporate_path = rtrim((string) parse_url(home_url('/testimonials'), PHP_URL_PATH), '/');
    if ($path === $corporate_path || !empty($GLOBALS['koala_corporate_nicejob_request']) || koala_corporate_nicejob_enabled()) {
        $excluded[] = 'cdn.nicejob.co/js/sdk.min.js';
        $excluded[] = 'koalaCanadianReviewDedup';
    }
    return $excluded;
}
add_filter('rocket_exclude_js', 'koala_homepage_nicejob_exclusions');
add_filter('rocket_exclude_defer_js', 'koala_homepage_nicejob_exclusions');
add_filter('rocket_delay_js_exclusions', 'koala_homepage_nicejob_exclusions');

add_filter('rocket_minify_excluded_external_js', 'koala_homepage_nicejob_exclusions');
