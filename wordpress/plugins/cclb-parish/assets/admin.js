/* Parish Details: add/remove rows, pick photos (their ids are saved). No dependencies. */
(function () {
  document.addEventListener('click', function (e) {
    var t = e.target;
    if (t.matches('[data-add]')) {
      var rep = t.closest('[data-repeater]');
      var tpl = rep.querySelector('template[data-template]');
      var rows = rep.querySelector('[data-rows]');
      var idx = Date.now().toString(36) + Math.floor(Math.random() * 1000);
      var holder = document.createElement('div');
      holder.innerHTML = tpl.innerHTML.split('__i__').join(idx);
      while (holder.firstElementChild) rows.appendChild(holder.firstElementChild);
    } else if (t.matches('[data-remove]')) {
      var row = t.closest('[data-row]');
      if (row) row.remove();
    } else if (t.matches('[data-pick-id]')) {
      var box = t.closest('[data-row], .cclb-slot');
      var frame = wp.media({ title: 'Choose a parish photo', multiple: false, library: { type: 'image' } });
      frame.on('select', function () {
        var a = frame.state().get('selection').first().toJSON();
        box.querySelector('[data-id]').value = a.id;
        var url = box.querySelector('[data-image]');
        if (url) url.value = (a.sizes && a.sizes.large ? a.sizes.large.url : a.url);
        var th = box.querySelector('[data-thumb]');
        var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
        th.innerHTML = '';
        var im = document.createElement('img'); im.src = src; im.alt = '';
        th.appendChild(im);
      });
      frame.open();
    } else if (t.matches('[data-clear-id]')) {
      var b2 = t.closest('.cclb-slot');
      b2.querySelector('[data-id]').value = '0';
      b2.querySelector('[data-thumb]').innerHTML = '<span>No photo</span>';
    }
  });
})();
