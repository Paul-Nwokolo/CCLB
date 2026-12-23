/*
 * Media window: WordPress saves the extra fields in the background but never redraws them, so a refused
 * "Show on the parish website" would stay ticked with no message. Copy the box and the message from the reply.
 */
jQuery(document).on('ajaxSuccess', (e, xhr, settings, res) => {
  if (!String(settings.data || '').includes('action=save-attachment-compat') || !res?.data?.compat?.item) return;
  const reply = new DOMParser().parseFromString(`<form>${res.data.compat.item}</form>`, 'text/html');
  const from = reply.querySelector('input[type="checkbox"][name$="[cclb_show]"]');
  if (!from) return;
  document.querySelectorAll('input[type="checkbox"][name$="[cclb_show]"]').forEach((box) => {
    if (box.name !== from.name) return;
    box.checked = from.hasAttribute('checked');
    const cell = box.closest('td');
    cell.querySelectorAll('[role="alert"]').forEach((el) => el.remove());
    const note = from.closest('td').querySelector('[role="alert"]');
    if (note) box.closest('label').after(document.importNode(note, true));
  });
});
