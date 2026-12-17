/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/* AngelMotors part viewer (real material only).
   <div data-viewer3d [data-spin='["f1.jpg", ...]'] [data-src="scan.glb"]>
   360° photo spin of the actual part, or an uploaded 3D scan (.glb). three.js is only
   downloaded when a 3D scan is shown. */
(function () {
  'use strict';
  const views = Array.from(document.querySelectorAll('[data-viewer3d]'));
  if (!views.length) return;

  /* ---------------- 360° photo spin (drag left/right, like a car configurator) ---------------- */
  const startSpin = (el, frames) => {
    el.classList.add('is-spin');
    const img = document.createElement('img');
    img.alt = ''; img.draggable = false; img.src = frames[0];
    el.prepend(img);
    frames.slice(1).forEach((f) => { const p = new Image(); p.src = f; }); // preload
    let i = 0, startX = 0, startI = 0, dragging = false, auto = true;
    const show = (n) => { i = ((n % frames.length) + frames.length) % frames.length; img.src = frames[i]; };
    const step = Math.max(6, el.clientWidth / (frames.length * 1.5)); // pixels per frame
    el.addEventListener('pointerdown', (e) => { dragging = true; auto = false; startX = e.clientX; startI = i; el.setPointerCapture(e.pointerId); el.classList.add('is-grabbing'); });
    el.addEventListener('pointermove', (e) => { if (dragging) show(startI - Math.round((e.clientX - startX) / step)); });
    el.addEventListener('pointerup', () => { dragging = false; el.classList.remove('is-grabbing'); });
    el.tabIndex = 0;
    el.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') { auto = false; show(i + 1); } if (e.key === 'ArrowRight') { auto = false; show(i - 1); } });
    const tick = () => { if (auto && el.offsetParent) show(i + 1); setTimeout(tick, 110); };
    setTimeout(tick, 600);
  };

  /* ---------------- three.js loading ---------------- */
  const CDN = 'https://cdn.jsdelivr.net/npm/three@0.128.0/';
  const load = (src) => new Promise((ok, fail) => { const s = document.createElement('script'); s.src = CDN + src; s.onload = ok; s.onerror = fail; document.head.append(s); });
  let threeReady = null;
  const getThree = () => threeReady || (threeReady = load('build/three.min.js')
    .then(() => Promise.all(['examples/js/controls/OrbitControls.js', 'examples/js/loaders/GLTFLoader.js', 'examples/js/environments/RoomEnvironment.js'].map(load)))
    .then(() => window.THREE));

  /* ---------------- 3D scene ---------------- */
  const start3D = (el, src) => getThree().then((T) => {
    const w = () => el.clientWidth, h = () => el.clientHeight;
    const renderer = new T.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(2, window.devicePixelRatio || 1));
    renderer.setSize(w(), h());
    renderer.outputEncoding = T.sRGBEncoding;
    renderer.toneMapping = T.ACESFilmicToneMapping;
    el.prepend(renderer.domElement);
    const scene = new T.Scene();
    const pmrem = new T.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new T.RoomEnvironment(), 0.04).texture;
    renderer.toneMappingExposure = 0.85;
    scene.add(new T.HemisphereLight(0xffffff, 0x444444, 0.6));
    const sun = new T.DirectionalLight(0xffffff, 1.1); sun.position.set(3, 4, 5); scene.add(sun);
    const camera = new T.PerspectiveCamera(35, w() / h(), 0.01, 100);
    const controls = new T.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true; controls.autoRotate = true; controls.autoRotateSpeed = 2.2; controls.enablePan = false;
    const frame = (obj) => {
      const box = new T.Box3().setFromObject(obj), size = box.getSize(new T.Vector3()), centre = box.getCenter(new T.Vector3());
      obj.position.sub(centre);
      const r = size.length() / 2 || 1;
      camera.position.copy(new T.Vector3(1.6, 0.9, 2.4).normalize().multiplyScalar(r * 4));
      controls.minDistance = r * 1.6; controls.maxDistance = r * 7;
      controls.target.set(0, 0, 0); controls.update(); controls.saveState();
    };
    const put = (obj) => { scene.add(obj); frame(obj); el.classList.add('is-ready'); };
    new T.GLTFLoader().load(src, (gltf) => put(gltf.scene), undefined, () => el.classList.add('is-failed'));
    const stop = () => { controls.autoRotate = false; };
    renderer.domElement.addEventListener('pointerdown', stop);
    renderer.domElement.addEventListener('wheel', stop, { passive: true });
    renderer.domElement.addEventListener('dblclick', () => { controls.reset(); controls.autoRotate = true; });
    new ResizeObserver(() => { renderer.setSize(w(), h()); camera.aspect = w() / h(); camera.updateProjectionMatrix(); }).observe(el);
    const loop = () => { requestAnimationFrame(loop); if (!el.offsetParent) return; controls.update(); renderer.render(scene, camera); };
    loop();
  }).catch(() => { el.classList.add('is-failed'); });

  /* ---------------- start each viewer when it becomes visible ---------------- */
  const startView = (el) => {
    if (el.dataset.started) return;
    el.dataset.started = '1';
    let spin = [];
    try { spin = JSON.parse(el.dataset.spin || '[]'); } catch (e) { spin = []; }
    if (spin.length > 1) startSpin(el, spin);
    else if (el.dataset.src) start3D(el, el.dataset.src);
  };
  const io = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => entries.forEach((en) => { if (en.isIntersecting && en.target.offsetParent) startView(en.target); }), { rootMargin: '100px' })
    : null;
  views.forEach((el) => { if (io) io.observe(el); else startView(el); });

  // Photo / 360° / 3D switch on the product page
  document.querySelectorAll('[data-view-switch]').forEach((sw) => {
    const box = sw.closest('[data-gallery]');
    sw.querySelectorAll('button').forEach((b) => b.addEventListener('click', () => {
      sw.querySelectorAll('button').forEach((x) => x.classList.toggle('is-active', x === b));
      box.classList.toggle('is-3d', b.dataset.view === '3d');
      const v = box.querySelector('[data-viewer3d]');
      if (b.dataset.view === '3d' && v) startView(v);
    }));
    if (sw.hasAttribute('data-default-3d')) sw.querySelector('[data-view="3d"]').click();
  });
})();
