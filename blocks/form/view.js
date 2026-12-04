/*
 * SpotSend: sends the form with fetch, validates the place, and fills coordinates from the
 * browser's location or a point picked on a map (Leaflet, loaded on first open). Sets --raplace-filled to the number of answered questions so a theme can
 * show progress, and adds .is-sent after a successful report. Photos picked one after another are
 * collected, with a preview and a remove button for each.
 */
(() => {
  let leaflet;
  // Leaflet loads only when a visitor opens a map, so the form stays light and no tiles are requested before that.
  const loadLeaflet = (picker) => (leaflet ||= new Promise((resolve, reject) => {
    if (!document.querySelector(`link[href="${picker.css}"]`)) {
      const link = document.createElement("link");
      link.rel = "stylesheet";
      link.href = picker.css;
      document.head.append(link);
    }
    if (window.L) return resolve(window.L);
    const script = document.createElement("script");
    script.src = picker.js;
    script.onload = () => resolve(window.L);
    script.onerror = () => { leaflet = null; reject(new Error("leaflet")); };
    document.head.append(script);
  }));

  function enhance(form) {
    const msg = JSON.parse(form.dataset.messages || "{}");
    const place = form.querySelector("input[name=place]");
    const placeError = document.getElementById(`${form.id}-place-error`);
    const status = form.querySelector(".raplace-status");
    const submit = form.querySelector(".raplace-submit");
    const locate = form.querySelector(".raplace-locate");
    const lat = form.querySelector("input[name=lat]");
    const lng = form.querySelector("input[name=lng]");
    const picker = JSON.parse(form.dataset.picker || "null");
    const pick = form.querySelector(".raplace-pick");
    const mapWrap = form.querySelector(".raplace-map-wrap");
    const mapEl = mapWrap?.querySelector(".raplace-map");
    let map = null;
    let marker = null;
    // The text this script last put in the place field; a place name replaces it only if the visitor has not edited it.
    let autoText = "";
    let lookup = 0;
    const photoInput = form.querySelector("input[type=file]");
    let photos = [];
    let previews = null;
    let addPhoto = null;
    let added = null;
    form.noValidate = true;

    const filled = () => {
      const fields = [...form.querySelectorAll("input[type=text]:not([name=website]), input[type=email], textarea")].filter((el) => el.value.trim()).length;
      const categories = form.querySelector("input[name='category[]']:checked") ? 1 : 0;
      const photo = photoInput?.files.length ? 1 : 0;
      form.style.setProperty("--raplace-filled", String(fields + categories + photo));
    };
    form.addEventListener("input", filled);
    form.addEventListener("change", filled);

    const setStatus = (text, isError) => {
      status.textContent = text;
      status.classList.toggle("is-error", Boolean(isError));
    };
    const showPlaceError = (show) => {
      placeError.hidden = !show;
      place.setAttribute("aria-invalid", show ? "true" : "false");
    };

    // The input holds the collected list, so a plain form post and FormData both send it.
    const showPhotos = () => {
      const list = new DataTransfer();
      photos.forEach((file) => list.items.add(file));
      photoInput.files = list.files;
      previews.querySelectorAll("img").forEach((img) => URL.revokeObjectURL(img.src));
      previews.replaceChildren(...photos.map((file, i) => {
        const item = document.createElement("li");
        const img = document.createElement("img");
        img.src = URL.createObjectURL(file);
        img.alt = "";
        const remove = document.createElement("button");
        remove.type = "button";
        remove.textContent = "\u00d7";
        remove.setAttribute("aria-label", msg.remove.replace("%d", i + 1));
        remove.addEventListener("click", () => {
          photos.splice(i, 1);
          showPhotos();
          filled();
          addPhoto.focus();
        });
        item.append(img, remove);
        return item;
      }));
      added.textContent = photos.length ? msg.added[photos.length - 1] : "";
    };

    if (photoInput) {
      const max = Number(photoInput.dataset.max);
      // The browser's own file control speaks the browser's language ("Choose Files"), not the
      // form's, so a button in the form's words opens it and the real input stays hidden.
      addPhoto = document.createElement("button");
      addPhoto.type = "button";
      addPhoto.className = "raplace-photo-add";
      addPhoto.textContent = msg.addPhoto;
      addPhoto.setAttribute("aria-describedby", photoInput.getAttribute("aria-describedby"));
      addPhoto.addEventListener("click", () => photoInput.click());
      added = document.createElement("p");
      added.className = "raplace-photo-count";
      added.setAttribute("aria-live", "polite");
      photoInput.classList.add("raplace-photo-input");
      photoInput.tabIndex = -1;
      photoInput.setAttribute("aria-hidden", "true");
      previews = document.createElement("ul");
      previews.className = "raplace-photos";
      photoInput.after(addPhoto, added, previews);
      // A phone's camera returns one photo per pick: each pick adds to the list instead of replacing it.
      photoInput.addEventListener("change", () => {
        const key = (f) => `${f.name}|${f.size}|${f.lastModified}`;
        const known = new Set(photos.map(key));
        photos = photos.concat([...photoInput.files].filter((f) => !known.has(key(f))));
        if (photos.length > max) {
          photos = photos.slice(0, max);
          setStatus(msg.tooMany, true);
        }
        showPhotos();
      });
      form.addEventListener("reset", () => {
        photos = [];
        showPhotos();
      });
    }

    const clearPoint = () => {
      lat.value = "";
      lng.value = "";
      autoText = "";
      lookup++;
      marker?.remove();
      marker = null;
    };

    place.addEventListener("input", () => {
      if (place.value.trim()) {
        showPlaceError(false);
      } else {
        // Emptied the field: the point goes with it. Typed details keep the point.
        clearPoint();
      }
    });

    const placeMarker = (la, ln) => {
      if (marker) {
        marker.setLatLng([la, ln]);
      } else {
        const icon = window.L.divIcon({ className: "raplace-pin", html: "<span></span>", iconSize: [28, 28], iconAnchor: [14, 34] });
        marker = window.L.marker([la, ln], { icon, draggable: true, keyboard: false }).addTo(map);
        marker.on("dragend", () => {
          const p = marker.getLatLng();
          setPoint(p.lat, p.lng, msg.picked);
        });
      }
      if (!map.getBounds().contains([la, ln])) map.setView([la, ln], Math.max(map.getZoom(), 16));
    };

    const nameFor = async (la, ln) => {
      if (!picker?.placeNames) return;
      const id = ++lookup;
      try {
        const url = new URL(picker.placeNames);
        url.searchParams.set("lat", la.toFixed(5));
        url.searchParams.set("lng", ln.toFixed(5));
        const res = await fetch(url);
        if (!res.ok) return;
        const { name } = await res.json();
        if (name && id === lookup && place.value === autoText) {
          place.value = autoText = name;
          filled();
        }
      } catch {
        // The coordinates stay in the field.
      }
    };

    function setPoint(la, ln, message) {
      lat.value = la.toFixed(6);
      lng.value = ln.toFixed(6);
      place.value = autoText = `${la.toFixed(5)}, ${ln.toFixed(5)}`;
      showPlaceError(false);
      filled();
      setStatus(message);
      if (map) placeMarker(la, ln);
      nameFor(la, ln);
    }

    const closeMap = () => {
      if (!mapWrap) return;
      mapWrap.hidden = true;
      pick.setAttribute("aria-expanded", "false");
    };

    if (pick && picker) {
      pick.hidden = false;
      pick.addEventListener("click", async () => {
        if (!mapWrap.hidden) return closeMap();
        mapWrap.hidden = false;
        pick.setAttribute("aria-expanded", "true");
        if (map) return map.invalidateSize();
        pick.setAttribute("aria-busy", "true");
        try {
          const L = await loadLeaflet(picker);
          const hasPoint = lat.value !== "";
          map = L.map(mapEl, { scrollWheelZoom: false });
          map.setView(hasPoint ? [+lat.value, +lng.value] : picker.center, hasPoint ? 16 : picker.zoom);
          L.tileLayer(picker.tiles, { attribution: picker.attribution, maxZoom: 19 }).addTo(map);
          if (hasPoint) placeMarker(+lat.value, +lng.value);
          map.on("click", (e) => setPoint(e.latlng.lat, e.latlng.lng, msg.picked));
          // Keyboard: pan with the arrows, Enter drops the pin at the centre.
          mapEl.addEventListener("keydown", (e) => {
            if (e.key !== "Enter" || e.target !== mapEl) return;
            e.preventDefault();
            const c = map.getCenter();
            setPoint(c.lat, c.lng, msg.picked);
          });
        } catch {
          map = null;
          closeMap();
        } finally {
          pick.removeAttribute("aria-busy");
        }
      });
    }

    if (locate && "geolocation" in navigator) {
      locate.hidden = false;
      locate.addEventListener("click", () => {
        locate.setAttribute("aria-busy", "true");
        locate.disabled = true;
        setStatus(msg.locating);
        const done = () => { locate.removeAttribute("aria-busy"); locate.disabled = false; };
        navigator.geolocation.getCurrentPosition(
          ({ coords }) => {
            setPoint(coords.latitude, coords.longitude, msg.located);
            done();
          },
          () => { setStatus(msg.noLocate, true); done(); },
          { enableHighAccuracy: true, timeout: 10000 }
        );
      });
    }

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (!place.value.trim()) {
        showPlaceError(true);
        place.focus();
        setStatus("");
        return;
      }
      const maxTotal = Number(photoInput?.dataset.maxTotal || 0);
      if (maxTotal && photos.reduce((sum, f) => sum + f.size, 0) > maxTotal) {
        setStatus(msg.tooLarge, true);
        return;
      }
      const url = new URL(form.action);
      url.searchParams.set("ajax", "1");
      submit.disabled = true;
      submit.setAttribute("aria-busy", "true");
      setStatus(msg.sending);
      try {
        const res = await fetch(url, { method: "POST", body: new FormData(form), credentials: "same-origin" });
        const json = await res.json().catch(() => null);
        if (!json || !json.success) throw new Error(json?.data?.message || msg.failed);
        form.classList.remove("is-sent");
        void form.offsetWidth; // restart the theme's sent animation
        form.classList.add("is-sent");
        form.reset();
        clearPoint();
        closeMap();
        form.style.setProperty("--raplace-filled", "0");
        setStatus([msg.sent, json.data.note].filter(Boolean).join(" "));
      } catch (err) {
        setStatus(err.message, true);
      } finally {
        submit.disabled = false;
        submit.removeAttribute("aria-busy");
      }
    });
  }

  document.querySelectorAll("form.raplace-form").forEach(enhance);
})();
