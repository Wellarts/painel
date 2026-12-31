// Conta visitas e cliques em baixar, só em totais por dia. Não usa cookie nem identifica quem visita:
// o navegador guarda apenas a data da última visita, para não contar a mesma pessoa duas vezes no dia.
(function () {
  function contar(evento) {
    if (navigator.sendBeacon) navigator.sendBeacon('/acesso/' + evento);
  }
  var hoje = new Date().toLocaleDateString('sv'), evento = 'visitante';
  try {
    if (localStorage.getItem('sysmec_visita') === hoje) evento = 'abertura';
    localStorage.setItem('sysmec_visita', hoje);
  } catch (e) { /* navegador sem armazenamento: conta como visitante */ }
  contar(evento);
  document.querySelectorAll('a[download]').forEach(function (a) {
    a.addEventListener('click', function () { contar(/\.apk$/.test(a.href) ? 'android' : 'windows'); });
  });
})();
