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
    var feedback = document.querySelector('.w-feedback');
    if (feedback) { feedback.focus(); }
}());
