<?php
// php application/views/tests/site_refresh_batch_regression.php
// Executes the actual PHP batch runner with a transactional DB double. SQL data
// effects/guards are separately covered by review_corrections_regression.py.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__);
class CI_Model { public $db; }
function log_message($level, $message) {}
$fixture_error_log = tempnam(sys_get_temp_dir(), 'dx_batch_');
$previous_error_log = ini_get('error_log');
ini_set('error_log', $fixture_error_log);
register_shutdown_function(function () use ($fixture_error_log, $previous_error_log) {
    ini_set('error_log', $previous_error_log);
    @unlink($fixture_error_log);
});
require __DIR__ . '/../../models/Site_refresh_model.php';
class BatchRow {
    private $data;
    function __construct($data) { $this->data = $data; }
    function row() { return (object) $this->data; }
}
class BatchDB {
    public $database = 'isolated_batch_fixture';
    public $db_debug = TRUE;
    public $markers = array();
    public $statements = array();
    public $events = array();
    public $counts = array();
    public $fail_sql = '';
    public $fail_commit = FALSE;
    public $lock = TRUE;
    public $fail_lock_query = FALSE;
    private $selected;
    private $snapshot;
    function table_exists($table) { return TRUE; }
    function where($field, $value) { $this->selected = $value; return $this; }
    function count_all_results($table) { return isset($this->markers[$this->selected]) ? 1 : 0; }
    function query($sql, $args = array()) {
        if (strpos($sql, 'SELECT GET_LOCK') === 0) { return $this->fail_lock_query ? FALSE : new BatchRow(array('acquired' => $this->lock ? 1 : 0)); }
        if (strpos($sql, 'SELECT RELEASE_LOCK') === 0) { $this->events[] = 'unlock'; return TRUE; }
        if (strpos($sql, 'CREATE TABLE IF NOT EXISTS') === 0) { return TRUE; }
        if (strpos($sql, 'SELECT COUNT(') === 0) {
            if (!array_key_exists($sql, $this->counts)) { throw new RuntimeException('Unknown count fixture: ' . $sql); }
            return new BatchRow(array('total' => $this->counts[$sql]));
        }
        if ($this->fail_sql !== '' && strpos($sql, $this->fail_sql) !== FALSE) { return FALSE; }
        $this->statements[] = $sql;
        return TRUE;
    }
    function trans_begin() {
        $this->events[] = 'begin';
        $this->snapshot = array($this->markers, $this->statements);
        return TRUE;
    }
    function trans_status() { return TRUE; }
    function trans_commit() { $this->events[] = 'commit'; return !$this->fail_commit; }
    function trans_rollback() {
        $this->events[] = 'rollback';
        if ($this->snapshot !== NULL) { list($this->markers, $this->statements) = $this->snapshot; }
        return TRUE;
    }
    function insert($table, $data) { $this->markers[$data['migration']] = TRUE; return TRUE; }
}
$source = file_get_contents(__DIR__ . '/../../models/Site_refresh_model.php');
$counts = array();
// The double accepts the model's declared SELECT expectations. This test
// verifies transaction/marker control flow, not the truth of those SELECTs.
preg_match_all('/(?:array\(|require_count\()"(SELECT[^"\n]+)", (\d+)/', $source, $matches, PREG_SET_ORDER);
foreach ($matches as $match) { $counts[$match[1]] = (int) $match[2]; }
$batch = array(
    '20261226_cotton_links_v1' => '20261226_cotton_links.sql',
    '20261226_supplied_photos_v1' => '20261226_supplied_photos.sql',
    '20261226_teen_confirmation_v1' => '20261226_teen_confirmation.sql',
    '20261226_teen_colours_v1' => '20261226_teen_colours.sql',
    '20261226_review_corrections_v1' => '20261226_review_corrections.sql',
);
$method = new ReflectionMethod('Site_refresh_model', 'apply_catalogue_batch');
$method->setAccessible(TRUE);
$checks = 0;
function batch_check($condition, $message) { global $checks; $checks++; if (!$condition) { throw new RuntimeException($message); } }
function batch_fixture($counts) { $model = new Site_refresh_model(); $model->db = new BatchDB(); $model->db->counts = $counts; return $model; }

$model = batch_fixture($counts);
$model->db->fail_sql = 'INSERT INTO tbl_products';
batch_check($method->invoke($model, $batch) === FALSE, 'Fourth-step failure must fail the batch.');
batch_check(!$model->db->markers && !$model->db->statements, 'All earlier SQL and markers must roll back.');
batch_check($model->get_update_warning()['migration'] === '20261226_teen_colours_v1', 'Failure must identify the pending step for admin.');
batch_check(strpos(file_get_contents($fixture_error_log), 'DEXTE catalogue update failed [20261226_teen_colours_v1]') !== FALSE, 'Failure must reach the PHP server log even when log_message does nothing.');
batch_check($model->db->db_debug === TRUE && in_array('unlock', $model->db->events, TRUE), 'Debug and lock must be restored on failure.');
$model->db->fail_sql = '';
batch_check($method->invoke($model, $batch) === TRUE && count($model->db->markers) === 5, 'Retry must commit all five markers.');
batch_check($model->get_update_warning() === NULL, 'Successful retry must clear the warning.');
$after = $model->db->statements;
$events = $model->db->events;
batch_check($method->invoke($model, $batch) === TRUE && $after === $model->db->statements && $events === $model->db->events, 'Completed batch must not run again.');

$model = batch_fixture($counts);
foreach (array_slice(array_keys($batch), 0, 3) as $key) { $model->db->markers[$key] = TRUE; }
$before = $model->db->markers;
$model->db->fail_sql = 'INSERT INTO tbl_products';
batch_check($method->invoke($model, $batch) === FALSE && $before === $model->db->markers && !$model->db->statements, 'An old partial deployment must retain its old markers on failure.');
$model->db->fail_sql = '';
batch_check($method->invoke($model, $batch) === TRUE && count($model->db->markers) === 5, 'Old partial deployment must recover.');
batch_check(!preg_grep('/UPDATE tbl_products\s+SET absorbency_rate/', $model->db->statements), 'Applied predecessors must not overwrite later admin edits.');

$model = batch_fixture($counts);
$model->db->fail_commit = TRUE;
batch_check($method->invoke($model, $batch) === FALSE && !$model->db->markers && !$model->db->statements, 'Commit failure must roll back SQL and markers.');
$model = batch_fixture($counts);
$model->db->lock = FALSE;
batch_check($method->invoke($model, $batch) === FALSE && !$model->db->markers && !$model->db->statements, 'Lock failure must not alter data.');
$model = batch_fixture($counts);
$model->db->fail_lock_query = TRUE;
batch_check($method->invoke($model, $batch) === FALSE && $model->get_update_warning() !== NULL, 'A failed lock query must be reported without a fatal row() call.');
$model = batch_fixture($counts);
foreach ($model->db->counts as $query => $expected) {
    if (strpos($query, 'SELECT COUNT(DISTINCT product_id)') === 0) { $model->db->counts[$query] = 3; }
}
batch_check($method->invoke($model, $batch) === FALSE && !$model->db->markers && !$model->db->statements, 'A missing entire donor gallery must fail its guard and roll back all predecessors.');
echo 'PASS: ' . $checks . " batch transaction, retry, partial deployment, marker and lock checks (DB double).\n";
