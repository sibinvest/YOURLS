<?php

/**
 * Info & stats helper functions (includes/functions-infos.php)
 *
 * These functions build the data and markup used by the stats pages
 * (Google Charts maps, pies and line graphs) and a few generic helpers.
 * They had no test coverage, hence this test case.
 *
 * @group infos
 * @group stats
 */
class Infos_Tests extends PHPUnit_Framework_TestCase {

    /**
     * Number of days in a month for regular (non leap) years
     */
    public function test_days_in_month_regular_year() {
        // 2001 is not a leap year
        $expected = array(
            1 => 31, 2 => 28, 3 => 31, 4 => 30,  5 => 31,  6 => 30,
            7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31,
        );
        foreach ( $expected as $month => $days ) {
            $this->assertEquals( $days, yourls_days_in_month( $month, 2001 ) );
        }
    }

    /**
     * February length depends on leap year rules
     */
    public function test_days_in_month_february_leap_years() {
        $this->assertEquals( 29, yourls_days_in_month( 2, 2004 ) ); // divisible by 4
        $this->assertEquals( 29, yourls_days_in_month( 2, 2000 ) ); // divisible by 400
        $this->assertEquals( 28, yourls_days_in_month( 2, 1900 ) ); // divisible by 100 but not 400
        $this->assertEquals( 28, yourls_days_in_month( 2, 2001 ) ); // not divisible by 4
    }

    /**
     * Extracting the domain (host) part of a URL
     */
    public function test_get_domain() {
        $this->assertEquals( 'example.com',   yourls_get_domain( 'http://example.com/some/path?q=1' ) );
        $this->assertEquals( 'sub.example.com', yourls_get_domain( 'https://sub.example.com/' ) );
        // No scheme: parse_url puts everything in "path", which is used as host fallback
        $this->assertEquals( 'example.com/path', yourls_get_domain( 'example.com/path' ) );
        $this->assertEquals( '',                 yourls_get_domain( '' ) );
    }

    /**
     * Domain with the scheme kept in front
     */
    public function test_get_domain_with_scheme() {
        $this->assertEquals( 'http://example.com',  yourls_get_domain( 'http://example.com/path', true ) );
        $this->assertEquals( 'https://example.com', yourls_get_domain( 'https://example.com', true ) );
        // A scheme-less URL has no scheme to prepend even if asked (whole string is the path)
        $this->assertEquals( 'example.com/path', yourls_get_domain( 'example.com/path', true ) );
    }

    /**
     * Favicon URL is built from the domain and served through Google
     */
    public function test_get_favicon_url() {
        $this->assertEquals(
            '//www.google.com/s2/favicons?domain=example.com',
            yourls_get_favicon_url( 'http://example.com/some/path' )
        );
    }

    /**
     * Data below the 0-100 range is left untouched
     */
    public function test_scale_data_no_scaling_needed() {
        $data = array( 'a' => 5, 'b' => 42, 'c' => 100 );
        $this->assertSame( $data, yourls_scale_data( $data ) );
    }

    /**
     * Data with a max above 100 is scaled down to a 0-100 range
     */
    public function test_scale_data_scales_down() {
        $data     = array( 'a' => 50, 'b' => 200, 'c' => 100 );
        $expected = array( 'a' => 25, 'b' => 100, 'c' => 50 );
        $this->assertSame( $expected, yourls_scale_data( $data ) );
    }

    /**
     * Small arrays are returned untouched by granularity
     */
    public function test_array_granularity_below_grain() {
        $array = array( 1, 2, 3, 4, 5 );
        $this->assertSame( $array, yourls_array_granularity( $array, 100 ) );
    }

    /**
     * Granularity keeps roughly every $step-th item (plus the max value)
     */
    public function test_array_granularity_reduces_and_preserves_max() {
        $array  = array( 0, 1, 2, 3, 4, 5, 6, 7, 8, 9 );
        // count 10, grain 5 => step 2 : keep even iterations (keys 1,3,5,7,9)
        $result = yourls_array_granularity( $array, 5 );
        $this->assertSame( array( 1 => 1, 3 => 3, 5 => 5, 7 => 7, 9 => 9 ), $result );
        // The max value (9) is always preserved
        $this->assertContains( 9, $result );
    }

    /**
     * With preserve_max = false the max is not specifically kept
     */
    public function test_array_granularity_without_preserve_max() {
        $array  = array( 9, 1, 2, 3, 4, 5, 6, 7, 8, 0 );
        $result = yourls_array_granularity( $array, 5, false );
        // Only keys where iteration index % step == 0 remain (keys 1,3,5,7,9)
        $this->assertSame( array( 1, 3, 5, 7, 0 ), array_values( $result ) );
        $this->assertArrayNotHasKey( 0, $result );
    }

