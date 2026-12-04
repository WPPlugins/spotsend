/*
 * SpotSend: draws resolved reports on a Leaflet map. Popups are built from text nodes, so
 * nothing in a report is read as markup.
 */
(() => {
  const popup = (report, done) => {
    const box = document.createElement("div");
    box.className = "raplace-popup";
    if (report.photo) {
      const img = document.createElement("img");
      img.src = report.photo;
      img.alt = "";
      img.loading = "lazy";
      box.append(img);
    }
    const name = document.createElement("strong");
    name.textContent = report.name;
    box.append(name);
    if (report.categories.length) {
      const cats = document.createElement("span");
      cats.textContent = report.categories.join(", ");
      box.append(cats);
    }
    if (report.resolved) {
      const day = document.createElement("span");
      day.textContent = `${done}, ${report.resolved}`;
      box.append(day);
    }
    return box;
  };

  const draw = (el) => {
    const L = window.L;
    const data = JSON.parse(el.dataset.map || "null");
    if (!L || !data) return;
    const map = L.map(el, { scrollWheelZoom: false }).setView(data.center, data.zoom);
    L.tileLayer(data.tiles, { attribution: data.attribution, maxZoom: 19 }).addTo(map);
    const icon = L.divIcon({ className: "raplace-pin", html: "<span></span>", iconSize: [28, 28], iconAnchor: [14, 34], popupAnchor: [0, -30] });
    const points = data.reports.map((report) => {
      L.marker([report.lat, report.lng], { icon, title: report.name }).addTo(map).bindPopup(() => popup(report, data.done));
      return [report.lat, report.lng];
    });
    if (points.length > 1) map.fitBounds(points, { padding: [32, 32], maxZoom: 15 });
    else if (points.length) map.setView(points[0], 14);
  };

  const start = () => document.querySelectorAll(".raplace-reports-map[data-map]").forEach(draw);
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start);
  else start();
})();
