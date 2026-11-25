/**
 * SPOR NATION — accessibility panel.
 * A single fixed button opens a panel of display, reading and motion options.
 * Preferences persist in localStorage and are restored by the inline bootstrap
 * in functions.php before first paint.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  var fab = document.querySelector('[data-sn-a11y-toggle]');
  var panel = document.getElementById('sn-a11y-panel');
  if (!fab || !panel) return;

  var close = panel.querySelector('[data-sn-a11y-close]');
  var status = panel.querySelector('[data-sn-a11y-status]');
  var readButton = panel.querySelector('[data-sn-read]');
  var speedButtons = Array.prototype.slice.call(panel.querySelectorAll('[data-sn-rate]'));
  var sizeButtons = Array.prototype.slice.call(panel.querySelectorAll('[data-sn-text]'));
  var switches = Array.prototype.slice.call(panel.querySelectorAll('[data-sn-switch]'));

  var KEYS = {
    contrast: { key: 'snContrast', className: 'sn-contrast' },
    motion: { key: 'snStill', className: 'sn-still' },
    readability: { key: 'snReadable', className: 'sn-readable' },
    underline: { key: 'snUnderline', className: 'sn-underline' },
    focus: { key: 'snFocusMode', className: 'sn-focus-mode' }
  };

  function store(key, value) {
    try { if (value === null) window.localStorage.removeItem(key); else window.localStorage.setItem(key, value); } catch (e) {}
  }
  function read(key) {
    try { return window.localStorage.getItem(key); } catch (e) { return null; }
  }
  function announce(text) {
    if (status) status.textContent = text;
  }

  /* ------------------------------------------------------------ panel open */
  var hideTimer = 0;
  var isOpen = function () { return panel.classList.contains('is-open'); };
  function openPanel() {
    clearTimeout(hideTimer);
    panel.hidden = false;
    void panel.offsetWidth; // flush layout so the transition starts from closed
    fab.setAttribute('aria-expanded', 'true');
    panel.classList.add('is-open');
    var first = panel.querySelector('button');
    if (first) first.focus();
  }
  function closePanel(returnFocus) {
    panel.classList.remove('is-open');
    fab.setAttribute('aria-expanded', 'false');
    clearTimeout(hideTimer);
    hideTimer = setTimeout(function () {
      if (!isOpen()) panel.hidden = true;
    }, 200);
    if (returnFocus !== false) fab.focus();
  }
  fab.addEventListener('click', function () {
    if (isOpen()) closePanel(); else openPanel();
  });
  if (close) close.addEventListener('click', function () { closePanel(); });
  document.addEventListener('click', function (event) {
    if (!isOpen()) return;
    if (!panel.contains(event.target) && !fab.contains(event.target)) closePanel(false);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      if (isOpen()) { closePanel(); return; }
      if (speaking) stopReading();
    }
    if (event.altKey && (event.key === 'a' || event.key === 'A')) {
      event.preventDefault();
      if (isOpen()) closePanel(); else openPanel();
    }
    if (event.altKey && (event.key === 'r' || event.key === 'R')) {
      event.preventDefault();
      toggleReading();
    }
  });

  /* ------------------------------------------------------------ text size */
  function applySize(size) {
    root.classList.remove('sn-text-large', 'sn-text-xlarge');
    if (size === 'large' || size === 'xlarge') root.classList.add('sn-text-' + size);
    sizeButtons.forEach(function (button) {
      button.setAttribute('aria-pressed', button.getAttribute('data-sn-text') === size ? 'true' : 'false');
    });
    store('snTextSize', size === 'normal' ? null : size);
  }
  sizeButtons.forEach(function (button) {
    button.addEventListener('click', function () { applySize(button.getAttribute('data-sn-text')); });
  });
  var savedSize = read('snTextSize');
  applySize(savedSize === 'large' || savedSize === 'xlarge' ? savedSize : 'normal');

  /* ---------------------------------------------------------- on/off switches */
  function applySwitch(name, on) {
    var config = KEYS[name];
    root.classList.toggle(config.className, on);
    switches.forEach(function (button) {
      if (button.getAttribute('data-sn-switch') === name) button.setAttribute('aria-checked', on ? 'true' : 'false');
    });
    store(config.key, on ? '1' : null);
  }
  switches.forEach(function (button) {
    button.addEventListener('click', function () {
      var name = button.getAttribute('data-sn-switch');
      applySwitch(name, button.getAttribute('aria-checked') !== 'true');
    });
  });
  Object.keys(KEYS).forEach(function (name) {
    applySwitch(name, read(KEYS[name].key) === '1');
  });

  /* ---------------------------------------------------------- read aloud */
  var synth = window.speechSynthesis;
  var supported = Boolean(synth && window.SpeechSynthesisUtterance);
  var sentenceNodes = [];
  var speaking = false;
  var rate = parseFloat(read('snReadRate') || '1') || 1;

  function sentences() {
    if (sentenceNodes.length) return sentenceNodes;
    var main = document.getElementById('sn-main') || document.querySelector('main');
    if (!main) return [];
    var clone = main.cloneNode(true);
    var remove = clone.querySelectorAll('nav, footer, form, button, canvas, svg, script, style, [aria-hidden="true"], .sn-a11y-panel, .sn-showcase__stage, .sn-3d-stage');
    Array.prototype.forEach.call(remove, function (node) { node.parentNode.removeChild(node); });
    var text = (clone.textContent || '').replace(/\s+/g, ' ').trim();
    var parts = text.split(/(?<=[.!?])\s+/).filter(Boolean);
    sentenceNodes = parts.slice(0, 400);
    return sentenceNodes;
  }

  function clearHighlights() {
    Array.prototype.forEach.call(document.querySelectorAll('.sn-speaking'), function (node) {
      node.classList.remove('sn-speaking');
      node.removeAttribute('data-speaking');
    });
  }

  function highlight(index) {
    clearHighlights();
    var node = document.querySelector('[data-sn-sentence="' + index + '"]');
    if (!node) return;
    node.classList.add('sn-speaking');
    var rect = node.getBoundingClientRect();
    if (rect.top < 80 || rect.bottom > window.innerHeight - 40) {
      node.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
  }

  function wrapSentences() {
    // Insert non-destructive markers the reader can highlight. Each block that
    // contains a sentence gets a data attribute; the highlighter tints the block.
    var main = document.getElementById('sn-main') || document.querySelector('main');
    if (!main) return;
    var blocks = main.querySelectorAll('p, li, h1, h2, h3, figcaption');
    Array.prototype.forEach.call(blocks, function (block, index) {
      if (block.querySelector('[data-sn-sentence]')) return;
      block.setAttribute('data-sn-sentence', String(index));
    });
  }

  function stopReading() {
    if (synth) synth.cancel();
    speaking = false;
    clearHighlights();
    if (readButton) readButton.setAttribute('aria-pressed', 'false');
    announce('Okuma durduruldu.');
  }

  function startReading() {
    var parts = sentences();
    if (!supported || !parts.length) {
      announce('Bu tarayıcıda yüksek sesle okuma kullanılamıyor.');
      return;
    }
    wrapSentences();
    var queue = parts.map(function (text, index) {
      var utterance = new SpeechSynthesisUtterance(text);
      utterance.lang = 'tr-TR';
      utterance.rate = rate;
      utterance.onstart = function () { highlight(index); };
      utterance.onboundary = function () { highlight(index); };
      return utterance;
    });
    var voices = synth.getVoices() || [];
    var turkish = voices.filter(function (voice) { return (voice.lang || '').toLowerCase().indexOf('tr') === 0; });
    queue.forEach(function (utterance) {
      if (turkish.length) utterance.voice = turkish[0];
      synth.speak(utterance);
    });
    queue[queue.length - 1].onend = function () {
      speaking = false;
      clearHighlights();
      if (readButton) readButton.setAttribute('aria-pressed', 'false');
      announce('Okuma tamamlandı.');
    };
    speaking = true;
    if (readButton) readButton.setAttribute('aria-pressed', 'true');
    announce('Okunuyor.');
  }

  function toggleReading() { if (speaking) stopReading(); else startReading(); }

  if (!supported) {
    if (readButton) {
      readButton.disabled = true;
      readButton.title = 'Bu tarayıcı yüksek sesle okumayı desteklemiyor.';
    }
  } else {
    if (readButton) readButton.addEventListener('click', toggleReading);
    speedButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        rate = parseFloat(button.getAttribute('data-sn-rate')) || 1;
        store('snReadRate', String(rate));
        speedButtons.forEach(function (item) {
          item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
        });
        if (speaking) { stopReading(); startReading(); }
      });
    });
    var savedRate = String(rate);
    speedButtons.forEach(function (item) {
      item.setAttribute('aria-pressed', item.getAttribute('data-sn-rate') === savedRate ? 'true' : 'false');
    });
    window.addEventListener('beforeunload', function () { if (synth) synth.cancel(); });
    document.addEventListener('visibilitychange', function () {
      if (document.hidden && speaking) stopReading();
    });
  }

  /* --------------------------------------------------------------- reset */
  var reset = panel.querySelector('[data-sn-a11y-reset]');
  if (reset) {
    reset.addEventListener('click', function () {
      if (synth && speaking) synth.cancel();
      speaking = false;
      clearHighlights();
      Object.keys(KEYS).forEach(function (name) { applySwitch(name, false); });
      applySize('normal');
      store('snReadRate', null);
      announce('Erişilebilirlik ayarları sıfırlandı.');
    });
  }
})();
