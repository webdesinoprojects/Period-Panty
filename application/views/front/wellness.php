<?php
$settings = $this->setting_model->get_all_setting()[0];
$value = function ($field) use ($values) { return html_escape(isset($values[$field]) && is_string($values[$field]) ? $values[$field] : ''); };
$phone = preg_replace('/[^0-9+]/', '', $settings->phone);
$topics = Wellness_model::TOPICS;
$art = array('women' => 'dx-needs-menopause-v2.jpg', 'periods' => 'dx-needs-spotting-v2.jpg', 'mind' => 'dx-needs-work-v2.jpg');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DEXTE Wellness | Awareness, Everyday Choices &amp; Sessions</title>
    <meta name="description" content="Explore women's wellness, period health, mental fitness and the connections between food, environment and wellbeing. Enquire about a DEXTE Wellness session.">
    <link rel="canonical" href="<?php echo base_url('wellness'); ?>">
    <meta property="og:type" content="website"><meta property="og:title" content="DEXTE Wellness — Better awareness. Thoughtful everyday choices.">
    <meta property="og:description" content="Women's wellness, healthy habits and a healthier planet. Discover our topics and enquire about a session.">
    <meta property="og:url" content="<?php echo base_url('wellness'); ?>">
    <meta property="og:image" content="<?php echo base_url('assets/front/media/dx-wellness-logo-v1.png'); ?>">
    <?php if (!empty($settings->favicon)) { ?><link rel="icon" href="<?php echo html_escape(base_url('uploads/' . basename($settings->favicon))); ?>"><?php } ?>
    <link rel="stylesheet" href="<?php echo base_url('assets/front/vendors/fonts/butler/stylesheet.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/front/css/wellness.css'); ?>?v=<?php echo (int) filemtime(FCPATH . 'assets/front/css/wellness.css'); ?>">
    <!-- This campaign page uses the supplied pixel only. No form values are sent to Meta. -->
    <script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
    fbq('init','1248900762855451');fbq('track','PageView');
    </script>
</head>
<body>
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=1248900762855451&amp;ev=PageView&amp;noscript=1"></noscript>
<a class="w-skip" href="#main">Skip to content</a>
<header class="w-nav w-wrap">
    <a class="w-brand" href="<?php echo base_url('wellness'); ?>" aria-label="DEXTE Wellness home">
        <img src="<?php echo base_url('assets/front/media/dx-wellness-logo-v1.png'); ?>" alt="DEXTE Wellness" width="64" height="64">
        <span class="w-brand-word">Wellness<span>Awareness for everyday life</span></span>
    </a>
    <nav aria-label="Wellness navigation"><a href="#topics">Our topics</a><a href="#videos">Watch &amp; learn</a><a href="#contact">Contact</a></nav>
    <a class="w-button w-button-small" href="#session-form">Book Your Session <span aria-hidden="true">↗</span></a>
