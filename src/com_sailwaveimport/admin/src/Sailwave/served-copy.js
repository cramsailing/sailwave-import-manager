/*
 * Added to the SERVED copy of a results file only. The stored file is never changed.
 * It runs inside a sandboxed frame, so it can only talk to the page around it by message.
 */
(function () {
  'use strict';

  if (window.parent === window) {
    return; // Opened on its own: nothing to report to.
  }

  var lastKey = '';

  // The frame is as large as its content, so nothing inside should scroll. Every swipe then belongs to the
  // page around it, which scrolls sideways when the screen is narrow.
  document.documentElement.style.overflow = 'hidden';

  function send(message) {
    message.sailwave = 1;
    window.parent.postMessage(message, '*');
  }

  function measure() {
    // The content box of the page, not scrollHeight: scrollHeight can never be smaller than the
    // frame, so a frame sized from it would only ever grow.
    var height = Math.ceil(document.documentElement.getBoundingClientRect().height);

    // The widest results table. Tables sized as a percentage (page headers) are ignored on purpose:
    // they follow the frame, so measuring them would make the frame grow without limit.
    var width = 0;
    var tables = document.querySelectorAll('table.summarytable, table.racetable');

    // The right edge of the table, not just its width: the page margin and any offset count too. Measured
    // short, the framed page overflows sideways by a few pixels and scrolls on its own, which on a phone
    // fights the outer scrolling box.
    var margin = parseInt(window.getComputedStyle(document.body).marginRight, 10) || 0;

    for (var i = 0; i < tables.length; i++) {
      width = Math.max(width, Math.ceil(tables[i].getBoundingClientRect().right + window.pageXOffset) + margin);
    }

    var key = height + 'x' + width;

    if (key !== lastKey) {
      lastKey = key;
      send({ type: 'size', height: height, width: width });
    }
  }

  // In a frame as tall as its content there is nothing to scroll, so # links ask the page to scroll.
  document.addEventListener('click', function (event) {
    var link = event.target && event.target.closest ? event.target.closest('a[href^="#"]') : null;

    if (!link) {
      return;
    }

    var id = link.getAttribute('href').slice(1);

    try {
      id = decodeURIComponent(id);
    } catch (e) {
      // Leave the id as it is.
    }

    var target = id ? document.getElementById(id) : null;

    if (!target) {
      return;
    }

    event.preventDefault();
    send({ type: 'scroll', y: Math.round(target.getBoundingClientRect().top + window.pageYOffset) });
  });

  window.addEventListener('load', measure);
  window.addEventListener('resize', measure);

  if (window.ResizeObserver) {
    new ResizeObserver(measure).observe(document.documentElement);
  }

  measure();
})();
