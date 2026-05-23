import * as THREE from 'three';

export function createKosovoMapScene() {
    const group = new THREE.Group();

    const particleCount = 3000;
    const geometry = new THREE.BufferGeometry();
    const positions = new Float32Array(particleCount * 3);
    const colors = new Float32Array(particleCount * 3);
    
    const colorPrimary = new THREE.Color(0xFFC72C); // RKS Gold
    const colorSecondary = new THREE.Color(0x0B2545); // RKS Blue

    for (let i = 0; i < particleCount; i++) {
        const angle = Math.random() * Math.PI * 2;
        const radius = Math.random() * 5 + Math.random() * 2;
        let x = Math.cos(angle) * radius * (Math.random() * 0.5 + 0.8);
        let z = Math.sin(angle) * radius * (Math.random() * 0.5 + 0.8);
        let y = (Math.sin(x) + Math.cos(z)) * 0.5;

        positions[i * 3] = x;
        positions[i * 3 + 1] = y;
        positions[i * 3 + 2] = z;

        const mixRatio = Math.random();
        const color = colorPrimary.clone().lerp(colorSecondary, mixRatio);
        
        colors[i * 3] = color.r;
        colors[i * 3 + 1] = color.g;
        colors[i * 3 + 2] = color.b;
    }

    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));

    const material = new THREE.PointsMaterial({
        size: 0.06,
        vertexColors: true,
        transparent: true,
        opacity: 0.85,
        blending: THREE.AdditiveBlending
    });

    const particles = new THREE.Points(geometry, material);
    group.add(particles);

    const nodeGeometry = new THREE.SphereGeometry(0.12, 16, 16);
    const nodeMaterial = new THREE.MeshBasicMaterial({ color: 0xFFC72C }); // Gold Nodes
    
    for(let i=0; i<5; i++) {
        const node = new THREE.Mesh(nodeGeometry, nodeMaterial);
        node.position.set(
            (Math.random() - 0.5) * 6,
            0.5,
            (Math.random() - 0.5) * 6
        );
        group.add(node);
        
        const ringGeo = new THREE.RingGeometry(0.12, 0.35, 32);
        const ringMat = new THREE.MeshBasicMaterial({ 
            color: 0xFFC72C, // Gold Rings
            side: THREE.DoubleSide, 
            transparent: true, 
            opacity: 0.6 
        });
        const ring = new THREE.Mesh(ringGeo, ringMat);
        ring.rotation.x = Math.PI / 2;
        ring.position.copy(node.position);
        group.add(ring);
    }

    const lineMaterial = new THREE.LineBasicMaterial({ color: 0xFFC72C, transparent: true, opacity: 0.4 }); // Gold Lines
    const lineGeo = new THREE.BufferGeometry().setFromPoints(
        group.children.filter(c => c instanceof THREE.Mesh && c.geometry instanceof THREE.SphereGeometry).map(n => n.position)
    );
    const lines = new THREE.Line(lineGeo, lineMaterial);
    group.add(lines);

    // Floor grid
    const gridHelper = new THREE.GridHelper(8, 8, 0x0B2545, 0x134074);
    gridHelper.material.opacity = 0.3;
    gridHelper.material.transparent = true;
    gridHelper.position.y = -1.2;
    group.add(gridHelper);

    // Dynamic animation
    const rings = group.children.filter(c => c instanceof THREE.Mesh && c.geometry instanceof THREE.RingGeometry);

    group.userData = {
        update: (elapsedTime) => {
            // Pulse rings
            rings.forEach((r, idx) => {
                const scale = 1 + Math.sin(elapsedTime * 3.5 + idx) * 0.2;
                r.scale.set(scale, scale, scale);
                r.material.opacity = 0.4 + Math.sin(elapsedTime * 4.5 + idx) * 0.2;
            });
            // Pulse lines
            lines.material.opacity = 0.35 + Math.sin(elapsedTime * 2.5) * 0.15;
        }
    };

    return group;
}
