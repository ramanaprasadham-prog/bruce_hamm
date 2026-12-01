(function ($) {
  'use strict';

  function openFrame(title, libraryType, onSelect) {
    var frame = wp.media({
      title: title,
      button: { text: 'Use this file' },
      multiple: false,
      library: libraryType ? { type: libraryType } : undefined,
    });

    frame.on('select', function () {
      var file = frame.state().get('selection').first().toJSON();
      onSelect(file);
    });

    frame.open();
  }

  $(document).on('click', '.bruce-select-audio', function (event) {
    event.preventDefault();
    var row = $(this).closest('tr');
    openFrame('Select audio', 'audio', function (file) {
      row.find('.track-audio-id').val(file.id);
      row.find('.track-audio-name').text(file.filename || file.title || 'Selected');
    });
  });

  $(document).on('click', '.bruce-add-track', function (event) {
    event.preventDefault();
    var body = $('#bruce-tracks tbody');
    var row = body.find('tr').first().clone();
    row.find('input').val('');
    row.find('.track-audio-name').text('No file selected');
    body.append(row);
  });

  $(document).on('click', '.bruce-remove-track', function (event) {
    event.preventDefault();
    var body = $(this).closest('tbody');
    if (body.find('tr').length === 1) {
      body.find('input').val('');
      body.find('.track-audio-name').text('No file selected');
      return;
    }
    $(this).closest('tr').remove();
  });

  $(document).on('click', '.bruce-select-poster', function (event) {
    event.preventDefault();
    openFrame('Select poster', 'image', function (file) {
      $('#event_poster').val(file.url);
      if (!$('#event_poster_alt').val() && (file.alt || file.title)) {
        $('#event_poster_alt').val(file.alt || file.title);
      }
    });
  });

  function markImageFieldTouched(target) {
    var form = target.closest('form');
    if (!form.length || form.find('input[name="video_channel_image_touched"]').length) {
      form.find('input[name="video_channel_image_touched"]').val('1');
      return;
    }
    form.append('<input type="hidden" name="video_channel_image_touched" value="1">');
  }

  $(document).on('click', '.bruce-select-image-field', function (event) {
    event.preventDefault();
    var target = $($(this).data('target'));
    var preview = $($(this).data('preview'));
    openFrame('Select image', 'image', function (file) {
      target.val(file.id);
      markImageFieldTouched(target);
      var url = file.sizes && file.sizes.medium ? file.sizes.medium.url : file.url;
      var safeUrl = String(url || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
      preview.html('<img src="' + safeUrl + '" alt="" style="max-width:240px;height:auto;">');
    });
  });

  $(document).on('click', '.bruce-clear-image-field', function (event) {
    event.preventDefault();
    var target = $($(this).data('target'));
    target.val('');
    markImageFieldTouched(target);
    $($(this).data('preview')).empty();
  });
})(jQuery);
