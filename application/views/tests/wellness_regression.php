<?php
// php application/views/tests/wellness_regression.php
// CLI fixtures only. No DB, network, email, accounts, orders or payments.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__);
class CI_Model { public $user_model; }
class CI_Controller {}
require __DIR__ . '/../../models/User_model.php';
require __DIR__ . '/../../models/Wellness_model.php';
require __DIR__ . '/../../models/Category_model.php';
require __DIR__ . '/../../controllers/Wellness.php';
function base_url($path = '') { return 'http://local.test/' . $path; }
class TestRedirect extends Exception {}
function redirect($path, $method = 'auto', $status = NULL) { throw new TestRedirect($path, $status ?: 302); }
function log_message($level, $message) {}
$checks = 0;
function verify($condition, $message) { global $checks; $checks++; if (!$condition) { throw new RuntimeException($message); } }
$model = new Wellness_model();
$model->user_model = (new ReflectionClass('User_model'))->newInstanceWithoutConstructor();
$valid = array('enquiry_for' => 'Corporate Organisation', 'name' => 'Test Person', 'mobile' => '+91 9876543210', 'topic' => 'women', 'format' => 'Online', 'consent' => '1');
$result = $model->validate($valid);
verify(!$result['errors'], 'Required fields without optional fields must work.');
verify($result['data']['mobile'] === '9876543210', 'Phone must be normalised.');
foreach (array('enquiry_for' => array('', 'Reseller', array('Individual'), "Individual\nx"), 'name' => array('', '123', array('Test'), "Name\nHeader", str_repeat('a',201)),
    'mobile' => array('', array('9876543210'), '1111111111', '+44 9876543210'),
    'email' => array('bad', array('x'), "test@example.com\r\nBcc: x@example.com"),
    'topic' => array('', 'periods', 'retired-topic', array('women')), 'format' => array('', 'Guaranteed session', array('Online')),
    'attendees' => array('0','-1','1.5','1e3','10001',array('10')), 'preferred_date' => array('2000-01-01','2099-02-31',array('2099-01-01')),
    'message' => array(str_repeat('a',3001), "bad\0input", "\xFF", array('x')), 'organisation' => array("abc\ninjected", array('x')),
    'consent' => array('', '0', 'on', array('1'))) as $field => $bad_values) {
    foreach ($bad_values as $bad) { $input=$valid; $input[$field]=$bad; verify(isset($model->validate($input)['errors'][$field]), 'Invalid accepted: '.$field); }
}
foreach (array_keys(Wellness_model::TOPICS) as $topic) { $input=$valid; $input['topic']=$topic; verify(!$model->validate($input)['errors'], 'Topic rejected: '.$topic); }
foreach (Wellness_model::ENQUIRY_FOR as $kind) { $input=$valid; $input['enquiry_for']=$kind; $checked=$model->validate($input); verify(!$checked['errors'], 'Enquiry type rejected: '.$kind); verify(strpos($model->enquiry($checked['data'])['message'], 'Enquiry for: '.$kind."\n")!==FALSE, 'Enquiry type must reach the saved message.'); }
$input=$valid; $input['topic']='advise'; $input['preferred_date']=date('Y-m-d'); $input['message']="First line\nSecond line";
verify(!$model->validate($input)['errors'], 'Today, multiple-topic help and multiline notes must work.');
$enquiry=$model->enquiry($result['data']);
verify(strpos($enquiry['subject'], 'Wellness session:')===0, 'Admin subject must identify wellness.');
verify(strpos($enquiry['message'], 'not a confirmed booking')!==FALSE, 'Enquiry must not claim a booking.');
verify($enquiry['delivery_status']==='pending', 'Notification starts pending.');
verify(array_keys($enquiry)===array('name','email','mobile','subject','message','address','create_date','delivery_status'), 'Only known mail-inbox columns may be persisted.');

$category=(new ReflectionClass('Category_model'))->newInstanceWithoutConstructor();
foreach (array('teen'=>'teen.html','sports/'=>'sports.html','cotton?size=XL'=>'cotton.html?size=XL',
    'seamless#products'=>'seamless.html#products','bamboo.html'=>'bamboo.html','shop'=>'shop','wellness'=>'wellness',''=>'shop') as $input=>$expected) {
    verify($category->storefront_url($input)==='http://local.test/'.$expected, 'Wrong public route for '.$input);
}
verify($category->storefront_url('https://example.com/video')==='https://example.com/video', 'CMS HTTPS link must be retained.');
verify($category->storefront_url('javascript:alert(1)')==='http://local.test/shop', 'Unsafe scheme rejected.');

