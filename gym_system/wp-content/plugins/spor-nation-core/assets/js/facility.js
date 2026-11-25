/* global SN_FACILITY, SN_BOOKING */
(function () {
  'use strict';

  var root = document.querySelector('[data-sn-facility]');
  if (!root || typeof SN_FACILITY === 'undefined' || typeof SN_BOOKING === 'undefined') return;

  var halls = SN_FACILITY.halls || {};
  var amenities = SN_FACILITY.amenities || {};
  var i18n = SN_FACILITY.i18n || {};
  var nameEl = root.querySelector('[data-sn-facility-name]');
  var metaEl = root.querySelector('[data-sn-facility-meta]');
  var slotsEl = root.querySelector('[data-sn-facility-slots]');
  var bookEl = root.querySelector('[data-sn-facility-book]');
  var dateEl = root.querySelector('[data-sn-facility-date]');
  var amenityText = root.querySelector('[data-sn-facility-amenity-text]');
  var backBtn = root.querySelector('[data-sn-facility-back]');
  var picks = Array.prototype.slice.call(root.querySelectorAll('[data-sn-facility-pick]'));
  var amenityButtons = Array.prototype.slice.call(root.querySelectorAll('[data-sn-facility-amenity]'));
  var current = halls['merkez-basketbol-salonu'] ? 'merkez-basketbol-salonu' : (Object.keys(halls)[0] || '');
  var request = 0;
  var mode = 'hall';

  function showHallUI(show) {
    if (slotsEl) slotsEl.hidden = !show;
    if (bookEl) bookEl.hidden = !show;
    if (dateEl && dateEl.parentElement) dateEl.parentElement.hidden = !show;
    if (amenityText) amenityText.hidden = show;
    if (backBtn) backBtn.hidden = show;
  }

  function setActive(slug, moveCamera) {
    if (!halls[slug]) return;
    if (moveCamera === undefined) moveCamera = true;
    current = slug;
    mode = 'hall';
    showHallUI(true);
    var hall = halls[slug];

    if (nameEl) nameEl.textContent = hall.name;
    if (metaEl) {
      var parts = [hall.sport, hall.court, hall.capacity + ' kişi', hall.size, hall.price + ' ₺/saat'];
      if (hall.referee) parts.push(i18n.referee || 'Hakem hizmeti mevcut');
      metaEl.textContent = parts.filter(Boolean).join(' · ');
    }
    if (bookEl) bookEl.href = hall.url;

    picks.forEach(function (button) {
      button.setAttribute('aria-pressed', button.getAttribute('data-sn-facility-pick') === slug ? 'true' : 'false');
    });
    amenityButtons.forEach(function (button) { button.setAttribute('aria-pressed', 'false'); });
    if (moveCamera && window.SN3D && typeof window.SN3D.focusHall === 'function') {
      window.SN3D.focusHall(slug);
    }
    loadSlots();
  }

  function showAmenity(slug, moveCamera) {
    var amenity = amenities[slug];
    if (!amenity) return;
    if (moveCamera === undefined) moveCamera = true;
    mode = 'amenity';
    request++;
    showHallUI(false);

    if (nameEl) nameEl.textContent = amenity.name;
    if (metaEl) metaEl.textContent = amenity.short || '';
    if (amenityText) amenityText.textContent = amenity.content || amenity.short || '';
    amenityButtons.forEach(function (button) {
      button.setAttribute('aria-pressed', button.getAttribute('data-sn-facility-amenity') === slug ? 'true' : 'false');
    });
    picks.forEach(function (button) { button.setAttribute('aria-pressed', 'false'); });
    if (moveCamera && window.SN3D && typeof window.SN3D.focusAmenity === 'function') {
      window.SN3D.focusAmenity(slug);
    }
  }

  function loadSlots() {
    if (!slotsEl || !halls[current] || mode !== 'hall') return;
    var id = ++request;
    var date = dateEl && dateEl.value ? dateEl.value : new Date().toISOString().slice(0, 10);
    var params = new URLSearchParams({ action: 'sn_hall_slots', nonce: SN_BOOKING.nonce, hall_id: halls[current].id, date: date });
    slotsEl.innerHTML = '<p class="sn-facility__hint">' + (i18n.loading || 'Uygun saatler yükleniyor…') + '</p>';

    fetch(SN_BOOKING.ajaxUrl + '?' + params.toString(), { credentials: 'same-origin' })
      .then(function (response) { return response.json(); })
      .then(function (response) {
        if (id !== request || mode !== 'hall') return;
        var slots = response && response.success && response.data ? (response.data.slots || []) : [];
        renderSlots(slots);
      })
      .catch(function () {
        if (id !== request || mode !== 'hall') return;
        slotsEl.innerHTML = '<p class="sn-facility__hint">' + (i18n.error || 'Müsaitlik yüklenemedi.') + '</p>';
      });
  }

  function renderSlots(slots) {
    var free = slots.filter(function (slot) { return slot.available; });
    if (!free.length) {
      slotsEl.innerHTML = '<p class="sn-facility__hint">' + (i18n.none || 'Bu tarihte uygun saat yok.') + '</p>';
      return;
    }
    var html = '<p class="sn-facility__count"><strong>' + free.length + '</strong> ' + (i18n.free || 'uygun saat') + '</p><div class="sn-facility__slots-grid">';
    free.slice(0, 8).forEach(function (slot) {
      html += '<span class="sn-facility__slot">' + (slot.label || slot.time) + '</span>';
    });
    html += '</div>';
    slotsEl.innerHTML = html;
  }

  picks.forEach(function (button) {
    button.addEventListener('click', function () { setActive(button.getAttribute('data-sn-facility-pick')); });
  });
  amenityButtons.forEach(function (button) {
    button.addEventListener('click', function () { showAmenity(button.getAttribute('data-sn-facility-amenity')); });
  });
  if (backBtn) backBtn.addEventListener('click', function () { setActive(current); });

  document.addEventListener('sn:hallselected', function (event) {
    if (event.detail && event.detail.slug) setActive(event.detail.slug);
  });
  document.addEventListener('sn:amenityselected', function (event) {
    if (event.detail && event.detail.slug) showAmenity(event.detail.slug);
  });

  if (dateEl) dateEl.addEventListener('change', loadSlots);

  setActive(current, false);
})();
