(function () {
    'use strict';
    var desktop = window.matchMedia('(min-width: 761px)');
    document.querySelectorAll('.tunique-guide-contents').forEach(function (contents) {
        var label = contents.querySelector('summary span');
        var count = contents.querySelectorAll('.tunique-guide-list li').length;
        function updateLabel() { if (label) { label.textContent = count + '記事の目次を' + (contents.open ? '閉じる' : '開く'); } }
        function adapt() { contents.open = desktop.matches; updateLabel(); }
        adapt();
        contents.addEventListener('toggle', updateLabel);
        desktop.addEventListener('change', adapt);
    });
}());
