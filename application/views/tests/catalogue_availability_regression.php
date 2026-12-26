<?php
// php application/views/tests/catalogue_availability_regression.php
// Real model constructor and admin header with request/DB doubles. No network,
// live database, accounts, payments, email or actual HTTP requests.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__);
class CI_Model {
    public $db; public $load; public $site_refresh_model; public $output;
    function __construct() {}
}
function log_message($level, $message) {}
function base_url($path = '') { return 'http://local.test/' . $path; }
function html_escape($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function show_error($message, $code = 500, $title = '') { throw new RuntimeException('Unexpected global error: ' . $code); }
require __DIR__ . '/../../models/Category_model.php';
require __DIR__ . '/../../models/Site_refresh_model.php';
$fixture_error_log = tempnam(sys_get_temp_dir(), 'dx_avail_');
$previous_error_log = ini_get('error_log');
ini_set('error_log', $fixture_error_log);
register_shutdown_function(function () use ($fixture_error_log, $previous_error_log) {
    ini_set('error_log', $previous_error_log);
    @unlink($fixture_error_log);
});
$checks = 0;
function availability_check($condition, $message) { global $checks; $checks++; if (!$condition) { throw new RuntimeException($message); } }
class FailedRefresh {
    public $calls = 0;
    public $warning = array('migration' => '20261226_teen_colours_v1', 'time' => '2026-12-26 23:00:00');
    function initialize() { $this->calls++; return FALSE; }
    function get_update_warning() { return $this->warning; }
}
class ModelLoader { function model($name) {} }
class ResponseDouble {
    public $headers = array();
    function set_header($header) { $this->headers[] = $header; return $this; }
    function set_status_header($status) { http_response_code($status); return $this; }
}
$refresh = new FailedRefresh();
$category = (new ReflectionClass('Category_model'))->newInstanceWithoutConstructor();
$category->load = new ModelLoader();
$category->site_refresh_model = $refresh;
$category->output = new ResponseDouble();
http_response_code(200);
ob_start();
$category->__construct();
$customer_output = ob_get_clean();
availability_check($refresh->calls === 1, 'Constructor must attempt pending updates.');
availability_check(http_response_code() === 200 && !$category->output->headers, 'Failed update must not change the response status or headers.');
availability_check($customer_output === '', 'Failed update must not inject diagnostics into customer or payment responses.');

class PreflightFailureDB {
    public $db_debug = TRUE;
    function table_exists($table) { throw new RuntimeException('Fixture preflight database failure'); }
}
$model = new Site_refresh_model();
$model->db = new PreflightFailureDB();
availability_check($model->initialize() === FALSE, 'Unexpected preflight failure must return instead of terminating the request.');
availability_check($model->db->db_debug === TRUE, 'Request database debug configuration must be restored.');
availability_check($model->get_update_warning()['migration'] === 'catalogue_update', 'Unexpected failure must produce an admin warning.');
availability_check(strpos(file_get_contents($fixture_error_log), 'Fixture preflight database failure') !== FALSE, 'Diagnostic must persist in the PHP error log independently of CI logging.');

class AdminSettingsDouble {
    function get_all_setting() { return array((object) array('logo' => '', 'title' => 'DEXTE')); }
}
class AdminSessionDouble {
    public $admin = 1;
    function userdata($key) { return $key === 'ADMIN_ID' ? $this->admin : NULL; }
}
class HeaderRequestDouble {
    public $setting_model; public $session; public $site_refresh_model;
    function render() { ob_start(); include __DIR__ . '/../admin/layout/header.php'; return ob_get_clean(); }
}
$request = new HeaderRequestDouble();
$request->setting_model = new AdminSettingsDouble();
$request->session = new AdminSessionDouble();
$request->site_refresh_model = $refresh;
$admin_output = $request->render();
availability_check(strpos($admin_output, 'Catalogue update pending') !== FALSE, 'Authenticated admin must see the pending-update warning.');
availability_check(strpos($admin_output, '20261226_teen_colours_v1') !== FALSE, 'Admin warning must identify the failed migration.');
$refresh->warning['migration'] = '<script>fixture</script>';
$escaped_output = $request->render();
availability_check(strpos($escaped_output, '<script>fixture</script>') === FALSE && strpos($escaped_output, '&lt;script&gt;') !== FALSE, 'Admin diagnostics must be escaped.');
$request->session->admin = NULL;
availability_check(strpos($request->render(), 'Catalogue update pending') === FALSE, 'Unauthenticated output must not include migration diagnostics.');
$request->session->admin = 1;
$refresh->warning = NULL;
availability_check(strpos($request->render(), 'Catalogue update pending') === FALSE, 'Successful state must not retain a stale warning.');
echo 'PASS: ' . $checks . " catalogue failure availability, server diagnostics and admin visibility checks (fixtures).\n";
