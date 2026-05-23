import * as THREE from 'three';

export function createSmartCityScene() {
    const group = new THREE.Group();

    // City grid config
    const gridSize = 10;
    const spacing = 1.4;

    // Holographic materials
    const buildingMat = new THREE.MeshBasicMaterial({
        color: 0x0B2545, // RKS Blue fill
        transparent: true,
        opacity: 0.25,
        blending: THREE.AdditiveBlending,
        side: THREE.DoubleSide
    });

    const highlightMat = new THREE.MeshBasicMaterial({
        color: 0xFFC72C, // RKS Gold fill for special hubs
        transparent: true,
        opacity: 0.35,
        blending: THREE.AdditiveBlending,
        side: THREE.DoubleSide
    });

    const outlineMat = new THREE.LineBasicMaterial({
        color: 0x1D4ED8, // Glowing blue outline
        transparent: true,
        opacity: 0.5
    });

    const highlightOutlineMat = new THREE.LineBasicMaterial({
        color: 0xFFC72C, // Glowing gold outline
        transparent: true,
        opacity: 0.9
    });

    const buildingGeo = new THREE.BoxGeometry(0.8, 1, 0.8);
    const edges = new THREE.EdgesGeometry(buildingGeo);

    // Store data bars to animate them
    const dataBars = [];

    for (let x = -gridSize / 2; x < gridSize / 2; x++) {
        for (let z = -gridSize / 2; z < gridSize / 2; z++) {
            // Keep streets clear
            if (Math.abs(x) === 0 || Math.abs(z) === 0 || Math.random() > 0.7) continue;

            const height = Math.random() * 2.8 + 0.6;
            const isHub = Math.random() > 0.85;
            
            const mat = isHub ? highlightMat : buildingMat;
            const outline = isHub ? highlightOutlineMat : outlineMat;

            const building = new THREE.Mesh(buildingGeo, mat);
            building.position.set(x * spacing, height / 2, z * spacing);
            building.scale.set(1, height, 1);
            group.add(building);

            // Add the holographic outline
            const buildingLines = new THREE.LineSegments(edges, outline);
            building.add(buildingLines);

            // Add a floating data stream bar on top of tall buildings
            if (height > 2.0 && Math.random() > 0.4) {
                const barGeo = new THREE.BufferGeometry().setFromPoints([
                    new THREE.Vector3(0, 0.5, 0),
                    new THREE.Vector3(0, 0.5 + Math.random() * 1.5, 0)
                ]);
                const barMat = new THREE.LineBasicMaterial({ 
                    color: 0xFFC72C, 
                    transparent: true, 
                    opacity: 0.8 
                });
                const bar = new THREE.Line(barGeo, barMat);
                building.add(bar);
                
                // Add a glowing node at the top of the data stream
                const tipGeo = new THREE.SphereGeometry(0.06, 8, 8);
                const tipMat = new THREE.MeshBasicMaterial({ color: 0xFFC72C, transparent: true, opacity: 0.9 });
                const tip = new THREE.Mesh(tipGeo, tipMat);
                tip.position.set(0, 0.5 + barGeo.attributes.position.array[5], 0);
                building.add(tip);

                dataBars.push({ bar, tip, initialY: tip.position.y });
            }
        }
    }

    // Moving traffic (smooth gold/blue particles flowing through streets)
    const trafficCount = 80;
    const trafficGeo = new THREE.BufferGeometry();
    const tPositions = new Float32Array(trafficCount * 3);
    const tColors = new Float32Array(trafficCount * 3);
    const tVelocities = [];

    const goldColor = new THREE.Color(0xFFC72C);
    const blueColor = new THREE.Color(0x3B82F6);

    for (let i = 0; i < trafficCount; i++) {
        // Direct traffic along streets (X or Z axis grid lines)
        const isX = Math.random() > 0.5;
        const streetOffset = (Math.floor(Math.random() * gridSize) - gridSize / 2) * spacing;
        
        tPositions[i * 3] = isX ? (Math.random() - 0.5) * gridSize * spacing : streetOffset;
        tPositions[i * 3 + 1] = 0.05; // Slightly above grid helper
        tPositions[i * 3 + 2] = !isX ? (Math.random() - 0.5) * gridSize * spacing : streetOffset;

        // Alternate colors
        const color = Math.random() > 0.4 ? goldColor : blueColor;
        tColors[i * 3] = color.r;
        tColors[i * 3 + 1] = color.g;
        tColors[i * 3 + 2] = color.b;

        // Speed and direction
        const speed = (Math.random() * 0.02 + 0.01) * (Math.random() > 0.5 ? 1 : -1);
        tVelocities.push({ isX, speed });
    }

    trafficGeo.setAttribute('position', new THREE.BufferAttribute(tPositions, 3));
    trafficGeo.setAttribute('color', new THREE.BufferAttribute(tColors, 3));

    const trafficMat = new THREE.PointsMaterial({
        size: 0.08,
        vertexColors: true,
        transparent: true,
        opacity: 0.8,
        blending: THREE.AdditiveBlending
    });

    const traffic = new THREE.Points(trafficGeo, trafficMat);
    group.add(traffic);

    // Floor grid
    const gridHelper = new THREE.GridHelper(gridSize * spacing, gridSize, 0x0B2545, 0x134074);
    gridHelper.material.opacity = 0.4;
    gridHelper.material.transparent = true;
    group.add(gridHelper);

    // Attach animation function in userData
    group.userData = {
        update: (elapsedTime) => {
            // Animate data streams (pulse scale)
            dataBars.forEach(db => {
                const scale = 1 + Math.sin(elapsedTime * 4 + db.initialY) * 0.2;
                db.tip.position.y = db.initialY * scale;
                db.tip.material.opacity = 0.7 + Math.sin(elapsedTime * 6) * 0.3;
            });

            // Animate moving traffic
            const posAttr = trafficGeo.getAttribute('position');
            const posArray = posAttr.array;

            for (let i = 0; i < trafficCount; i++) {
                const vel = tVelocities[i];
                if (vel.isX) {
                    posArray[i * 3] += vel.speed;
                    // Wrap around grid boundaries
                    if (Math.abs(posArray[i * 3]) > (gridSize * spacing) / 2) {
                        posArray[i * 3] = -Math.sign(posArray[i * 3]) * (gridSize * spacing) / 2;
                    }
                } else {
                    posArray[i * 3 + 2] += vel.speed;
                    // Wrap around
                    if (Math.abs(posArray[i * 3 + 2]) > (gridSize * spacing) / 2) {
                        posArray[i * 3 + 2] = -Math.sign(posArray[i * 3 + 2]) * (gridSize * spacing) / 2;
                    }
                }
            }
            posAttr.needsUpdate = true;
        }
    };

    return group;
}
