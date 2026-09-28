// Interactive 3D fire extinguisher — built from primitive geometries (no external model files).
// Drag to rotate, auto-rotates when idle. Requires THREE + OrbitControls to be loaded first.
(function () {
  const mount = document.getElementById("extinguisher-canvas");
  if (!mount || typeof THREE === "undefined") return;

  const width = mount.clientWidth;
  const height = mount.clientHeight;

  const scene = new THREE.Scene();
  scene.background = null;

  const camera = new THREE.PerspectiveCamera(35, width / height, 0.1, 100);
  camera.position.set(0, 0.4, 9.5);

  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  renderer.setSize(width, height);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  mount.appendChild(renderer.domElement);

  // Lights
  scene.add(new THREE.AmbientLight(0xffffff, 0.55));
  const key = new THREE.DirectionalLight(0xffffff, 1.0);
  key.position.set(4, 6, 5);
  scene.add(key);
  const rim = new THREE.DirectionalLight(0xff8a4c, 0.6);
  rim.position.set(-5, 2, -4);
  scene.add(rim);

  const group = new THREE.Group();

  const bodyMat = new THREE.MeshStandardMaterial({
    color: 0xc0152c,
    metalness: 0.35,
    roughness: 0.35,
  });
  const darkMat = new THREE.MeshStandardMaterial({
    color: 0x1c1b1f,
    metalness: 0.5,
    roughness: 0.4,
  });
  const metalMat = new THREE.MeshStandardMaterial({
    color: 0xd8d8d8,
    metalness: 0.8,
    roughness: 0.25,
  });
  const labelMat = new THREE.MeshStandardMaterial({
    color: 0xffffff,
    metalness: 0.1,
    roughness: 0.6,
  });

  // Main cylinder body
  const body = new THREE.Mesh(
    new THREE.CylinderGeometry(1, 1.05, 3.2, 32),
    bodyMat,
  );
  body.position.y = 0;
  group.add(body);

  // Rounded bottom cap
  const bottomCap = new THREE.Mesh(
    new THREE.SphereGeometry(1.05, 32, 16, 0, Math.PI * 2, 0, Math.PI / 2),
    bodyMat,
  );
  bottomCap.rotation.x = Math.PI;
  bottomCap.position.y = -1.6;
  group.add(bottomCap);

  // Shoulder taper (top narrowing)
  const shoulder = new THREE.Mesh(
    new THREE.CylinderGeometry(0.55, 1, 0.6, 32),
    bodyMat,
  );
  shoulder.position.y = 1.9;
  group.add(shoulder);

  // Label band
  const label = new THREE.Mesh(
    new THREE.CylinderGeometry(1.06, 1.06, 0.9, 32),
    labelMat,
  );
  label.position.y = 0.2;
  group.add(label);

  // Neck
  const neck = new THREE.Mesh(
    new THREE.CylinderGeometry(0.28, 0.28, 0.5, 20),
    metalMat,
  );
  neck.position.y = 2.45;
  group.add(neck);

  // Valve/handle housing
  const valve = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.35, 0.6), darkMat);
  valve.position.y = 2.8;
  group.add(valve);

  // Carry handle (torus arch)
  const handle = new THREE.Mesh(
    new THREE.TorusGeometry(0.42, 0.07, 12, 24, Math.PI),
    darkMat,
  );
  handle.rotation.z = Math.PI;
  handle.position.set(0, 3.15, 0);
  group.add(handle);

  // Trigger lever
  const lever = new THREE.Mesh(new THREE.BoxGeometry(0.7, 0.12, 0.18), darkMat);
  lever.position.set(0.05, 2.62, 0.32);
  lever.rotation.z = -0.15;
  group.add(lever);

  // Hose
  const hoseCurve = new THREE.CatmullRomCurve3([
    new THREE.Vector3(0.5, 2.75, 0.2),
    new THREE.Vector3(0.9, 2.3, 0.5),
    new THREE.Vector3(0.75, 1.5, 0.75),
    new THREE.Vector3(0.55, 0.7, 0.85),
  ]);
  const hoseGeo = new THREE.TubeGeometry(hoseCurve, 40, 0.09, 10, false);
  const hose = new THREE.Mesh(hoseGeo, darkMat);
  group.add(hose);

  // Nozzle
  const nozzle = new THREE.Mesh(
    new THREE.CylinderGeometry(0.07, 0.14, 0.5, 12),
    metalMat,
  );
  nozzle.position.set(0.5, 0.45, 0.9);
  nozzle.rotation.x = 1.0;
  group.add(nozzle);

  // Pressure gauge
  const gauge = new THREE.Mesh(
    new THREE.CylinderGeometry(0.16, 0.16, 0.08, 16),
    metalMat,
  );
  gauge.rotation.x = Math.PI / 2;
  gauge.position.set(0, 2.75, -0.35);
  group.add(gauge);

  group.position.y = -0.3;
  group.scale.set(0.62, 0.62, 0.62);
  scene.add(group);

  // Ground shadow-ish disc (soft, no real shadow map needed)
  const disc = new THREE.Mesh(
    new THREE.CircleGeometry(1.6, 40),
    new THREE.MeshBasicMaterial({
      color: 0x000000,
      transparent: true,
      opacity: 0.08,
    }),
  );
  disc.rotation.x = -Math.PI / 2;
  disc.position.y = -1.95;
  scene.add(disc);

  let controls;
  if (typeof THREE.OrbitControls !== "undefined") {
    controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enableZoom = false;
    controls.enablePan = false;
    controls.minPolarAngle = Math.PI / 2.6;
    controls.maxPolarAngle = Math.PI / 1.8;
    controls.autoRotate = true;
    controls.autoRotateSpeed = 2.2;
  }

  let idleTimer;
  function pauseAutoRotate() {
    if (!controls) return;
    controls.autoRotate = false;
    clearTimeout(idleTimer);
    idleTimer = setTimeout(() => {
      controls.autoRotate = true;
    }, 2500);
  }
  renderer.domElement.addEventListener("pointerdown", pauseAutoRotate);

  function animate() {
    requestAnimationFrame(animate);
    controls?.update();
    if (!controls) group.rotation.y += 0.01;
    renderer.render(scene, camera);
  }
  animate();

  window.addEventListener("resize", () => {
    const w = mount.clientWidth,
      h = mount.clientHeight;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
  });
})();
