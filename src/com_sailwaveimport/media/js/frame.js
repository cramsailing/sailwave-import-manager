/*
 * Fits a sandboxed results frame to its content. The page inside the frame reports its size and
 * asks for scrolling by message; this is the other end of that conversation.
 */
(function () {
  'use strict';

  var frames = Array.prototype.slice.call(document.querySelectorAll('iframe[data-sailwave-frame]'));

  if (!frames.length) {
    return;
  }

  function fit(frame) {
    var scroller = frame.parentNode;
    var needed = parseInt(frame.getAttribute('data-content-width') || '0', 10);

    // As wide as the widest table, inside a box that scrolls sideways when the screen is narrower.
    frame.style.width = Math.max(scroller.clientWidth, needed) + 'px';
  }

  window.addEventListener('message', function (event) {
    var data = event.data;

    // The framed page has no origin of its own, so the sender is identified by the frame itself.
    var frame = frames.filter(function (f) { return f.contentWindow === event.source; })[0];

    if (!frame || !data || data.sailwave !== 1) {
      return;
    }

    if (data.type === 'size') {
      var height = parseInt(data.height, 10);
      var width = parseInt(data.width, 10);

      if (height > 0 && height < 1000000) {
        frame.style.height = height + 'px';
      }

      frame.setAttribute('data-content-width', width > 0 && width < 1000000 ? String(width) : '0');
      fit(frame);
    } else if (data.type === 'scroll') {
      var y = parseInt(data.y, 10);

      if (!isNaN(y)) {
        var offset = parseInt(frame.getAttribute('data-scroll-offset') || '0', 10);
        window.scrollTo({ top: Math.max(0, frame.getBoundingClientRect().top + window.pageYOffset + y - offset), behavior: 'smooth' });
      }
    }
  });

  window.addEventListener('resize', function () { frames.forEach(fit); });

  // Tell the framed page how far its box has scrolled sideways, so it can keep the rank and skipper in view.
  frames.forEach(function (frame) {
    if (frame.getAttribute('data-pan') !== '1') {
      return;
    }

    var waiting = false;

    frame.parentNode.addEventListener('scroll', function () {
      if (waiting) {
        return;
      }

      waiting = true;
      window.requestAnimationFrame(function () {
        waiting = false;
        frame.contentWindow.postMessage({ sailwave: 1, type: 'pan', x: frame.parentNode.scrollLeft }, '*');
      });
    }, { passive: true });
  });
})();
