(function () {
  "use strict";

  window.XintraTabulatorFillWidth = function (table, tableElement = table?.element) {
    if (!table || typeof table.getColumns !== "function") return;

    let scheduled = false;

    const resizeColumns = () => {
      scheduled = false;

      const header = tableElement?.querySelector(".tabulator-header");
      if (!header) return;

      const columns = table.getColumns().filter((column) => column.isVisible());
      if (!columns.length) return;

      const currentVisualWidth = columns.reduce((total, column) => {
        const element = column.getElement();
        return total + (element?.getBoundingClientRect().width || 0);
      }, 0);
      const freeVisualWidth = header.getBoundingClientRect().width - currentVisualWidth;
      if (freeVisualWidth < 2) return;

      const pageZoom = Number.parseFloat(getComputedStyle(document.documentElement).zoom) || 1;
      const freeCssWidth = freeVisualWidth / pageZoom;
      const weights = columns.map((column) => {
        const configuredWeight = Number(column.getDefinition().widthGrow);
        return Number.isFinite(configuredWeight) && configuredWeight > 0 ? configuredWeight : 1;
      });
      const totalWeight = weights.reduce((total, weight) => total + weight, 0);

      columns.forEach((column, index) => {
        const currentWidth = column.getWidth();
        if (Number.isFinite(currentWidth)) {
          column.setWidth(currentWidth + freeCssWidth * weights[index] / totalWeight);
        }
      });
    };

    const scheduleResize = () => {
      if (scheduled) return;
      scheduled = true;
      requestAnimationFrame(() => requestAnimationFrame(resizeColumns));
    };

    table.on("tableBuilt", scheduleResize);
    table.on("renderComplete", scheduleResize);
  };
})();
