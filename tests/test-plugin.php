<?php
/**
 * Plugin Test Suite
 * 
 * Run with: php tests/test-plugin.php
 * 
 * @package Lottery_Results
 */

// Colors for terminal output
define('GREEN', "\033[32m");
define('RED', "\033[31m");
define('YELLOW', "\033[33m");
define('CYAN', "\033[36m");
define('RESET', "\033[0m");

class LR_Plugin_Tests {
    
    private $passed = 0;
    private $failed = 0;
    private $warnings = 0;
    private $plugin_dir;
    
    public function __construct() {
        $this->plugin_dir = dirname(__DIR__);
    }
    
    /**
     * Run all tests
     */
    public function run() {
        echo CYAN . "\n╔══════════════════════════════════════════════════════════════╗\n";
        echo "║          LOTTERY RESULTS PLUGIN - QA TEST SUITE             ║\n";
        echo "╚══════════════════════════════════════════════════════════════╝\n" . RESET;
        
        $this->test_php_syntax();
        $this->test_required_files();
        $this->test_security_files();
        $this->test_plugin_header();
        $this->test_version_consistency();
        $this->test_text_domain();
        $this->test_external_resources();
        $this->test_security_checks();
        $this->test_sql_preparation();
        $this->test_nonce_usage();
        $this->test_capability_checks();
        $this->test_escape_functions();
        $this->test_sanitization();
        $this->test_class_structure();
        $this->test_shortcode_registration();
        $this->test_rest_api_structure();
        $this->test_css_responsiveness();
        $this->test_js_quality();
        
        $this->print_summary();
    }
    
    /**
     * Test PHP syntax in all files
     */
    private function test_php_syntax() {
        $this->section("PHP Syntax Check");
        
        $php_files = $this->get_files('*.php');
        $all_passed = true;
        
        foreach ($php_files as $file) {
            $output = shell_exec("php -l \"$file\" 2>&1");
            if (strpos($output, 'No syntax errors') === false) {
                $this->fail("Syntax error in: " . basename($file));
                $all_passed = false;
            }
        }
        
        if ($all_passed) {
            $this->pass("All " . count($php_files) . " PHP files passed syntax check");
        }
    }
    
    /**
     * Test required files exist
     */
    private function test_required_files() {
        $this->section("Required Files");
        
        $required = [
            'lottery-results.php' => 'Main plugin file',
            'LICENSE' => 'GPL License file',
            'readme.txt' => 'WordPress readme',
            'uninstall.php' => 'Uninstall handler',
            'languages/lottery-results.pot' => 'Translation template',
            'includes/class-database.php' => 'Database class',
            'includes/class-admin.php' => 'Admin class',
            'includes/class-shortcodes.php' => 'Shortcodes class',
            'includes/class-api.php' => 'REST API class',
            'includes/class-lottery-type.php' => 'Lottery Type model',
            'includes/class-lottery-result.php' => 'Lottery Result model',
            'public/css/vendor/jquery-ui.min.css' => 'Local jQuery UI CSS',
        ];
        
        foreach ($required as $file => $desc) {
            $path = $this->plugin_dir . '/' . $file;
            if (file_exists($path)) {
                $this->pass("$desc ($file)");
            } else {
                $this->fail("Missing: $desc ($file)");
            }
        }
    }
    
    /**
     * Test security index.php files
     */
    private function test_security_files() {
        $this->section("Security Files (index.php)");
        
        $dirs = [
            'includes',
            'admin',
            'admin/css',
            'admin/js',
            'admin/views',
            'public',
            'public/css',
            'public/js',
            'public/css/vendor',
            'languages',
        ];
        
        $all_present = true;
        foreach ($dirs as $dir) {
            $path = $this->plugin_dir . '/' . $dir . '/index.php';
            if (!file_exists($path)) {
                $this->fail("Missing index.php in: $dir");
                $all_present = false;
            }
        }
        
        if ($all_present) {
            $this->pass("All directories have index.php protection");
        }
    }
    
