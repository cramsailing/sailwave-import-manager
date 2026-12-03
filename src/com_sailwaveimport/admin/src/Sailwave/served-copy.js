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


  // Keeping the rank and the skipper in view while the race columns scroll sideways. The page around this
  // frame does the scrolling, so it reports how far it has scrolled; this copy then holds those cells back.
  var frozen = null;

  function prepareFrozen() {
    frozen = [];

    var tables = document.querySelectorAll('table.summarytable');

    for (var t = 0; t < tables.length; t++) {
      var cols = tables[t].querySelectorAll('colgroup > col');
      var wanted = [];

      for (var c = 0; c < cols.length; c++) {
        var name = cols[c].className;

        if (name === 'rank' || name === 'helmname') {
          wanted.push(c);
        }
      }

      if (!wanted.length) {
        continue;
      }

      var held = 0;
      var cells = [];

      for (var w = 0; w < wanted.length; w++) {
        var column = [];
        var rows = tables[t].rows;

        for (var r = 0; r < rows.length; r++) {
          if (rows[r].cells.length > wanted[w]) {
            var cell = rows[r].cells[wanted[w]];

            // Cells need a solid background, or the columns passing underneath show through.
            if (/rgba\(0, 0, 0, 0\)|transparent/.test(window.getComputedStyle(cell).backgroundColor)) {
              cell.style.backgroundColor = '#fff';
            }

            cell.style.position = 'relative';
            cell.style.zIndex = '2';
            column.push(cell);
          }
        }

        if (column.length) {
          frozen.push({ cells: column, left: column[0].getBoundingClientRect().left + window.pageXOffset, hold: held });
          held += column[0].getBoundingClientRect().width;
        }
      }
    }
  }

  function pan(x) {
    if (frozen === null) {
      prepareFrozen();
    }

    for (var i = 0; i < frozen.length; i++) {
      var shift = Math.max(0, x + frozen[i].hold - frozen[i].left);

      for (var j = 0; j < frozen[i].cells.length; j++) {
        frozen[i].cells[j].style.transform = shift ? 'translateX(' + shift + 'px)' : '';
      }
    }
  }

  window.addEventListener('message', function (event) {
    // Only the page around this frame may drive it.
    if (event.source === window.parent && event.data && event.data.sailwave === 1 && event.data.type === 'pan') {
      pan(parseFloat(event.data.x) || 0);
    }
  });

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
