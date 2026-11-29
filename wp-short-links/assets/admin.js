/* Short Links admin: copy buttons, delete confirmation, Media Library picker. */
(function ($) {
  'use strict';

  var L = window.wpshlAdmin || {};

  function fallbackCopy(text) {
    var t = document.createElement('textarea');
    t.value = text;
    t.setAttribute('readonly', '');
    t.style.position = 'fixed';
    t.style.opacity = '0';
    document.body.appendChild(t);
    t.select();
    try { document.execCommand('copy'); } catch (e) { /* nothing more we can do */ }
    document.body.removeChild(t);
  }

  function copy(text, button) {
    var done = function () {
      var label = button.textContent;
      button.textContent = L.copied || 'Copied';
      button.disabled = true;
      setTimeout(function () {
        button.textContent = label;
        button.disabled = false;
      }, 1500);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, function () { fallbackCopy(text); done(); });
    } else {
      fallbackCopy(text);
      done();
    }
  }

  $(document).on('click', '.wpshl-copy', function (e) {
    e.preventDefault();
    copy(this.getAttribute('data-copy'), this);
  });

  $(document).on('click', '.wpshl-delete', function (e) {
    if (!window.confirm(L.confirmDelete)) e.preventDefault();
  });

  var frame;
  $(document).on('click', '.wpshl-media', function (e) {
    e.preventDefault();
    if (!window.wp || !wp.media) return;
    if (!frame) {
      frame = wp.media({ title: L.mediaTitle, button: { text: L.mediaButton }, multiple: false });
      frame.on('select', function () {
        var file = frame.state().get('selection').first().toJSON();
        $('#wpshl-target').val(file.url);
        if (!$('#wpshl-title').val() && file.title) $('#wpshl-title').val(file.title);
      });
    }
    frame.open();
  });

  $(document).on('input', '#wpshl-prefix', function () {
    $('#wpshl-prefix-preview').text(this.value.toLowerCase().replace(/^\/+|\/+$/g, '') || '…');
  });
})(jQuery);