    /**
     * Finding the best (highest) day in a list
     */
    public function test_stats_get_best_day() {
        $list = array(
            'Aug 12, 2012' => 10,
            'Aug 13, 2012' => 99,
            'Aug 14, 2012' => 42,
        );
        $best = yourls_stats_get_best_day( $list );
        $this->assertEquals( 'Aug 13, 2012', $best['day'] );
        $this->assertEquals( 99, $best['max'] );
    }

    /**
     * An empty date range yields an empty list
     */
    public function test_build_list_of_days_empty() {
        $this->assertSame( array(), yourls_build_list_of_days( array() ) );
    }

    /**
     * Build a continuous list of days from a sparse date array
     */
    public function test_build_list_of_days() {
        $dates = array(
            2009 => array(
                '08' => array( 29 => 15, 30 => 5 ),
                '09' => array( '02' => 3, '03' => 5, '04' => 2, '05' => 99 ),
            ),
        );
        $result = yourls_build_list_of_days( $dates );

        $this->assertArrayHasKey( 'list_of_days',   $result );
        $this->assertArrayHasKey( 'list_of_months', $result );
        $this->assertArrayHasKey( 'list_of_years',  $result );

        // From Aug 29 to Sep 05, 2009: 3 days of August + 5 days of September
        $this->assertCount( 8, $result['list_of_days'] );
        $this->assertSame( array( '08' => '08', '09' => '09' ), $result['list_of_months'] );
        $this->assertSame( array( '2009' => '2009' ), $result['list_of_years'] );

        // Known values are kept, missing days default to 0
        $this->assertEquals( 15, $result['list_of_days']['Aug 29, 2009'] );
        $this->assertEquals( 5,  $result['list_of_days']['Aug 30, 2009'] );
        $this->assertEquals( 0,  $result['list_of_days']['Aug 31, 2009'] );
        $this->assertEquals( 3,  $result['list_of_days']['Sep 02, 2009'] );
        $this->assertEquals( 99, $result['list_of_days']['Sep 05, 2009'] );
    }

    /**
     * Turning a PHP array into a Google DataTable JS snippet
     */
    public function test_google_array_to_data_table() {
        $data = array( 'Country' => 'Hits', 'US' => 10, 'FR' => 5 );
        $js   = yourls_google_array_to_data_table( $data );

        $this->assertContains( 'google.visualization.arrayToDataTable([', $js );
        $this->assertContains( "['Country','Hits']", $js );
        $this->assertContains( "['US',10]", $js );
        $this->assertContains( "['FR',5]", $js );
        $this->assertContains( ']);', $js );
        // No trailing comma before the closing bracket
        $this->assertNotContains( "],\n]);", $js );
    }

    /**
     * The generated visualization JS wraps data, options and the target div
     */
    public function test_google_viz_code() {
        $data    = "var data = [];";
        $options = array( 'width' => 430, 'legend' => 'none' );
        $code    = yourls_google_viz_code( 'LineChart', $data, $options, 'myid' );

        $this->assertContains( '<script id="yourls_graphmyid"', $code );
        $this->assertContains( 'function yourls_graphmyid()', $code );
        $this->assertContains( $data, $code );
        $this->assertContains( "'width': 430", $code );   // numeric value kept bare
        $this->assertContains( "'legend': \"none\"", $code ); // string value quoted
        $this->assertContains( 'new google.visualization.LineChart(', $code );
        $this->assertContains( "getElementById('visualization_myid')", $code );
        $this->assertContains( '<div id="visualization_myid">', $code );
    }

    /**
     * The stats line graph echoes a script block built from the values
     */
    public function test_stats_line_output() {
        ob_start();
        yourls_stats_line( array( 5, 10, 15 ), 'lineid' );
        $output = ob_get_clean();

        $this->assertContains( 'yourls_graphlineid', $output );
        $this->assertContains( 'new google.visualization.LineChart(', $output );
    }

    /**
     * The stats pie echoes a PieChart script block
     */
    public function test_stats_pie_output() {
        ob_start();
        yourls_stats_pie( array( 'FR' => 10, 'US' => 5 ), 10, '340x220', 'pieid' );
        $output = ob_get_clean();

        $this->assertContains( 'yourls_graphpieid', $output );
        $this->assertContains( 'new google.visualization.PieChart(', $output );
    }

    /**
     * The countries map echoes a GeoChart script block
     */
    public function test_stats_countries_map_output() {
        ob_start();
        yourls_stats_countries_map( array( 'FR' => 10, 'US' => 5 ), 'mapid' );
        $output = ob_get_clean();

        $this->assertContains( 'yourls_graphmapid', $output );
        $this->assertContains( 'new google.visualization.GeoChart(', $output );
    }

}
