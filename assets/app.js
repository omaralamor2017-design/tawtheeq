document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
document.querySelectorAll('form[data-editor]').forEach((form) => Tawtheeq.edit(form));
// Custom templates: shrink long names once the fonts are in.
if (document.querySelector('.certificate.custom')) document.fonts.ready.then(() => Tawtheeq.fit());
