<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Wellness extends CI_Controller
{
    public function index()
    {
        if (!in_array($this->input->method(), array('get', 'post'), TRUE)) {
            $this->output->set_header('Allow: GET, POST')->set_status_header(405)->set_output('Method not allowed.'); return;
        }
        $this->load->model(array('wellness_model', 'contact_model'));
        $data = array('errors' => array(), 'values' => array(), 'notice' => $this->session->flashdata('wellness_notice'));
        $token = $this->session->userdata('wellness_token');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32)); $this->session->set_userdata('wellness_token', $token);
        }
        if ($this->input->method() === 'post') {
            $status = 422; $posted = $this->input->post('wellness_token');
            if (!is_string($posted) || !hash_equals($token, $posted)) {
                $data['errors']['form'] = 'This form expired or was already sent. Refresh the page and try again.';
            } elseif ($this->input->post('website') !== '') {
                $data['errors']['form'] = 'Please refresh the form and try again.';
            } elseif (time() - (int) $this->session->userdata('wellness_last_sent') < 45) {
                $status = 429; $this->output->set_header('Retry-After: 45');
                $data['errors']['form'] = 'Your previous enquiry was received. Please wait a moment before sending another.';
            } else {
                $checked = $this->wellness_model->validate($this->input->post(NULL, FALSE));
                $data['values'] = $checked['data']; $data['errors'] = $checked['errors'];
                if (!$data['errors']) {
                    $this->contact_model->initialize();
                    $enquiry = $this->wellness_model->enquiry($checked['data']);
                    $id = $this->contact_model->save($enquiry);
                    if (!$id) {
                        $status = 503; $data['errors']['form'] = 'We could not save your enquiry. Please try again, or contact us by phone or email.';
                    } else {
                        // Saved enquiries remain in admin even if the email transport is down.
                        $this->session->set_userdata(array('wellness_last_sent' => time(), 'wellness_token' => bin2hex(random_bytes(32))));
                        $accepted = FALSE;
                        try {
                            $settings = $this->setting_model->get_all_setting();
                            if ($settings) { $accepted = $this->wellness_model->notify($enquiry, $id, $settings[0]); }
                        } catch (Exception $error) { log_message('error', 'Wellness notification failed for enquiry #' . (int) $id); }
                        try { $this->contact_model->record_delivery($id, $accepted ? 'accepted' : 'failed'); }
                        catch (Exception $error) { log_message('error', 'Wellness delivery status could not be updated for enquiry #' . (int) $id); }
                        $this->session->set_flashdata('wellness_notice', array('id' => (int) $id));
                        redirect('wellness#session-form', 'location', 303); return;
                    }
                }
            }
            $this->output->set_status_header($status);
        }
        $data['wellness_token'] = $token;
        $this->load->view('front/wellness', $data);
    }
}
