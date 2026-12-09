/* Pénztár: a település választása frissíti a kiszállítási napok listáját. A szerver újra ellenőriz.
 * Személyes átvételnél (bg_pickup) a település szabad szöveg (számlázási cím), és nincs kiszállítási nap. */
(function ($) {
  'use strict';
  var CFG = window.BG_DAYS || {}; var DAYS = CFG.towns || {}; var SUB = +CFG.subtotal || 0;
  var TOWNS = Object.keys(DAYS).sort(function (a, b) { return a.localeCompare(b, 'hu'); });

  function fill() {
    var town = $('#billing_city').val();
    var $day = $('#bg_day');
    if (!$day.length) return;
    var cur = $day.val();
    var list = DAYS[town] || [];
    $day.empty();
    if (!town) { $day.append(new Option('Előbb válassz települést', '')); return; }
    if (!list.length) { $day.append(new Option('Jelenleg nincs meghirdetett járat', '')); return; }
    $day.append(new Option('Válassz napot…', ''));
    list.forEach(function (d) { $day.append(new Option(d[1], d[0], false, d[0] === cur)); });
    if (!$day.val()) { var ok = list.filter(function (d) { return SUB >= d[2]; })[0]; if (ok) $day.val(ok[0]); }
  }

  function isPickup() {
    var $m = $('input.shipping_method:checked');
    if (!$m.length) $m = $('input.shipping_method[type="hidden"], select.shipping_method');
    return String($m.first().val() || '').indexOf('bg_pickup') === 0;
  }

  function mode() {
    var pick = isPickup();
    var $c = $('#billing_city');
    var val = $c.val() || '';
    if (pick && $c.is('select')) {
      $c.replaceWith($('<input type="text" class="input-text" name="billing_city" id="billing_city" autocomplete="address-level2">').val(val));
    } else if (!pick && $c.is('input')) {
      var $s = $('<select name="billing_city" id="billing_city" class="select" autocomplete="address-level2"></select>');
      $s.append(new Option('Válassz települést…', ''));
      TOWNS.forEach(function (n) { $s.append(new Option(n, n, false, n === val)); });
      $c.replaceWith($s);
      fill();
    }
    $('#bg_day_field').toggle(!pick);
  }

  $(document.body).on('change', '#billing_city', function () { if (!isPickup()) fill(); });
  $(document.body).on('updated_checkout', mode);
  $(function () { fill(); mode(); });
})(jQuery);
