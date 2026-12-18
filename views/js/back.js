/*
 * m4p_heroslider
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */
/**
 * Slide form: when a video file is chosen, its first frame is drawn in the browser and attached to the
 * form as the poster file, so the photo shown until the video loads needs no separate upload and no
 * server tools. A photo chosen in the photo field still wins on the server.
 */
(function () {
  'use strict';

  function captureFirstFrame(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file);
      var video = document.createElement('video');
      video.muted = true;
      video.playsInline = true;
      video.preload = 'auto';
      video.addEventListener('error', function () { URL.revokeObjectURL(url); reject(new Error('video')); });
      video.addEventListener('loadeddata', function () { video.currentTime = 0.05; });
      video.addEventListener('seeked', function () {
        var canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        URL.revokeObjectURL(url);
        canvas.toBlob(function (blob) { blob ? resolve(blob) : reject(new Error('frame')); }, 'image/jpeg', 0.9);
      }, { once: true });
      video.src = url;
    });
  }

  function attachPoster(field, blob) {
    var name = field.getAttribute('data-m4p-hero-poster');
    var input = field.form.querySelector('input[name="' + name + '"]');
    if (!input) {
      input = document.createElement('input');
      input.type = 'file';
      input.name = name;
      input.hidden = true;
      field.form.appendChild(input);
    }
    var transfer = new DataTransfer();
    transfer.items.add(new File([blob], 'poster.jpg', { type: 'image/jpeg' }));
    input.files = transfer.files;
  }

  function showFrame(field, blob) {
    var thumb = field.closest('.m4p-upload').querySelector('.m4p-upload__thumb');
    var img = document.createElement('img');
    img.alt = '';
    img.src = URL.createObjectURL(blob);
    thumb.innerHTML = '';
    thumb.appendChild(img);
  }

  document.addEventListener('change', function (event) {
    var field = event.target;
    if (!field.matches || !field.matches('input[data-m4p-hero-poster]') || !field.files || !field.files[0]) { return; }
    captureFirstFrame(field.files[0]).then(function (blob) {
      attachPoster(field, blob);
      showFrame(field, blob);
    }).catch(function () { /* the browser cannot decode this file; the server keeps any photo given */ });
  });
})();
