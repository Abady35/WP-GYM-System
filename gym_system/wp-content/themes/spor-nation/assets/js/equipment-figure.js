/**
 * Toggle the optional Three.js "360° spin" viewer on equipment detail pages.
 * The detailed figure is the default visual; this keeps the old interaction
 * available without loading or showing it until it is asked for.
 */
(function () {
  'use strict';
  var button = document.querySelector('[data-sn-spin]');
  var stage = document.getElementById('sn-spin-stage');
  if (!button || !stage) return;

  button.addEventListener('click', function () {
    var open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', open ? 'false' : 'true');
    stage.hidden = open;
    if (!open) {
      // The renderer measured a hidden canvas as 0×0; remeasure it now.
      window.dispatchEvent(new Event('resize'));
      var canvas = stage.querySelector('canvas');
      if (canvas) canvas.focus();
    }
  });
})();