    /**
     * Test plugin header requirements
     */
    private function test_plugin_header() {
        $this->section("Plugin Header");
        
        $content = file_get_contents($this->plugin_dir . '/lottery-results.php');
        
        $required_headers = [
            'Plugin Name' => '/Plugin Name:\s*(.+)/i',
            'Version' => '/Version:\s*(\d+\.\d+\.\d+)/i',
            'Text Domain' => '/Text Domain:\s*lottery-results/i',
            'License' => '/License:\s*GPL/i',
            'Requires at least' => '/Requires at least:\s*(\d+\.\d+)/i',
            'Requires PHP' => '/Requires PHP:\s*(\d+\.\d+)/i',
        ];
        
        foreach ($required_headers as $name => $pattern) {
            if (preg_match($pattern, $content, $matches)) {
                $value = isset($matches[1]) ? $matches[1] : 'Found';
                $this->pass("$name: $value");
            } else {
                $this->fail("Missing header: $name");
            }
        }
    }
    
    /**
     * Test version consistency across files
     */
    private function test_version_consistency() {
        $this->section("Version Consistency");
        
        $main_content = file_get_contents($this->plugin_dir . '/lottery-results.php');
        $readme_content = file_get_contents($this->plugin_dir . '/readme.txt');
        
        // Get versions
        preg_match('/Version:\s*(\d+\.\d+\.\d+)/i', $main_content, $header_match);
        preg_match("/define\s*\(\s*'LR_VERSION'\s*,\s*'(\d+\.\d+\.\d+)'/", $main_content, $constant_match);
        preg_match('/Stable tag:\s*(\d+\.\d+\.\d+)/i', $readme_content, $readme_match);
        
        $header_ver = $header_match[1] ?? 'NOT FOUND';
        $constant_ver = $constant_match[1] ?? 'NOT FOUND';
        $readme_ver = $readme_match[1] ?? 'NOT FOUND';
        
        if ($header_ver === $constant_ver && $header_ver === $readme_ver) {
            $this->pass("All versions match: $header_ver");
        } else {
            $this->fail("Version mismatch - Header: $header_ver, Constant: $constant_ver, Readme: $readme_ver");
        }
    }
    
    /**
     * Test text domain usage
     */
    private function test_text_domain() {
        $this->section("Text Domain Usage");
        
        $php_files = $this->get_files('*.php', ['tests']);
        $correct_domain = 0;
        $wrong_domain = [];
        
        foreach ($php_files as $file) {
            $content = file_get_contents($file);
            
            // Check for translation functions with wrong domain
            if (preg_match_all("/__\s*\([^,]+,\s*['\"]([^'\"]+)['\"]\s*\)/", $content, $matches)) {
                foreach ($matches[1] as $domain) {
                    if ($domain === 'lottery-results') {
                        $correct_domain++;
                    } else {
                        $wrong_domain[] = basename($file) . " uses '$domain'";
                    }
                }
            }
        }
        
        if (empty($wrong_domain)) {
            $this->pass("All $correct_domain translation calls use correct domain");
        } else {
            foreach ($wrong_domain as $issue) {
                $this->fail($issue);
            }
        }
    }
    
    /**
     * Test for external resources (CDN)
     */
    private function test_external_resources() {
        $this->section("External Resources (CDN)");
        
        $php_files = $this->get_files('*.php', ['tests']);
        $cdn_patterns = [
            'code.jquery.com',
            'cdnjs.cloudflare.com',
            'googleapis.com/ajax',
            'cdn.jsdelivr.net',
            'unpkg.com',
            'maxcdn.bootstrapcdn.com',
        ];
        
        $found_cdn = [];
        foreach ($php_files as $file) {
            $content = file_get_contents($file);
            foreach ($cdn_patterns as $pattern) {
                if (strpos($content, $pattern) !== false) {
                    $found_cdn[] = basename($file) . " references $pattern";
                }
            }
        }
        
        if (empty($found_cdn)) {
            $this->pass("No external CDN resources found");
        } else {
            foreach ($found_cdn as $issue) {
                $this->fail($issue);
            }
        }
    }
    
