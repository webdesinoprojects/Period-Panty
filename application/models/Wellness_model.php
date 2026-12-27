<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Wellness_model extends CI_Model
{
    const TOPICS = array(
        'women' => array("Women's Health & Wellbeing", 'Menstrual health and hygiene, menopause awareness and wellbeing at every stage of life.'),
        'mind' => array('Mental Wellbeing & Healthy Lifestyle', 'Everyday routines that support rest, movement and emotional balance.'),
        'food' => array('Food Quality & Nutrition', 'Where our food comes from, how its quality affects us, and what makes a balanced daily plate.'),
        'soil' => array('Soil Health & Sustainable Farming', 'How healthy soil supports healthy food, and farming approaches that reduce chemical inputs.'),
        'pollution' => array('Air Quality, Plastic Pollution & Waste Management', 'How polluted air and plastic affect our health, with practical ways to reduce and manage waste.'),
        'sustainable' => array('Sustainable Living & Environmental Awareness', 'Water conservation, mindful consumption and daily choices that protect the environment for future generations.'),
    );
    const ENQUIRY_FOR = array('Corporate Organisation', 'Educational Institution', 'Community Group', "Women's Wellness Programme", 'Individual');
    const FORMATS = array('Online', 'In person', 'Please advise');

    public function validate($input)
    {
        $data = array(); $errors = array();
        $limits = array('enquiry_for' => 40, 'name' => 200, 'mobile' => 30, 'email' => 254, 'organisation' => 200,
            'topic' => 24, 'format' => 24, 'audience' => 200, 'attendees' => 5,
            'preferred_date' => 10, 'message' => 3000, 'consent' => 1);
        foreach ($limits as $field => $limit) {
            $value = is_array($input) && isset($input[$field]) ? $input[$field] : '';
            if (!is_string($value) || strlen($value) > $limit || !preg_match('//u', $value) ||
                preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) ||
                ($field !== 'message' && preg_match('/[\r\n]/', $value))) {
                $data[$field] = ''; $errors[$field] = 'Please enter valid ' . str_replace('_', ' ', $field) . '.';
            } else { $data[$field] = trim($value); }
        }
        if (!in_array($data['enquiry_for'], self::ENQUIRY_FOR, TRUE)) { $errors['enquiry_for'] = 'Choose who this enquiry is for.'; }
        if (strlen($data['name']) < 2 || !preg_match('/\p{L}/u', $data['name'])) { $errors['name'] = 'Please enter your name.'; }
        $phone = $this->user_model->normalise_phone($data['mobile']);
        if (!$phone) { $errors['mobile'] = 'Enter a valid 10-digit Indian phone number.'; }
        else { $data['mobile'] = $phone; }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Enter a valid email address, or leave it blank.'; }
        if (!isset(self::TOPICS[$data['topic']]) && $data['topic'] !== 'advise') { $errors['topic'] = 'Choose a session topic.'; }
        if (!in_array($data['format'], self::FORMATS, TRUE)) { $errors['format'] = 'Choose your preferred format.'; }
        if ($data['attendees'] !== '' && (!ctype_digit($data['attendees']) || (int) $data['attendees'] < 1 || (int) $data['attendees'] > 10000)) { $errors['attendees'] = 'Enter a group size between 1 and 10,000, or leave it blank.'; }
        if ($data['preferred_date'] !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $data['preferred_date']);
            if (!$date || $date->format('Y-m-d') !== $data['preferred_date'] || $data['preferred_date'] < date('Y-m-d')) { $errors['preferred_date'] = 'Choose today or a future date, or leave it blank.'; }
        }
        if ($data['consent'] !== '1') { $errors['consent'] = 'Please agree to be contacted about your enquiry.'; }
        return array('data' => $data, 'errors' => $errors);
    }

    public function enquiry($data)
    {
        $topic = isset(self::TOPICS[$data['topic']]) ? self::TOPICS[$data['topic']][0] : 'Help choosing a topic';
        $message = "WELLNESS SESSION ENQUIRY\nA request to discuss a session, not a confirmed booking.\n\n";
        $message .= 'Topic: ' . $topic . "\n";
        foreach (array('enquiry_for' => 'Enquiry for', 'organisation' => 'Organisation', 'format' => 'Preferred format', 'audience' => 'Audience / city',
            'attendees' => 'Estimated attendees', 'preferred_date' => 'Preferred date', 'message' => 'Notes') as $key => $label) {
            $message .= $label . ': ' . ($data[$key] === '' ? 'Not specified' : $data[$key]) . "\n";
        }
        $message .= "Permission to contact about this enquiry: Yes\n";
        return array('name' => $data['name'], 'email' => $data['email'], 'mobile' => $data['mobile'],
            'subject' => 'Wellness session: ' . $topic, 'message' => $message, 'address' => '',
            'create_date' => date('Y-m-d H:i:s'), 'delivery_status' => 'pending');
    }

    public function notify($enquiry, $id, $settings)
    {
        $recipients = array();
        foreach (array($settings->email, isset($settings->email_secondary) ? $settings->email_secondary : '') as $recipient) {
            if (filter_var($recipient, FILTER_VALIDATE_EMAIL)) { $recipients[] = $recipient; }
        }
        if (!$recipients || !filter_var($settings->from_email, FILTER_VALIDATE_EMAIL)) { return FALSE; }
        $this->load->library('email');
        $this->email->clear(TRUE);
        $config = array('mailtype' => 'text', 'charset' => 'utf-8', 'newline' => "\r\n", 'crlf' => "\r\n", 'smtp_timeout' => 10);
        if (getenv('DEXTE_SMTP_HOST')) {
            $config += array('protocol' => 'smtp', 'smtp_host' => getenv('DEXTE_SMTP_HOST'), 'smtp_port' => getenv('DEXTE_SMTP_PORT') ?: 587,
                'smtp_user' => getenv('DEXTE_SMTP_USER') ?: '', 'smtp_pass' => getenv('DEXTE_SMTP_PASS') ?: '', 'smtp_crypto' => getenv('DEXTE_SMTP_CRYPTO') ?: 'tls');
        }
        $this->email->initialize($config);
        $this->email->from($settings->from_email, preg_replace('/[\r\n]+/', ' ', $settings->title));
        $this->email->to(array_unique($recipients));
        if ($enquiry['email'] !== '') { $this->email->reply_to($enquiry['email']); }
        $this->email->subject('DEXTE wellness enquiry #' . (int) $id);
        $this->email->message('Reference #' . (int) $id . "\nName: " . $enquiry['name'] . "\nPhone: " . $enquiry['mobile'] . "\nEmail: " . $enquiry['email'] . "\n\n" . $enquiry['message']);
        $accepted = $this->email->send(FALSE);
        if (!$accepted) { log_message('error', 'Wellness notification failed for enquiry #' . (int) $id); }
        return $accepted;
    }
}
