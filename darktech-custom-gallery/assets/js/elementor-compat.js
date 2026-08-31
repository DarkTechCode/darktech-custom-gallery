/**
 * Совместимость с Elementor: виджет «Галерея» (e-gallery) вычисляет раскладку
 * один раз при инициализации и пересчитывает её только по window resize.
 * Если галерея была скрыта в этот момент (закрытый пункт аккордеона, неактивная
 * вкладка), ширина контейнера равна нулю и размеры элементов становятся NaN —
 * галерея не отображается. Здесь мы имитируем resize в момент раскрытия
 * контейнеров, заставляя e-gallery пересчитать раскладку.
 */
(function () {
  "use strict";

  function triggerRelayout() {
    window.dispatchEvent(new Event("resize"));
  }

  // Nested Accordion Elementor использует нативные <details>; событие toggle
  // не всплывает, поэтому слушаем его на фазе перехвата
  document.addEventListener("toggle", triggerRelayout, true);

  // Классические аккордеон и вкладки Elementor раскрываются с анимацией,
  // поэтому даём ей завершиться до пересчёта
  document.addEventListener("click", function (event) {
    if (event.target.closest(".elementor-tab-title")) {
      setTimeout(triggerRelayout, 400);
    }
  });
})();