    /**
     * Test security checks (ABSPATH)
     */
    private function test_security_checks() {
        $this->section("Security - ABSPATH Checks");
        
        $php_files = $this->get_files('*.php', ['tests', 'public/css/vendor']);
        $missing_check = [];
        
        foreach ($php_files as $file) {
            $content = file_get_contents($file);
            $basename = basename($file);
            
            // Skip index.php files (they're minimal)
            if ($basename === 'index.php') continue;
            
            // Check for ABSPATH or WP_UNINSTALL_PLUGIN
            if (strpos($content, 'ABSPATH') === false && strpos($content, 'WP_UNINSTALL_PLUGIN') === false) {
                $missing_check[] = $basename;
            }
        }
        
        if (empty($missing_check)) {
            $this->pass("All PHP files have security checks");
        } else {
            foreach ($missing_check as $file) {
                $this->fail("Missing ABSPATH check in: $file");
            }
        }
    }
    
    /**
     * Test SQL preparation usage
     */
    private function test_sql_preparation() {
        $this->section("SQL Security - Prepared Statements");
        
        $files = [
            'includes/class-database.php',
            'includes/class-lottery-type.php',
            'includes/class-lottery-result.php',
        ];
        
        foreach ($files as $file) {
            $path = $this->plugin_dir . '/' . $file;
            if (!file_exists($path)) continue;
            
            $content = file_get_contents($path);
            
            // Check for direct queries without prepare
            $unsafe_patterns = [
                '/\$wpdb->query\s*\(\s*["\']SELECT/i',
                '/\$wpdb->get_results\s*\(\s*["\']SELECT.*WHERE.*\$_/i',
            ];
            
            $is_safe = true;
            foreach ($unsafe_patterns as $pattern) {
                if (preg_match($pattern, $content)) {
                    $this->fail("Potential unsafe query in: " . basename($file));
                    $is_safe = false;
                }
            }
            
            // Check for prepared statements
            if (strpos($content, '$wpdb->prepare') !== false) {
                $this->pass(basename($file) . " uses prepared statements");
            }
        }
    }
    
    /**
     * Test nonce usage in forms
     */
    private function test_nonce_usage() {
        $this->section("Security - Nonce Verification");
        
        // Check view files for nonce fields
        $view_files = glob($this->plugin_dir . '/admin/views/*.php');
        $nonce_fields = 0;
        foreach ($view_files as $file) {
            $content = file_get_contents($file);
            $nonce_fields += preg_match_all('/wp_nonce_field\s*\(/', $content);
        }
        
        // Check admin class for verification
        $admin_file = $this->plugin_dir . '/includes/class-admin.php';
        $admin_content = file_get_contents($admin_file);
        $nonce_checks = preg_match_all('/check_admin_referer\s*\(/', $admin_content);
        $nonce_verify = preg_match_all('/wp_verify_nonce\s*\(/', $admin_content);
        
        if ($nonce_fields > 0) {
            $this->pass("Found $nonce_fields wp_nonce_field() calls in views");
        } else {
            $this->fail("No wp_nonce_field() found in admin views");
        }
        
        $total_checks = $nonce_checks + $nonce_verify;
        if ($total_checks > 0) {
            $this->pass("Found $total_checks nonce verification calls");
        } else {
            $this->fail("No nonce verification found");
        }
    }
    
    /**
     * Test capability checks
     */
    private function test_capability_checks() {
        $this->section("Security - Capability Checks");
        
        $admin_file = $this->plugin_dir . '/includes/class-admin.php';
        $content = file_get_contents($admin_file);
        
        $cap_checks = preg_match_all('/current_user_can\s*\(/', $content);
        
        if ($cap_checks >= 3) {
            $this->pass("Found $cap_checks capability checks");
        } else {
            $this->warn("Only $cap_checks capability checks found (recommend more)");
        }
    }
    