class WInput { public $method='get'; public $data=array(); function method(){return $this->method;} function post($key=NULL,$filter=FALSE){return $key===NULL?$this->data:(isset($this->data[$key])?$this->data[$key]:NULL);} }
class WSession { public $data=array(); public $flash=array(); function userdata($key){return isset($this->data[$key])?$this->data[$key]:NULL;} function set_userdata($key,$value=NULL){if(is_array($key)){$this->data=array_merge($this->data,$key);}else{$this->data[$key]=$value;}} function flashdata($key){$v=isset($this->flash[$key])?$this->flash[$key]:NULL;unset($this->flash[$key]);return $v;} function set_flashdata($key,$v){$this->flash[$key]=$v;} }
class WOutput { public $status=200; public $headers=array(); public $body=''; function set_status_header($s){$this->status=$s;return $this;} function set_header($h){$this->headers[]=$h;return $this;} function set_output($b){$this->body=$b;return $this;} }
class WLoad { public $view; public $data; function model($m){} function view($v,$d){$this->view=$v;$this->data=$d;} }
class WContact { public $saved=array(); public $fail=FALSE; public $delivery; function initialize(){} function save($e){if($this->fail){return FALSE;}$this->saved[]=$e;return count($this->saved);} function record_delivery($id,$status){$this->delivery=$status;} }
class WSettings { function get_all_setting(){return array((object)array());} }
class WModel extends Wellness_model { public $notifications=0; public $accepted=FALSE; function notify($e,$i,$s){$this->notifications++;return $this->accepted;} }
function fixture($model) { $c=new Wellness();$c->input=new WInput();$c->session=new WSession();$c->output=new WOutput();$c->load=new WLoad();$c->contact_model=new WContact();$c->wellness_model=$model;$c->setting_model=new WSettings();return $c; }
$wm=new WModel();$wm->user_model=$model->user_model;
$c=fixture($wm);$c->index();$token=$c->session->userdata('wellness_token');
verify(is_string($token)&&strlen($token)===64&&$c->load->view==='front/wellness','GET must supply a token and the landing page.');
$c=fixture($wm);$c->input->method='delete';$c->index();verify($c->output->status===405&&in_array('Allow: GET, POST',$c->output->headers,TRUE),'Unsupported method must return 405.');
foreach (array('token','honey','invalid','throttle','save-failed','success') as $case) {
    $c=fixture($wm);$c->index();$token=$c->session->userdata('wellness_token');$c->input->method='post';
    $c->input->data=$valid+array('wellness_token'=>$token,'website'=>'');$previous_notifications=$wm->notifications;
    if($case==='token'){$c->input->data['wellness_token']=array($token);}
    if($case==='honey'){$c->input->data['website']='spam';}
    if($case==='invalid'){$c->input->data['name']='';}
    if($case==='throttle'){$c->session->data['wellness_last_sent']=time();}
    if($case==='save-failed'){$c->contact_model->fail=TRUE;}
    $redirect=NULL;try{$c->index();}catch(TestRedirect $r){$redirect=$r;}
    if($case==='success') {
        verify($redirect&&$redirect->getCode()===303&&$redirect->getMessage()==='wellness#session-form','Success redirects with 303.');
        verify(count($c->contact_model->saved)===1&&$wm->notifications===$previous_notifications+1,'Save exactly once before notification.');
        verify($c->contact_model->delivery==='failed'&&isset($c->session->flash['wellness_notice']),'Email failure must still acknowledge saved enquiry.');
        verify($c->session->userdata('wellness_token')!==$token,'Rotate token after persistence.');
        $c->index();verify($c->output->status===422&&count($c->contact_model->saved)===1,'Replaying a consumed token must not insert twice.');
    } else {
        verify(!$redirect&&$c->output->status===($case==='throttle'?429:($case==='save-failed'?503:422)),'Wrong failure response for '.$case);
        verify(!$c->contact_model->saved&&$wm->notifications===$previous_notifications,'Rejected or unsaved enquiry must not send email: '.$case);
    }
}
echo 'PASS: '.$checks." Wellness validation, controller lifecycle and collection-link checks (fixtures only).\n";
