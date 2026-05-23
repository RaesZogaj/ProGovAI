import * as THREE from 'three';
import { createKosovoMapScene } from './scenes/kosovoMap.js';
import { createSmartCityScene } from './scenes/smartCity.js';

const container = document.getElementById('webgl-container');
const scene = new THREE.Scene();

const camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 1000);
const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
renderer.setSize(window.innerWidth, window.innerHeight);
renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
container.appendChild(renderer.domElement);

// Load Kosovo Map Scene (Starts at center)
const kosovoScene = createKosovoMapScene();
kosovoScene.position.set(0, 0, 0);
scene.add(kosovoScene);

// Load Smart City Scene (Starts deep/below)
const smartCityScene = createSmartCityScene();
smartCityScene.position.set(0, -6, -12);
smartCityScene.scale.set(0.3, 0.3, 0.3);
scene.add(smartCityScene);

const ambientLight = new THREE.AmbientLight(0xffffff, 0.95);
scene.add(ambientLight);
const directionalLight = new THREE.DirectionalLight(0xffffff, 0.65);
directionalLight.position.set(10, 20, 10);
scene.add(directionalLight);

// Set camera position
camera.position.set(0, 4.5, 10.5);
camera.lookAt(0, 0, 0);

// Interaction States
let scrollFraction = 0;
let currentScrollFraction = 0;

let mouseX = 0, mouseY = 0;
let targetMouseX = 0, targetMouseY = 0;

// Listen to scroll events
window.addEventListener('scroll', () => {
  const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
  scrollFraction = maxScroll > 0 ? window.scrollY / maxScroll : 0;
});

// Listen to mouse movements for parallax tilt
window.addEventListener('mousemove', (event) => {
  targetMouseX = (event.clientX / window.innerWidth) * 2 - 1;
  targetMouseY = -(event.clientY / window.innerHeight) * 2 + 1;
});

// Helper to traverse and apply opacity to a scene group
function applyGroupOpacity(group, opacity) {
  group.traverse((child) => {
    if (child.isMesh || child.isPoints || child.isLine) {
      if (child.material) {
        // Handle array of materials or single material
        const materials = Array.isArray(child.material) ? child.material : [child.material];
        materials.forEach((mat) => {
          mat.transparent = true;
          if (mat.userData.originalOpacity === undefined) {
            mat.userData.originalOpacity = mat.opacity !== undefined ? mat.opacity : 1.0;
          }
          mat.opacity = mat.userData.originalOpacity * opacity;
        });
      }
    }
  });
}

const clock = new THREE.Clock();

function animate() {
  requestAnimationFrame(animate);
  const elapsedTime = clock.getElapsedTime();
  
  // Smooth scroll interpolation
  currentScrollFraction += (scrollFraction - currentScrollFraction) * 0.08;
  
  // --- KOSOVO MAP TIMELINE (Fades and shrinks from scroll 0.0 to 0.45) ---
  const kosovoT = Math.min(currentScrollFraction * 2.2, 1.0); // complete transition by 45% scroll
  const kosovoScale = THREE.MathUtils.lerp(1.1, 0.35, kosovoT);
  const kosovoY = THREE.MathUtils.lerp(0, 3.5, kosovoT);
  const kosovoZ = THREE.MathUtils.lerp(0, -10, kosovoT);
  const kosovoOpacity = THREE.MathUtils.lerp(1.0, 0.0, kosovoT);

  kosovoScene.scale.set(kosovoScale, kosovoScale, kosovoScale);
  kosovoScene.position.set(0, kosovoY, kosovoZ);
  applyGroupOpacity(kosovoScene, kosovoOpacity);

  // --- SMART CITY TIMELINE (Fades and grows in from scroll 0.35 to 1.0) ---
  const smartCityT = Math.max(0.0, (currentScrollFraction - 0.35) / 0.65); // transition begins at 35% scroll
  const smartCityScale = THREE.MathUtils.lerp(0.3, 1.1, smartCityT);
  const smartCityY = THREE.MathUtils.lerp(-6, -0.8, smartCityT);
  const smartCityZ = THREE.MathUtils.lerp(-12, 0, smartCityT);
  const smartCityOpacity = THREE.MathUtils.lerp(0.0, 1.0, smartCityT);

  smartCityScene.scale.set(smartCityScale, smartCityScale, smartCityScale);
  smartCityScene.position.set(0, smartCityY, smartCityZ);
  applyGroupOpacity(smartCityScene, smartCityOpacity);

  // Smooth mouse parallax interpolation
  mouseX += (targetMouseX - mouseX) * 0.05;
  mouseY += (targetMouseY - mouseY) * 0.05;
  
  // Rotate and tilt active scenes
  kosovoScene.rotation.y = elapsedTime * 0.05 + mouseX * 0.22;
  kosovoScene.rotation.x = mouseY * 0.15;
  
  smartCityScene.rotation.y = -elapsedTime * 0.05 + mouseX * 0.22;
  smartCityScene.rotation.x = mouseY * 0.15;
  
  // Run custom updates (like moving traffic & pulsing rings)
  if (kosovoScene.userData && typeof kosovoScene.userData.update === 'function') {
    kosovoScene.userData.update(elapsedTime);
  }
  if (smartCityScene.userData && typeof smartCityScene.userData.update === 'function') {
    smartCityScene.userData.update(elapsedTime);
  }
  
  renderer.render(scene, camera);
}

animate();

window.addEventListener('resize', () => {
  camera.aspect = window.innerWidth / window.innerHeight;
  camera.updateProjectionMatrix();
  renderer.setSize(window.innerWidth, window.innerHeight);
});