    /**
     * Test escape functions usage
     */
    private function test_escape_functions() {
        $this->section("Output Escaping");
        
        $view_files = glob($this->plugin_dir . '/admin/views/*.php');
        
        foreach ($view_files as $file) {
            $content = file_get_contents($file);
            $basename = basename($file);
            
            // Count escape functions
            $esc_html = preg_match_all('/esc_html[_e]?\s*\(/', $content);
            $esc_attr = preg_match_all('/esc_attr[_e]?\s*\(/', $content);
            $esc_url = preg_match_all('/esc_url\s*\(/', $content);
            
            $total = $esc_html + $esc_attr + $esc_url;
            
            if ($total > 10) {
                $this->pass("$basename: $total escape functions used");
            } else {
                $this->warn("$basename: only $total escape functions (verify manually)");
            }
        }
    }
    
    /**
     * Test input sanitization
     */
    private function test_sanitization() {
        $this->section("Input Sanitization");
        
        $admin_file = $this->plugin_dir . '/includes/class-admin.php';
        $content = file_get_contents($admin_file);
        
        $sanitize_funcs = [
            'sanitize_text_field',
            'sanitize_title',
            'sanitize_hex_color',
            'absint',
            'wp_kses',
        ];
        
        foreach ($sanitize_funcs as $func) {
            $count = preg_match_all("/$func\s*\(/", $content);
            if ($count > 0) {
                $this->pass("$func() used $count times");
            }
        }
    }
    
    /**
     * Test class structure
     */
    private function test_class_structure() {
        $this->section("Class Structure");
        
        $classes = [
            'includes/class-database.php' => 'LR_Database',
            'includes/class-lottery-type.php' => 'LR_Lottery_Type',
            'includes/class-lottery-result.php' => 'LR_Lottery_Result',
            'includes/class-admin.php' => 'LR_Admin',
            'includes/class-shortcodes.php' => 'LR_Shortcodes',
            'includes/class-api.php' => 'LR_REST_API',
        ];
        
        foreach ($classes as $file => $class) {
            $path = $this->plugin_dir . '/' . $file;
            if (!file_exists($path)) {
                $this->fail("Missing file: $file");
                continue;
            }
            
            $content = file_get_contents($path);
            
            if (strpos($content, "class $class") !== false) {
                $this->pass("$class defined in $file");
            } else {
                $this->fail("$class not found in $file");
            }
            
            // Check for singleton pattern where expected
            if (in_array($class, ['LR_Database', 'LR_Lottery_Type', 'LR_Lottery_Result', 'LR_Admin', 'LR_Shortcodes'])) {
                if (strpos($content, 'get_instance') !== false) {
                    $this->pass("$class uses singleton pattern");
                }
            }
        }
    }
    
    /**
     * Test shortcode registration
     */
    private function test_shortcode_registration() {
        $this->section("Shortcode Registration");
        
        $content = file_get_contents($this->plugin_dir . '/includes/class-shortcodes.php');
        
        $shortcodes = [
            'lottery_balls',
            'lottery_table',
            'lottery_all_results',
            'lottery_latest_results',  // Legacy
            'lottery_results_table',   // Legacy
        ];
        
        foreach ($shortcodes as $shortcode) {
            if (strpos($content, "'$shortcode'") !== false) {
                $this->pass("Shortcode registered: [$shortcode]");
            } else {
                $this->warn("Shortcode not found: [$shortcode]");
            }
        }
    }
    
    /**
     * Test REST API structure
     */
    private function test_rest_api_structure() {
        $this->section("REST API Structure");
        
        $content = file_get_contents($this->plugin_dir . '/includes/class-api.php');
        
        $endpoints = [
            '/types' => 'GET lottery types',
            '/results' => 'GET/POST results',
        ];
        
        foreach ($endpoints as $endpoint => $desc) {
            if (strpos($content, $endpoint) !== false) {
                $this->pass("Endpoint: $endpoint ($desc)");
            } else {
                $this->fail("Missing endpoint: $endpoint");
            }
        }
        
        // Check for API key validation
        if (strpos($content, 'X-API-Key') !== false) {
            $this->pass("API key authentication implemented");
        } else {
            $this->fail("API key authentication missing");
        }
        
        // Check for rate limiting
        if (strpos($content, 'rate_limit') !== false) {
            $this->pass("Rate limiting implemented");
        } else {
            $this->warn("Rate limiting not found");
        }
    }
    
