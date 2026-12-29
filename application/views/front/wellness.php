<?php
$settings = $this->setting_model->get_all_setting()[0];
$value = function ($field) use ($values) { return html_escape(isset($values[$field]) && is_string($values[$field]) ? $values[$field] : ''); };
$phone = preg_replace('/[^0-9+]/', '', $settings->phone);
$topics = Wellness_model::TOPICS;
$media = function ($file) { return base_url('assets/front/media/wellness/' . $file); };
// Titles and descriptions follow what is said and shown in each supplied reel.
$intro_reel = array('number' => '03', 'title' => 'Are we building a future worth living in?', 'duration' => '1:03');
$reels = array(
    array('number' => '01', 'title' => 'Bones can weaken without an obvious warning', 'about' => 'Bone loss after menopause, what supports bone health, and when to ask a doctor about a bone density test.', 'duration' => '0:42', 'silent' => FALSE),
    array('number' => '04', 'title' => 'Healthy eating doesn’t mean giving up roti and rice', 'about' => 'Why variety and balance on your daily plate matter more than any single superfood.', 'duration' => '0:45', 'silent' => FALSE),
    array('number' => '05', 'title' => 'Your health story starts in the soil', 'about' => 'Soil, chemical exposure and the food chain, and how they connect to women’s health.', 'duration' => '0:55', 'silent' => FALSE),
    array('number' => '02', 'title' => 'Build a future worth living in', 'about' => 'A short on-screen message from Pooja Aneja.', 'duration' => '0:05', 'silent' => TRUE),
);
// Women's health leads; the other two pillars follow in the client's order.
$topic_groups = array(
    array('title' => 'Women’s Health', 'image' => 'pooja-in-conversation.jpg', 'alt' => 'Pooja Aneja talking at a desk', 'width' => 720, 'height' => 720, 'topics' => array('women', 'mind')),
    array('title' => 'Food, Lifestyle & Sustainable Living', 'image' => 'hands-in-soil.jpg', 'alt' => 'Two hands holding loose soil', 'width' => 720, 'height' => 720, 'topics' => array('food', 'soil')),
    array('title' => 'Environment & Future Generations', 'image' => 'hand-on-tree.jpg', 'alt' => 'A hand resting on a tree trunk', 'width' => 720, 'height' => 1064, 'topics' => array('pollution', 'sustainable')),
);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DEXTE Wellness | Better Health. Brighter Tomorrows.</title>
    <meta name="description" content="DEXTE Wellness connects women's health with everyday lifestyle choices and environmental wellbeing. Videos and customised awareness sessions for corporate, educational and community groups.">
    <link rel="canonical" href="<?php echo base_url('wellness'); ?>">
    <meta property="og:type" content="website"><meta property="og:title" content="DEXTE Wellness | Better Health. Brighter Tomorrows.">
    <meta property="og:description" content="Connecting women's health with everyday lifestyle choices and environmental wellbeing. Customised awareness and educational sessions.">
    <meta property="og:url" content="<?php echo base_url('wellness'); ?>">
    <meta property="og:image" content="<?php echo base_url('assets/front/media/dx-wellness-logo-v1.png'); ?>">
    <?php if (!empty($settings->favicon)) { ?><link rel="icon" href="<?php echo html_escape(base_url('uploads/' . basename($settings->favicon))); ?>"><?php } ?>
    <link rel="preload" href="<?php echo base_url('assets/front/vendors/fonts/wellness/cormorant-garamond-latin.woff2'); ?>" as="font" type="font/woff2" crossorigin>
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
<div class="w-top">
    <header class="w-nav w-wrap">
        <a class="w-brand" href="<?php echo base_url('wellness'); ?>" aria-label="DEXTE Wellness home"><img src="<?php echo $media('dexte-wellness-logo-264.png'); ?>" alt="DEXTE Wellness" width="264" height="264"></a>
        <nav aria-label="Wellness navigation"><a href="#videos">Videos</a><a href="#topics">Topics</a><a href="#sessions">Sessions</a><a href="#contact">Contact</a></nav>
    </header>
    <main id="main">
    <section class="w-hero" aria-labelledby="wellness-title">
        <div class="w-hero-copy">
            <h1 id="wellness-title">Better Health. <em>Brighter Tomorrows.</em></h1>
            <p>Pooja Aneja is the Founder of DEXTE Wellness, working to create awareness around women’s health, sustainable living, food quality and environmental wellbeing.</p>
            <div class="w-actions"><a class="w-button" href="#videos">Watch My Videos</a><a class="w-button w-button-line" href="#session-form">Book Your Session</a></div>
        </div>
        <figure class="w-hero-photo">
            <img src="<?php echo $media('pooja-garden-path.jpg'); ?>" alt="Pooja Aneja in a mustard kurta, standing among green plants beside a shaded path" width="720" height="905" fetchpriority="high">
            <figcaption>Pooja Aneja,<br>founder of Dexte Wellness</figcaption>
        </figure>
    </section>

    <div id="videos">
        <section class="w-intro" aria-label="Introduction from Pooja Aneja"><div class="w-wrap w-intro-grid">
            <div class="w-reel-frame"><video controls playsinline preload="none" width="540" height="960" data-wellness-reel poster="<?php echo $media('dexte-wellness-reel-' . $intro_reel['number'] . '.jpg'); ?>" aria-label="<?php echo html_escape($intro_reel['title']); ?>"><source src="<?php echo $media('dexte-wellness-reel-' . $intro_reel['number'] . '.mp4'); ?>" type="video/mp4"><p>Your browser cannot play this video. <a href="<?php echo $media('dexte-wellness-reel-' . $intro_reel['number'] . '.mp4'); ?>">Open the video</a>.</p></video></div>
            <div class="w-intro-words">
                <blockquote>“My work is not just about wellness. It’s about understanding the world we live in, and the health we are creating for the next generation.”</blockquote>
                <p>Pooja Aneja</p>
                <div class="w-intro-film"><h2><?php echo html_escape($intro_reel['title']); ?></h2><p>Pooja explains why she founded DEXTE Wellness: to build awareness of how closely our health and our environment are connected. In Hindi and English, <?php echo $intro_reel['duration']; ?>.</p></div>
            </div>
        </div></section>

        <section class="w-reels" aria-labelledby="videos-title"><div class="w-wrap">
            <div class="w-reels-head">
                <div><h2 id="videos-title">More to watch</h2><p>Explore short, insightful videos on health, lifestyle, food systems and environmental awareness.</p></div>
                <div class="w-reel-tools"><button type="button" data-reel-direction="-1" aria-label="Previous videos" aria-controls="w-reel-track">&#8592;</button><button type="button" data-reel-direction="1" aria-label="Next videos" aria-controls="w-reel-track">&#8594;</button></div>
            </div>
            <div class="w-reel-track" id="w-reel-track" tabindex="0" role="region" aria-label="DEXTE Wellness videos">
                <?php foreach ($reels as $reel) { ?>
                <article class="w-reel" id="reel-<?php echo $reel['number']; ?>">
                    <div class="w-reel-frame"><video controls playsinline preload="none" width="540" height="960" data-wellness-reel poster="<?php echo $media('dexte-wellness-reel-' . $reel['number'] . '.jpg'); ?>" aria-label="<?php echo html_escape($reel['title']); ?>"><source src="<?php echo $media('dexte-wellness-reel-' . $reel['number'] . '.mp4'); ?>" type="video/mp4"><p>Your browser cannot play this video. <a href="<?php echo $media('dexte-wellness-reel-' . $reel['number'] . '.mp4'); ?>">Open the video</a>.</p></video></div>
                    <h3><?php echo html_escape($reel['title']); ?></h3>
                    <p><?php echo html_escape($reel['about']); ?> <span class="w-reel-time"><?php echo $reel['duration']; ?><?php echo $reel['silent'] ? ', silent (no sound)' : ''; ?></span></p>
                </article>
                <?php } ?>
            </div>
            <p class="w-more">Follow <a class="w-link" href="https://www.instagram.com/dextewellness/" target="_blank" rel="noopener noreferrer">DEXTE Wellness on Instagram</a> for new videos, or watch our <a class="w-link" href="https://www.youtube.com/watch?v=F8S3SnAEE_0" target="_blank" rel="noopener noreferrer">period care film on YouTube</a>.</p>
            <div class="w-video-cta"><p>Watch, Learn &amp; Take the First Step Towards Better Wellness &ndash; Book Your Session Today!</p><a class="w-button" href="#session-form">Book Your Session</a></div>
        </div></section>
    </div>

    <section class="w-topics w-wrap" id="topics" aria-labelledby="topics-title">
        <div class="w-topics-head"><h2 id="topics-title">What we cover</h2><p>Women’s health is our primary focus. DEXTE Wellness connects it with everyday lifestyle choices and environmental wellbeing.</p></div>
        <?php foreach ($topic_groups as $group) { ?>
        <section class="w-topic-group">
            <div class="w-topic-side"><h3><?php echo html_escape($group['title']); ?></h3><img src="<?php echo $media($group['image']); ?>" alt="<?php echo html_escape($group['alt']); ?>" width="<?php echo $group['width']; ?>" height="<?php echo $group['height']; ?>" loading="lazy"></div>
            <ul class="w-topic-list">
                <?php foreach ($group['topics'] as $key) { $topic = $topics[$key]; ?>
                <li class="w-topic"><h4><?php echo html_escape($topic[0]); ?></h4><p><?php echo html_escape($topic[1]); ?></p><a class="w-link" href="#session-form" data-wellness-topic="<?php echo $key; ?>" aria-label="<?php echo html_escape('Choose ' . $topic[0]); ?>">Choose topic</a></li>
                <?php } ?>
            </ul>
        </section>
        <?php } ?>
    </section>

    <section class="w-session" id="sessions" aria-labelledby="session-title"><div class="w-wrap w-session-grid">
        <div class="w-session-copy">
            <h2 id="session-title">Customised sessions</h2>
            <p>DEXTE Wellness offers customised awareness and educational sessions for:</p>
            <ul class="w-audiences"><li>Corporate Organisations</li><li>Educational Institutions</li><li>Community Groups</li><li>Women’s Wellness Programmes</li></ul>
            <dl class="w-details">
                <div><dt>Where</dt><dd>Online or in person</dd></div>
                <div><dt>Topics</dt><dd>Any of the six above, or a combination tailored to your audience</dd></div>
                <div><dt>Date &amp; fee</dt><dd>We agree the date, length and any fee with you before a booking is confirmed</dd></div>
            </dl>
            <p class="w-note">Sessions are for education and awareness. For personal symptoms or treatment, please see a qualified healthcare professional.</p>
            <img src="<?php echo $media('pooja-under-tree.jpg'); ?>" alt="Pooja reaching up to a branch, surrounded by leaves" width="720" height="900" loading="lazy">
        </div>
        <article class="w-form" id="session-form" aria-labelledby="form-title">
            <h2 id="form-title">Book Your Session</h2><p>For sessions and for corporate or institutional collaborations. Your booking is confirmed once we have agreed the details with you.</p>
            <?php if ($notice) { ?><div class="w-feedback w-success" role="status" tabindex="-1"><strong>Your enquiry is saved.</strong><p>Reference #<?php echo (int) $notice['id']; ?>. Our team will contact you about your session request. Your booking will be confirmed after the details are agreed.</p></div><?php } ?>
            <?php if ($errors) { ?><div class="w-feedback w-error" role="alert" tabindex="-1"><strong>Please check these details:</strong><ul><?php foreach ($errors as $error) { ?><li><?php echo html_escape($error); ?></li><?php } ?></ul></div><?php } ?>
            <form action="<?php echo base_url('wellness#session-form'); ?>" method="post">
                <input type="hidden" name="wellness_token" value="<?php echo html_escape($wellness_token); ?>">
                <?php if ($this->config->item('csrf_protection')) { ?><input type="hidden" name="<?php echo html_escape($this->security->get_csrf_token_name()); ?>" value="<?php echo html_escape($this->security->get_csrf_hash()); ?>"><?php } ?>
                <div class="w-honey" aria-hidden="true"><label for="w-website">Leave empty</label><input id="w-website" name="website" value="" tabindex="-1" autocomplete="off"></div>
                <div class="w-fields">
                    <div class="w-field w-wide"><label for="w-enquiry-for">This enquiry is for *</label><select id="w-enquiry-for" name="enquiry_for" required <?php echo isset($errors['enquiry_for']) ? 'aria-invalid="true"' : ''; ?>><option value="">Select one</option><?php foreach (Wellness_model::ENQUIRY_FOR as $kind) { ?><option <?php echo isset($values['enquiry_for']) && $values['enquiry_for'] === $kind ? 'selected' : ''; ?>><?php echo html_escape($kind); ?></option><?php } ?></select></div>
                    <?php foreach (array('name' => array('Your name *', 'text', 'name', 200, TRUE), 'mobile' => array('Phone / WhatsApp *', 'tel', 'tel', 30, TRUE), 'email' => array('Email (optional)', 'email', 'email', 254, FALSE), 'organisation' => array('Organisation (optional)', 'text', 'organization', 200, FALSE)) as $field => $spec) { ?>
                    <div class="w-field"><label for="w-<?php echo $field; ?>"><?php echo $spec[0]; ?></label><input id="w-<?php echo $field; ?>" name="<?php echo $field; ?>" type="<?php echo $spec[1]; ?>" <?php echo $field === 'mobile' ? 'inputmode="tel" aria-describedby="w-phone-help"' : ''; ?> autocomplete="<?php echo $spec[2]; ?>" maxlength="<?php echo $spec[3]; ?>" value="<?php echo $value($field); ?>" <?php echo $spec[4] ? 'required' : ''; ?> <?php echo isset($errors[$field]) ? 'aria-invalid="true"' : ''; ?>><?php if ($field === 'mobile') { ?><small id="w-phone-help">10-digit number; country code is optional.</small><?php } ?></div>
                    <?php } ?>
                    <div class="w-field w-wide"><label for="w-topic">What would you like to explore? *</label><select id="w-topic" name="topic" required <?php echo isset($errors['topic']) ? 'aria-invalid="true"' : ''; ?>><option value="">Choose a topic</option><?php foreach ($topics as $key => $topic) { ?><option value="<?php echo $key; ?>" <?php echo isset($values['topic']) && $values['topic'] === $key ? 'selected' : ''; ?>><?php echo html_escape($topic[0]); ?></option><?php } ?><option value="advise" <?php echo isset($values['topic']) && $values['topic'] === 'advise' ? 'selected' : ''; ?>>Help me choose / multiple topics</option></select></div>
                    <div class="w-field"><label for="w-format">Preferred format *</label><select id="w-format" name="format" required <?php echo isset($errors['format']) ? 'aria-invalid="true"' : ''; ?>><option value="">Select format</option><?php foreach (Wellness_model::FORMATS as $format) { ?><option <?php echo isset($values['format']) && $values['format'] === $format ? 'selected' : ''; ?>><?php echo html_escape($format); ?></option><?php } ?></select></div>
                    <div class="w-field"><label for="w-date">Preferred date (optional)</label><input id="w-date" name="preferred_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $value('preferred_date'); ?>" <?php echo isset($errors['preferred_date']) ? 'aria-invalid="true"' : ''; ?>></div>
                    <div class="w-field"><label for="w-attendees">Group size (optional)</label><input id="w-attendees" name="attendees" type="number" min="1" max="10000" step="1" value="<?php echo $value('attendees'); ?>" <?php echo isset($errors['attendees']) ? 'aria-invalid="true"' : ''; ?>></div>
                    <div class="w-field"><label for="w-audience">Audience / city (optional)</label><input id="w-audience" name="audience" maxlength="200" value="<?php echo $value('audience'); ?>"></div>
                    <div class="w-field w-wide"><label for="w-message">Anything else you would like us to know?</label><textarea id="w-message" name="message" rows="4" maxlength="3000" aria-describedby="w-message-help"><?php echo $value('message'); ?></textarea><small id="w-message-help">Please leave personal medical details out of this enquiry.</small></div>
                    <label class="w-consent w-wide"><input type="checkbox" name="consent" value="1" required <?php echo isset($values['consent']) && $values['consent'] === '1' ? 'checked' : ''; ?>><span>I agree to be contacted about this enquiry. <a href="<?php echo base_url('privacy-policy'); ?>">Privacy policy</a></span></label>
                </div>
                <button class="w-button w-send" type="submit">Send Enquiry</button><p class="w-note">Your preferred date and format are subject to confirmation. No payment is collected here.</p>
            </form>
        </article>
    </div></section>

    <section class="w-contact" id="contact" aria-labelledby="contact-title">
        <img src="<?php echo $media('walking-the-path.jpg'); ?>" alt="Pooja walking down a tree-lined path with arms stretched wide" width="720" height="1065" loading="lazy">
        <div class="w-contact-copy"><h2 id="contact-title">A Healthier Future Starts With Awareness.</h2><h3>Contact &amp; collaborations</h3><p>We welcome corporate and institutional collaborations. Send us an enquiry, or call or email us directly.</p><a class="w-button" href="#session-form">Corporate &amp; Institutional Enquiry</a><address><a href="tel:<?php echo html_escape($phone); ?>"><?php echo html_escape($settings->phone); ?></a><a href="mailto:<?php echo html_escape($settings->email); ?>"><?php echo html_escape($settings->email); ?></a><?php if (!empty($settings->email_secondary)) { ?><a href="mailto:<?php echo html_escape($settings->email_secondary); ?>"><?php echo html_escape($settings->email_secondary); ?></a><?php } ?><span><?php echo html_escape($settings->address_content); ?></span></address></div>
    </section>
    </main>
</div>
<footer class="w-footer w-wrap"><nav aria-label="Footer"><a href="<?php echo base_url('shop'); ?>">Shop DEXTE</a><?php foreach (array('instagram_link' => 'Instagram', 'linkedin_link' => 'LinkedIn') as $field => $label) { if (!empty($settings->$field) && preg_match('~^https://~i', $settings->$field)) { ?><a href="<?php echo html_escape($settings->$field); ?>" target="_blank" rel="noopener noreferrer"><?php echo $label; ?></a><?php } } ?><a href="<?php echo base_url('privacy-policy'); ?>">Privacy</a></nav><span>&copy; <?php echo date('Y'); ?> DEXTE</span></footer>
<script src="<?php echo base_url('assets/front/js/wellness.js'); ?>?v=<?php echo (int) filemtime(FCPATH . 'assets/front/js/wellness.js'); ?>" defer></script>
</body></html>
