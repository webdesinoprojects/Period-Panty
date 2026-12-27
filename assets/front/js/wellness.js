(function () {
    'use strict';

    var topic = document.getElementById('w-topic');
    document.querySelectorAll('[data-wellness-topic]').forEach(function (link) {
        link.addEventListener('click', function () {
            if (!topic) { return; }
            topic.value = link.getAttribute('data-wellness-topic');
            topic.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    var rail = document.getElementById('w-reel-track');
    document.querySelectorAll('[data-reel-direction]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!rail) { return; }
            var direction = button.getAttribute('data-reel-direction') === '-1' ? -1 : 1;
            var reduced = typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            rail.scrollBy({ left: direction * Math.max(200, rail.clientWidth * 0.8), behavior: reduced ? 'auto' : 'smooth' });
        });
    });

    var players = Array.prototype.slice.call(document.querySelectorAll('[data-wellness-reel]'));
    players.forEach(function (player) {
        player.addEventListener('play', function () {
            players.forEach(function (other) {
                if (other !== player && !other.paused) { other.pause(); }
            });
        });
    });

    // Match User_model::normalise_phone for early feedback; the server remains
    // authoritative. Do not change the submitted phone or send it to tracking.
    var mobile = document.getElementById('w-mobile');
    if (mobile) {
        var validatePhone = function () {
            var raw = mobile.value.trim();
            var valid = raw === '';
            if (/^[+0-9().\s-]{10,24}$/.test(raw)) {
                var digits = raw.replace(/[^0-9]/g, '');
                var prefix = digits.length > 10 ? digits.slice(0, -10) : '';
                var number = digits.slice(-10);
                valid = ['', '0', '91', '0091'].indexOf(prefix) !== -1 && /^[0-9]{10}$/.test(number) && !/^([0-9])\1{9}$/.test(number);
            }
            mobile.setCustomValidity(valid ? '' : 'Enter a valid 10-digit phone number. You can include +91.');
        };
        mobile.addEventListener('input', validatePhone);
        mobile.addEventListener('change', validatePhone);
        validatePhone();
    }

    var feedback = document.querySelector('.w-feedback');
    if (feedback) { feedback.focus(); }
}());