</header>
<main id="main">
    <section class="w-hero w-wrap" aria-labelledby="wellness-title">
        <div class="w-hero-copy">
            <span class="w-eyebrow"><span aria-hidden="true">✳</span> DEXTE WELLNESS</span>
            <h1 id="wellness-title">Wellbeing starts<br>with a little<br><em>awareness.</em></h1>
            <p>For our bodies. For our communities. For the world we share. Explore the everyday connections that help us make more thoughtful choices.</p>
            <div class="w-actions"><a class="w-button" href="#videos"><span aria-hidden="true">▷</span> Watch My Videos</a><a class="w-text-link" href="#session-form">Book Your Session <span aria-hidden="true">↗</span></a></div>
            <div class="w-hero-foot"><span>Women's wellbeing</span><span>Everyday habits</span><span>A healthier planet</span></div>
        </div>
        <div class="w-hero-art" aria-label="Everyday wellbeing, at every stage of life">
            <figure class="w-hero-photo"><img src="<?php echo base_url('assets/front/media/dx-needs-menopause-v2.jpg'); ?>" alt="A woman enjoying a quiet moment with a cup of tea by a window" width="512" height="512" fetchpriority="high"><figcaption>A little pause.<br>A thoughtful beginning.</figcaption></figure>
            <figure class="w-hero-inset"><img src="<?php echo base_url('assets/front/media/dx-needs-sports-v2.jpg'); ?>" alt="A woman enjoying movement outdoors" width="512" height="512" loading="lazy"></figure>
            <span class="w-hero-stamp" aria-hidden="true">Body.<br>Mind.<br>Planet.</span>
        </div>
    </section>

    <section class="w-intro" aria-label="Our approach"><div class="w-wrap w-intro-inner"><span class="w-eyebrow">IT'S ALL CONNECTED</span><h2>How we care for ourselves<br>connects to <em>how we care for our world.</em></h2><p>DEXTE Wellness brings these conversations together: women's health awareness, everyday lifestyle choices and the environment around us. Start with a topic that matters to you.</p></div></section>

    <section class="w-topics w-wrap w-section" id="topics" aria-labelledby="topics-title">
        <div class="w-section-head"><div><span class="w-eyebrow">EXPLORE THE CONVERSATION</span><h2 id="topics-title">Small insights.<br><em>Wider possibilities.</em></h2></div><p>Ten connected topics. Choose one for your enquiry, or let us help you find a starting point.</p></div>
        <div class="w-topic-grid">
        <?php $topic_number = 0; foreach ($topics as $key => $topic) { $topic_number++; ?>
            <article class="w-topic<?php echo isset($art[$key]) ? ' w-topic-photo' : ''; ?>">
                <?php if (isset($art[$key])) { ?><img src="<?php echo base_url('assets/front/media/' . $art[$key]); ?>" alt="" width="512" height="512" loading="lazy"><?php } ?>
                <div class="w-topic-content"><span class="w-topic-number"><?php echo str_pad($topic_number, 2, '0', STR_PAD_LEFT); ?></span><h3><?php echo html_escape($topic[0]); ?></h3><p><?php echo html_escape($topic[1]); ?></p><a href="#session-form" data-wellness-topic="<?php echo $key; ?>" aria-label="<?php echo html_escape('Enquire about ' . $topic[0]); ?>">Explore a session <span aria-hidden="true">↗</span></a></div>
            </article>
        <?php } ?>
        </div>
    </section>

    <section class="w-video-band" id="videos" aria-labelledby="videos-title"><div class="w-wrap w-video-grid">
        <div><span class="w-eyebrow">WATCH &amp; LEARN</span><h2 id="videos-title">A conversation<br>can be the <em>first step.</em></h2><p>Start with the existing DEXTE period-care film, then tell us which wellness topic you would like to explore in a session.</p><a class="w-button w-button-light" href="https://www.youtube.com/watch?v=F8S3SnAEE_0" target="_blank" rel="noopener noreferrer">Watch the DEXTE video <span aria-hidden="true">↗</span><span class="w-sr"> (opens YouTube in a new tab)</span></a></div>
        <a class="w-film" href="https://www.youtube.com/watch?v=F8S3SnAEE_0" target="_blank" rel="noopener noreferrer" aria-label="Watch the existing DEXTE period-care film on YouTube (opens in a new tab)"><img src="<?php echo base_url('assets/front/media/dx-needs-spotting-v2.jpg'); ?>" alt="A woman relaxing with a journal at home" width="512" height="512" loading="lazy"><span class="w-film-play" aria-hidden="true">▷</span><span class="w-film-caption">Everyday awareness, one step at a time <span aria-hidden="true">↗</span></span></a>
        <div class="w-video-cta"><p>Watch, Learn &amp; Take the First Step Towards Better Wellness – <strong>Book Your Session Today!</strong></p><a href="#session-form">Let's begin <span aria-hidden="true">↗</span></a></div>
    </div></section>

    <section class="w-session w-wrap w-section" aria-labelledby="session-title">
        <div class="w-session-copy"><span class="w-eyebrow">MAKE ROOM FOR A CONVERSATION</span><h2 id="session-title">Your people.<br>Your questions.<br><em>Your next step.</em></h2><p>Enquire for yourself, your organisation or your community. Tell us what you would like to explore, your preferred format and a date that works for you.</p><ol class="w-steps"><li><span>01</span><div><h3>Choose your topic</h3><p>One topic or a connected conversation. We can help you decide.</p></div></li><li><span>02</span><div><h3>Share what you have in mind</h3><p>Let us know about your audience and your online or in-person preference.</p></div></li><li><span>03</span><div><h3>Confirm the details together</h3><p>Our team will discuss availability, duration, format and any fee before a booking is confirmed.</p></div></li></ol><p class="w-small">Sessions focus on education and awareness. For personal symptoms or treatment, consult a qualified healthcare professional.</p></div>
        <article class="w-form-card" id="session-form" aria-labelledby="form-title">
            <span class="w-eyebrow">LET'S TALK</span><h2 id="form-title">Book Your Session</h2><p>Send an enquiry. We will contact you to discuss the details.</p>
            <?php if ($notice) { ?><div class="w-feedback w-success" role="status" tabindex="-1"><strong>Your enquiry is saved.</strong><p>Reference #<?php echo (int) $notice['id']; ?>. Our team will contact you about your session request. Your booking will be confirmed after the details are agreed.</p></div><?php } ?>
            <?php if ($errors) { ?><div class="w-feedback w-error" role="alert" tabindex="-1"><strong>Please check these details:</strong><ul><?php foreach ($errors as $error) { ?><li><?php echo html_escape($error); ?></li><?php } ?></ul></div><?php } ?>
            <form action="<?php echo base_url('wellness#session-form'); ?>" method="post">
                <input type="hidden" name="wellness_token" value="<?php echo html_escape($wellness_token); ?>">
                <?php if ($this->config->item('csrf_protection')) { ?><input type="hidden" name="<?php echo html_escape($this->security->get_csrf_token_name()); ?>" value="<?php echo html_escape($this->security->get_csrf_hash()); ?>"><?php } ?>
                <div class="w-honey" aria-hidden="true"><label for="w-website">Leave empty</label><input id="w-website" name="website" value="" tabindex="-1" autocomplete="off"></div>
                <div class="w-fields">
                    <?php foreach (array('name' => array('Your name *', 'text', 'name', 200, TRUE), 'mobile' => array('Phone / WhatsApp *', 'tel', 'tel', 30, TRUE), 'email' => array('Email (optional)', 'email', 'email', 254, FALSE), 'organisation' => array('Organisation (optional)', 'text', 'organization', 200, FALSE)) as $field => $spec) { ?>
                    <div class="w-field"><label for="w-<?php echo $field; ?>"><?php echo $spec[0]; ?></label><input id="w-<?php echo $field; ?>" name="<?php echo $field; ?>" type="<?php echo $spec[1]; ?>" autocomplete="<?php echo $spec[2]; ?>" maxlength="<?php echo $spec[3]; ?>" value="<?php echo $value($field); ?>" <?php echo $spec[4] ? 'required' : ''; ?> <?php echo isset($errors[$field]) ? 'aria-invalid="true"' : ''; ?>></div>
                    <?php } ?>
                    <div class="w-field w-wide"><label for="w-topic">What would you like to explore? *</label><select id="w-topic" name="topic" required <?php echo isset($errors['topic']) ? 'aria-invalid="true"' : ''; ?>><option value="">Choose a topic</option><?php foreach ($topics as $key => $topic) { ?><option value="<?php echo $key; ?>" <?php echo isset($values['topic']) && $values['topic'] === $key ? 'selected' : ''; ?>><?php echo html_escape($topic[0]); ?></option><?php } ?><option value="advise" <?php echo isset($values['topic']) && $values['topic'] === 'advise' ? 'selected' : ''; ?>>Help me choose / multiple topics</option></select></div>
                    <div class="w-field"><label for="w-format">Preferred format *</label><select id="w-format" name="format" required <?php echo isset($errors['format']) ? 'aria-invalid="true"' : ''; ?>><option value="">Choose a preference</option><?php foreach (Wellness_model::FORMATS as $format) { ?><option <?php echo isset($values['format']) && $values['format'] === $format ? 'selected' : ''; ?>><?php echo html_escape($format); ?></option><?php } ?></select></div>
                    <div class="w-field"><label for="w-date">Preferred date (optional)</label><input id="w-date" name="preferred_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $value('preferred_date'); ?>" <?php echo isset($errors['preferred_date']) ? 'aria-invalid="true"' : ''; ?>></div>
                    <div class="w-field"><label for="w-attendees">Group size (optional)</label><input id="w-attendees" name="attendees" type="number" min="1" max="10000" step="1" value="<?php echo $value('attendees'); ?>" <?php echo isset($errors['attendees']) ? 'aria-invalid="true"' : ''; ?>></div>
                    <div class="w-field"><label for="w-audience">Audience / city (optional)</label><input id="w-audience" name="audience" maxlength="200" value="<?php echo $value('audience'); ?>"></div>
                    <div class="w-field w-wide"><label for="w-message">Anything else you would like us to know?</label><textarea id="w-message" name="message" rows="4" maxlength="3000" aria-describedby="w-message-help"><?php echo $value('message'); ?></textarea><small id="w-message-help">Please leave personal medical details out of this enquiry.</small></div>
                    <label class="w-consent w-wide"><input type="checkbox" name="consent" value="1" required <?php echo isset($values['consent']) && $values['consent'] === '1' ? 'checked' : ''; ?>><span>I agree to be contacted about this session enquiry. <a href="<?php echo base_url('privacy-policy'); ?>">Privacy policy</a></span></label>
                </div>
                <button class="w-button w-send" type="submit">Send Session Enquiry <span aria-hidden="true">↗</span></button><p class="w-small">Your preferred date and format are subject to confirmation. No payment is collected here.</p>
            </form>
        </article>
    </section>

    <section class="w-contact" id="contact" aria-labelledby="contact-title"><div class="w-wrap w-contact-inner"><div><span class="w-eyebrow">GOOD CONVERSATIONS START HERE</span><h2 id="contact-title">A question in mind?<br><em>Let's connect.</em></h2></div><address><a href="tel:<?php echo html_escape($phone); ?>"><?php echo html_escape($settings->phone); ?></a><a href="mailto:<?php echo html_escape($settings->email); ?>"><?php echo html_escape($settings->email); ?></a><?php if (!empty($settings->email_secondary)) { ?><a href="mailto:<?php echo html_escape($settings->email_secondary); ?>"><?php echo html_escape($settings->email_secondary); ?></a><?php } ?><span><?php echo html_escape($settings->address_content); ?></span></address></div></section>
</main>
<footer class="w-footer w-wrap"><a class="w-footer-brand" href="<?php echo base_url(); ?>">DEXTE <span>Menstrual wellness. Always.</span></a><div><a href="<?php echo base_url('shop'); ?>">Shop DEXTE</a><?php foreach (array('instagram_link' => 'Instagram', 'linkedin_link' => 'LinkedIn') as $field => $label) { if (!empty($settings->$field) && preg_match('~^https://~i', $settings->$field)) { ?><a href="<?php echo html_escape($settings->$field); ?>" target="_blank" rel="noopener noreferrer"><?php echo $label; ?> ↗</a><?php } } ?><a href="<?php echo base_url('privacy-policy'); ?>">Privacy</a></div><small>&copy; <?php echo date('Y'); ?> DEXTE</small></footer>
<script src="<?php echo base_url('assets/front/js/wellness.js'); ?>" defer></script>
</body></html>