    /**
     * Test CSS responsiveness
     */
    private function test_css_responsiveness() {
        $this->section("CSS Responsiveness");
        
        $css_files = [
            'public/css/public-styles.css',
            'admin/css/admin-styles.css',
        ];
        
        foreach ($css_files as $file) {
            $path = $this->plugin_dir . '/' . $file;
            if (!file_exists($path)) continue;
            
            $content = file_get_contents($path);
            
            // Check for media queries
            $media_queries = preg_match_all('/@media\s*\(/', $content);
            
            if ($media_queries >= 2) {
                $this->pass(basename($file) . ": $media_queries responsive breakpoints");
            } else {
                $this->warn(basename($file) . ": only $media_queries breakpoints");
            }
            
            // Check for CSS variables
            if (strpos($content, '--lr-') !== false) {
                $this->pass(basename($file) . " uses CSS custom properties");
            }
        }
    }
    
    /**
     * Test JavaScript quality
     */
    private function test_js_quality() {
        $this->section("JavaScript Quality");
        
        $js_file = $this->plugin_dir . '/admin/js/admin-scripts.js';
        $content = file_get_contents($js_file);
        
        // Check for strict mode
        if (strpos($content, "'use strict'") !== false) {
            $this->pass("Uses strict mode");
        } else {
            $this->warn("Strict mode not found");
        }
        
        // Check for jQuery noConflict pattern
        if (preg_match('/\(function\s*\(\s*\$\s*\)/', $content)) {
            $this->pass("Uses jQuery noConflict wrapper");
        } else {
            $this->warn("jQuery noConflict wrapper not found");
        }
        
        // Check for document ready
        if (strpos($content, '$(document).ready') !== false || strpos($content, 'jQuery(document).ready') !== false) {
            $this->pass("Uses document ready");
        }
    }
    
    // =========================================
    // Helper Methods
    // =========================================
    
    private function get_files($pattern, $exclude = []) {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->plugin_dir)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && fnmatch($pattern, $file->getFilename())) {
                $skip = false;
                foreach ($exclude as $exc) {
                    if (strpos($file->getPathname(), $exc) !== false) {
                        $skip = true;
                        break;
                    }
                }
                if (!$skip) {
                    $files[] = $file->getPathname();
                }
            }
        }
        
        return $files;
    }
    
    private function section($title) {
        echo "\n" . YELLOW . "[$title]" . RESET . "\n";
    }
    
    private function pass($message) {
        echo GREEN . "  ✓ " . RESET . "$message\n";
        $this->passed++;
    }
    
    private function fail($message) {
        echo RED . "  ✗ " . RESET . "$message\n";
        $this->failed++;
    }
    
    private function warn($message) {
        echo YELLOW . "  ⚠ " . RESET . "$message\n";
        $this->warnings++;
    }
    
    private function print_summary() {
        echo "\n" . CYAN . "═══════════════════════════════════════════════════════════════\n";
        echo "                         TEST SUMMARY                           \n";
        echo "═══════════════════════════════════════════════════════════════\n" . RESET;
        echo GREEN . "  Passed:   " . RESET . $this->passed . "\n";
        echo RED . "  Failed:   " . RESET . $this->failed . "\n";
        echo YELLOW . "  Warnings: " . RESET . $this->warnings . "\n";
        echo CYAN . "═══════════════════════════════════════════════════════════════\n" . RESET;
        
        if ($this->failed === 0) {
            echo GREEN . "\n  ★ ALL TESTS PASSED - READY FOR UPLOAD! ★\n\n" . RESET;
        } else {
            echo RED . "\n  ✗ PLEASE FIX " . $this->failed . " ISSUE(S) BEFORE UPLOADING\n\n" . RESET;
        }
    }
}

// Run tests
$tests = new LR_Plugin_Tests();
$tests->run();
