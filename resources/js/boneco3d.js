// Boneco 3D do app do aluno (three.js). Modelos CC0 da Quaternius em public/boneco3d.
// O aluno gira com o dedo; cores de pele, olhos, cabelo e roupa e o tipo de cabelo mudam ao vivo.
// A forma do corpo (0 a 4) vem dos treinos reais: engrossa braços, pernas e tronco e marca os músculos.
import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { clone as cloneSkinned } from 'three/examples/jsm/utils/SkeletonUtils.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

const BASE = '/boneco3d/';

export const HAIR_STYLES = {
    f: [['hair_long', 'Longo'], ['hair_buns', 'Coques'], ['hair_simpleparted', 'Curto'], ['hair_buzzedfemale', 'Raspado'], ['none', 'Sem cabelo']],
    m: [['hair_simpleparted', 'Social'], ['hair_buzzed', 'Raspado'], ['hair_long', 'Longo'], ['hair_buns', 'Coque'], ['none', 'Careca']],
};

export const DEFAULT_LOOK = {
    f: { skin: '#d8a27c', eyes: '#5b3a1e', hair: '#7a4b2a', hairStyle: 'hair_long', beard: false, top: '#1f1c26', bottom: '#241e2c' },
    m: { skin: '#d8a27c', eyes: '#5b3a1e', hair: '#2a1b12', hairStyle: 'hair_simpleparted', beard: false, top: '#7c3aed', bottom: '#111827' },
};

const loader = new GLTFLoader();
const cache = {};
// Tenta de novo se a rede falhar (celular com sinal fraco)
async function fetchModel(name, tries = 4) {
    for (let i = 1; ; i++) {
        try { return await loader.loadAsync(BASE + name + '.glb'); } catch (e) {
            if (i >= tries) throw e;
            await new Promise((r) => setTimeout(r, 400 * i));
        }
    }
}
const load = (name) => (cache[name] ??= fetchModel(name).catch((e) => { delete cache[name]; throw e; }));

const col = (hex) => new THREE.Color(hex); // three.js já converte de sRGB

/** Troca a cor de uma textura mantendo o sombreado (luminância) dela. */
function recolorShader(material, uniforms, body) {
    material.onBeforeCompile = (shader) => {
        Object.assign(shader.uniforms, uniforms);
        shader.vertexShader = shader.vertexShader
            .replace('#include <common>', '#include <common>\nvarying vec3 vBind;')
            .replace('#include <begin_vertex>', '#include <begin_vertex>\nvBind = position;');
        let decl = 'varying vec3 vBind;\nuniform vec3 uColor;\nuniform float uRef;\n';
        let main = `
            #ifdef USE_MAP
                vec4 tx = texture2D( map, vMapUv );
            #else
                vec4 tx = vec4( vec3( uRef ), 1.0 );
            #endif
            float lum = dot( tx.rgb, vec3( 0.299, 0.587, 0.114 ) );
            vec3 shade = uColor * clamp( mix( 1.0, lum / uRef, 0.55 ), 0.25, 1.5 );
        `;
        if (uniforms.uEyeMode) {
            // Olho: só a íris muda de cor (pupila e branco continuam)
            main += `
                float sat = max( tx.r, max( tx.g, tx.b ) ) - min( tx.r, min( tx.g, tx.b ) );
                float iris = smoothstep( 0.06, 0.16, sat ) * ( 1.0 - smoothstep( 0.55, 0.8, lum ) );
                diffuseColor.rgb = mix( tx.rgb, shade, iris );
            `;
        } else {
            main += 'diffuseColor.rgb = shade;\n';
        }
        if (body) {
            decl += `
                uniform vec3 uTop; uniform vec3 uBottom;
                uniform float uNeckY; uniform float uChestY; uniform float uWaistY; uniform float uHipY; uniform float uKneeY; uniform float uAnkleY; uniform float uBandY;
                uniform float uArmX; uniform float uArmY; uniform float uUpAxis; uniform float uFemale; uniform float uRef2; uniform vec3 uShoe;
            `;
            main += `
                float y = uUpAxis < 0.5 ? vBind.y : vBind.z;
                float ax = abs( vBind.x );
                float cloth = lum / uRef2;
                // Parte de cima: regata (homem) ou top (mulher). Fora dos braços (na pose original, braços abertos).
                float topLow = uFemale > 0.5 ? mix( uChestY, uWaistY, 0.22 ) : uWaistY; // top cropped acaba acima do umbigo
                float inTorso = 1.0 - step( uArmX * 0.98, ax ) * step( uArmY - 0.12, y );
                float span = uNeckY - uChestY;
                // decote no meio e alças até perto do pescoço
                // mulher: gola alta e cava nadador; homem: regata com decote
                float scoopY = uNeckY - span * ( uFemale > 0.5 ? 0.24 : 0.34 );
                float strapIn = uArmX * ( uFemale > 0.5 ? 0.0 : 0.22 ), strapOut = uArmX * ( uFemale > 0.5 ? 0.5 : 0.62 );
                float onStrap = smoothstep( strapIn - 0.018, strapIn + 0.006, ax ) * ( 1.0 - smoothstep( strapOut - 0.006, strapOut + 0.018, ax ) );
                float upper = mix( scoopY, uNeckY - span * 0.08, onStrap );
                float side = smoothstep( strapOut, uArmX * 0.98, ax ); // cava da regata
                upper = mix( upper, uChestY + span * ( uFemale > 0.5 ? 0.1 : 0.3 ), side );
                float topM = smoothstep( topLow - 0.004, topLow + 0.004, y ) * ( 1.0 - smoothstep( upper - 0.004, upper + 0.004, y ) ) * inTorso;
                // Parte de baixo: short (homem) ou legging (mulher)
                float botLow = uFemale > 0.5 ? uAnkleY : mix( uKneeY, uHipY, 0.42 );
                float onLegs = y < uArmY - 0.2 ? 1.0 : 0.0;
                float botM = smoothstep( botLow - 0.004, botLow + 0.004, y ) * ( 1.0 - smoothstep( uBandY - 0.006, uBandY + 0.002, y ) ) * onLegs;
                float band = smoothstep( uBandY - 0.05, uBandY - 0.046, y ); // cós
                vec3 fabricTop = uTop * clamp( 0.55 + 0.6 * cloth, 0.4, 1.3 );
                vec3 fabricBot = uBottom * clamp( 0.55 + 0.6 * cloth, 0.4, 1.3 ) * mix( 1.0, 0.72, band );
                diffuseColor.rgb = mix( diffuseColor.rgb, fabricTop, topM );
                diffuseColor.rgb = mix( diffuseColor.rgb, fabricBot, botM * ( 1.0 - topM ) );
                // Tênis
                float shoeM = 1.0 - smoothstep( uAnkleY - 0.035, uAnkleY - 0.028, y );
                float sole = 1.0 - smoothstep( 0.012, 0.018, y );
                vec3 shoe = mix( uShoe * clamp( 0.7 + 0.5 * cloth, 0.6, 1.2 ), vec3( 0.9 ), sole );
                diffuseColor.rgb = mix( diffuseColor.rgb, shoe, shoeM );
            `;
        }
        shader.fragmentShader = shader.fragmentShader
            .replace('#include <common>', '#include <common>\n' + decl)
            .replace('#include <map_fragment>', main);
        if (body) {
            // tecido fosco (a pele tem um brilho leve)
            shader.fragmentShader = shader.fragmentShader.replace('#include <roughnessmap_fragment>',
                '#include <roughnessmap_fragment>\nroughnessFactor = mix( roughnessFactor, 0.95, clamp( topM + botM + shoeM, 0.0, 1.0 ) );');
        }
    };
    material.needsUpdate = true;
}

/** Luminância média de uma textura (pixels não muito escuros), para manter a cor escolhida fiel. */
function avgLum(tex, min = 0.03) {
    const img = tex?.image;
    if (!img) return 0.3;
    const c = document.createElement("canvas");
    c.width = c.height = 64;
    const g = c.getContext("2d");
    g.drawImage(img, 0, 0, 64, 64);
    const d = g.getImageData(0, 0, 64, 64).data;
    const lin = (v) => Math.pow(v / 255, 2.2);
    let s = 0, n = 0;
    for (let i = 0; i < d.length; i += 4) {
        const l = 0.299 * lin(d[i]) + 0.587 * lin(d[i + 1]) + 0.114 * lin(d[i + 2]);
        if (l > min) { s += l; n++; }
    }
    return n ? s / n : 0.3;
}

const HEAD = 1.1;

/**
 * Tênis: peça própria presa no osso do pé (o modelo original é descalço).
 * Medidas em metros a partir dos ossos: calcanhar atrás do pé, bico na ponta dos dedos.
 */
function addShoes(bones, look, gender) {
    const upperMat = new THREE.MeshStandardMaterial({ color: col(look.shoe || '#f4f4f7'), roughness: 0.55 });
    const soleMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.7 });
    const stripeMat = new THREE.MeshStandardMaterial({ color: 0x9ca3af, roughness: 0.5 });
    const k = gender === 'f' ? 0.95 : 1.05;
    const flatBelow = (g, y0) => { const p = g.attributes.position; for (let i = 0; i < p.count; i++) if (p.getY(i) < y0) p.setY(i, y0); g.computeVertexNormals(); return g; };
    const shoeGeo = (r, len, sx, sy, cy, floor) => {
        const g = new THREE.CapsuleGeometry(r, len, 6, 16);
        g.rotateX(Math.PI / 2); g.scale(sx, sy, 1); g.translate(0, cy, 0);
        return flatBelow(g, floor);
    };
    for (const sd of ['l', 'r']) {
        const foot = bones['foot_' + sd], tip = bones['ball_leaf_' + sd];
        if (!foot || !tip) continue;
        const fp = foot.getWorldPosition(new THREE.Vector3()), tp = tip.getWorldPosition(new THREE.Vector3());
        const heel = fp.z - 0.06 * k, toe = tp.z + 0.015, len = toe - heel, mid = (toe + heel) / 2;
        const g = new THREE.Group();
        const upper = new THREE.Mesh(shoeGeo(0.05 * k, len - 0.1 * k, 1.0, 0.88, 0.045, 0.012), upperMat);
        const sole = new THREE.Mesh(shoeGeo(0.056 * k, len - 0.1 * k, 1.02, 0.42, 0.012, -0.016), soleMat);
        const stripe = new THREE.Mesh(shoeGeo(0.0515 * k, len * 0.45, 1.0, 0.22, 0.042, 0.03), stripeMat);
        stripe.position.z = -len * 0.08;
        g.add(upper, sole, stripe);
        g.position.set(fp.x, 0, mid);
        g.updateMatrixWorld(true);
        foot.attach(g); // acompanha o pé
    }
    return upperMat;
}

export async function mountBoneco(el, opts) {
    const gender = opts.gender === 'f' ? 'f' : 'm';
    let look = { ...DEFAULT_LOOK[gender], ...(opts.look || {}) };
    let stage = Math.max(0, Math.min(4, opts.stage ?? 0));
    const tired = !!opts.tired;
    const interactive = opts.interactive !== false;

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.15;
    el.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(28, 1, 0.05, 50);
    // Luz de estúdio: ambiente suave (reflexo nos olhos e na pele), luz quente na frente e contraluz lilás
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.55;
    scene.add(new THREE.HemisphereLight(0xfffaf4, 0xa78bfa, 0.95));
    const key = new THREE.DirectionalLight(0xfff1e4, 2.4); key.position.set(0.9, 2.4, 3.6); scene.add(key);
    const rim = new THREE.DirectionalLight(0xd8b4fe, 2.6); rim.position.set(-2.2, 2.2, -2.6); scene.add(rim);
    const rim2 = new THREE.DirectionalLight(0xf0abfc, 1.4); rim2.position.set(2.4, 1.6, -2.4); scene.add(rim2);
    const fill = new THREE.DirectionalLight(0xffffff, 0.45); fill.position.set(-2, 1, 2); scene.add(fill);
    // Sombra suave no chão
    const shadowTex = (() => {
        const c = document.createElement('canvas'); c.width = c.height = 128;
        const g = c.getContext('2d'), gr = g.createRadialGradient(64, 64, 0, 64, 64, 64);
        gr.addColorStop(0, 'rgba(20,10,40,0.45)'); gr.addColorStop(1, 'rgba(20,10,40,0)');
        g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
        return new THREE.CanvasTexture(c);
    })();
    const shadow = new THREE.Mesh(new THREE.PlaneGeometry(0.9, 0.55), new THREE.MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false }));
    shadow.rotation.x = -Math.PI / 2; shadow.position.y = -0.012;
    scene.add(shadow);

    const gltf = await load(gender === 'f' ? 'female' : 'male');
    const root = cloneSkinned(gltf.scene);
    scene.add(root);

    let body = null, eyes = [], brows = [];
    root.traverse((o) => {
        if (!o.isMesh) return;
        o.frustumCulled = false;
        o.material = o.material.clone();
        const n = o.material.name || '';
        if (/Superhero/i.test(n)) body = o;
        else if (/Eye/i.test(n)) eyes.push(o);
        else brows.push(o);
    });

    // Medidas do corpo na pose original, a partir dos ossos
    root.updateMatrixWorld(true);
    const bones = {};
    root.traverse((o) => { if (o.isBone) bones[o.name] = o; });
    const headRest = bones.Head.matrixWorld.clone(); // cabelo vai preso na cabeça (acompanha o tamanho e a inclinação)
    const shoeMat = addShoes(bones, look, gender);
    const geo = body.geometry;
    geo.computeBoundingBox();
    const bb = geo.boundingBox;
    const ext = new THREE.Vector3().subVectors(bb.max, bb.min);
    const upAxis = ext.z > ext.y ? 1 : 0; // malha deitada (Z para cima) ou em pé (Y)
    const inv = new THREE.Matrix4().copy(body.matrixWorld).invert();
    const bindPos = (name) => {
        const b = bones[name];
        if (!b) return null;
        const i = body.skeleton.bones.indexOf(b);
        const m = new THREE.Matrix4().copy(body.skeleton.boneInverses[i]).invert();
        return new THREE.Vector3().setFromMatrixPosition(m);
    };
    const hY = (v) => (upAxis ? v.z : v.y);
    const neck = bindPos('neck_01'), sp2 = bindPos('spine_02'), sp1 = bindPos('spine_01'), pel = bindPos('pelvis'),
        calf = bindPos('calf_l'), foot = bindPos('foot_l'), ua = bindPos('upperarm_l'), thigh = bindPos('thigh_l');

    const bodyMat = body.material;
    const skinRef = avgLum(bodyMat.map, 0.04);
    const U = {
        uColor: { value: col(look.skin) }, uRef: { value: skinRef }, uRef2: { value: skinRef },
        uTop: { value: col(look.top) }, uBottom: { value: col(look.bottom) },
        uNeckY: { value: hY(neck) }, uChestY: { value: hY(sp2) + (hY(neck) - hY(sp2)) * 0.12 },
        uWaistY: { value: hY(sp1) + (hY(sp2) - hY(sp1)) * (gender === 'f' ? -0.1 : 0.05) },
        uBandY: { value: hY(sp1) + (hY(sp2) - hY(sp1)) * (gender === 'f' ? 0.12 : 0.05) }, // legging de cintura alta
        uHipY: { value: hY(thigh) }, uKneeY: { value: hY(calf) }, uAnkleY: { value: hY(foot) + (hY(calf) - hY(foot)) * 0.12 },
        uArmX: { value: Math.abs(ua.x) }, uArmY: { value: hY(ua) }, uShoe: { value: col(look.shoe || "#f4f4f7") }, uUpAxis: { value: upAxis }, uFemale: { value: gender === 'f' ? 1 : 0 },
    };
    recolorShader(bodyMat, U, true);
    bodyMat.roughness = 0.7; // pele lisa, com brilho suave (o original é fosco)
    bodyMat.envMapIntensity = 0.5;

    const eyeU = { uColor: { value: col(look.eyes) }, uRef: { value: 0.35 }, uEyeMode: { value: 1 } };
    eyes.forEach((e) => { eyeU.uRef.value = avgLum(e.material.map, 0.05) || 0.35; recolorShader(e.material, eyeU, false); e.material.roughness = 0.15; }); // olho com brilho

    const hairU = { uColor: { value: col(look.hair) }, uRef: { value: 0.3 } };
    brows.forEach((b) => { hairU.uRef.value = avgLum(b.material.map, 0.03); recolorShader(b.material, hairU, false); });

    // Cabelo e barba (peças separadas, na mesma origem do corpo)
    const parts = {};
    async function setPart(slot, name) {
        if (parts[slot]) { parts[slot].removeFromParent(); parts[slot] = null; }
        if (!name || name === 'none') return;
        let g;
        try { g = await load(name); } catch { return; } // sem cabelo se a rede falhar; o boneco continua
        const p = g.scene.clone(true);
        p.traverse((o) => {
            if (!o.isMesh) return;
            o.material = o.material.clone();
            recolorShader(o.material, hairU, false);
            o.material.roughness = 0.5;
        });
        // A peça foi modelada na origem do corpo: leva para o espaço da cabeça na pose original
        const m = new THREE.Matrix4().copy(headRest).invert().multiply(root.matrixWorld);
        m.decompose(p.position, p.quaternion, p.scale);
        bones.Head.add(p);
        parts[slot] = p;
    }

    // Pose: braços para baixo e corpo da forma atual
    const rest = {};
    Object.values(bones).forEach((b) => { rest[b.name] = { q: b.quaternion.clone(), s: b.scale.clone() }; });
    // Forma do corpo = gordura (da avaliação física: % de gordura ou IMC) + músculo (dos treinos).
    // Cada osso recebe a "grossura" desejada; os filhos descontam a do pai para não acumular.
    let fat = Math.max(0, Math.min(1, opts.fat ?? 0.25));
    function applyBody() {
        const t = stage / 4, f = fat, female = gender === "f";
        const L = THREE.MathUtils.lerp;
        const limb = L(female ? 0.86 : 0.78, 1.0, t);       // músculo dos braços e pernas
        const chest = L(female ? 0.92 : 0.86, 1.0, t);      // largura do peito/costas
        const want = {
            pelvis: [1 + (female ? 0.45 : 0.32) * f, 1 + 0.45 * f],
            spine_01: [1 + (female ? 0.62 : 0.7) * f, 1 + (female ? 1.15 : 1.45) * f],   // barriga
            spine_02: [chest * (1 + 0.3 * f), chest * (1 + 0.75 * f)],
            spine_03: [1 + 0.08 * f, 1 + 0.2 * f],
            neck_01: [1 + 0.35 * f, 1 + 0.35 * f],
            Head: [HEAD, HEAD], // cabeça um pouco maior: jeito de personagem de desenho
        };
        for (const sd of ["l", "r"]) {
            want["clavicle_" + sd] = [1, 1];
            want["upperarm_" + sd] = [limb * (1 + 0.4 * f), limb * (1 + 0.4 * f)];
            want["lowerarm_" + sd] = [1 + 0.22 * f, 1 + 0.22 * f];
            want["hand_" + sd] = [1 + 0.08 * f, 1 + 0.08 * f];
            want["thigh_" + sd] = [limb * (1 + 0.6 * f), limb * (1 + 0.6 * f)];
            want["calf_" + sd] = [1 + 0.35 * f, 1 + 0.35 * f];
            want["foot_" + sd] = [1, 1];
        }
        const abs = (b) => want[b?.name] ?? (b && b.isBone ? abs(b.parent) : [1, 1]);
        for (const [name, [wx, wz]] of Object.entries(want)) {
            const b = bones[name];
            if (!b) continue;
            const [px, pz] = b.parent && b.parent.isBone ? abs(b.parent) : [1, 1];
            b.scale.set(rest[name].s.x * wx / px, rest[name].s.y, rest[name].s.z * wz / pz);
        }
        if (bones.Head) bones.Head.scale.y = rest.Head.s.y * HEAD;
        bodyMat.normalScale.setScalar(L(0.25, 1.0, t) * (1 - 0.9 * f)); // gordura esconde a definição
        applyPose();
    }

    // Pose: braços relaxados; a boneca fica com a mão na cintura (pose de foto)
    let pose = opts.pose || (gender === 'f' ? 'hip' : 'relaxed');
    function applyPose() {
        Object.values(bones).forEach((b) => b.quaternion.copy(rest[b.name].q));
        const rot = (name, x, y, z) => { const b = bones[name]; if (b) b.quaternion.multiply(new THREE.Quaternion().setFromEuler(new THREE.Euler(x, y, z))); };
        const down = -1.3 + 0.28 * fat; // braços mais abertos quando o corpo é mais largo
        rot('upperarm_l', 0, 0, down);
        rot('upperarm_r', 0, 0, -down);
        if (pose === 'hip' && !tired) {
            rot('upperarm_l', 0, 0.15, 0.62 - 0.12 * fat);
            rot('lowerarm_l', 0, 0, -2.0);
            rot('hand_l', 0, 0, -0.4);
        } else {
            rot('lowerarm_l', 0, 0, -0.22);
        }
        rot('lowerarm_r', 0, 0, 0.22);
        if (tired) { rot('neck_01', 0.35, 0, 0); rot('spine_03', 0.15, 0, 0); }
        posed = { sp: bones.spine_01?.quaternion.clone(), hd: bones.Head?.quaternion.clone() };
    }
    let posed = {};
    applyBody();

    await setPart('hair', look.hairStyle);
    if (gender === 'm' && look.beard) await setPart('beard', 'hair_beard');

    // Câmera enquadrando o corpo
    root.updateMatrixWorld(true);
    const box = new THREE.Box3().setFromObject(root);
    const size = box.getSize(new THREE.Vector3()), center = box.getCenter(new THREE.Vector3());
    const dist = size.y / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2))) * 1.08;
    camera.position.set(center.x, center.y + size.y * 0.02, center.z + dist);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.target.copy(center);
    controls.enablePan = false;
    controls.enableZoom = interactive;
    controls.enableRotate = interactive;
    controls.minDistance = dist * 0.45; controls.maxDistance = dist * 1.3;
    controls.minPolarAngle = Math.PI * 0.25; controls.maxPolarAngle = Math.PI * 0.62;
    controls.enableDamping = true;
    controls.autoRotate = !!opts.autoRotate;
    controls.autoRotateSpeed = 1.2;
    controls.addEventListener('start', () => { controls.autoRotate = false; });

    function resize() {
        const w = el.clientWidth || 300, h = el.clientHeight || 400;
        renderer.setSize(w, h, false);
        renderer.domElement.style.width = '100%';
        renderer.domElement.style.height = '100%';
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    }
    resize();
    new ResizeObserver(resize).observe(el);

    const clock = new THREE.Clock();
    const tmpQ = new THREE.Quaternion(), tmpE = new THREE.Euler();
    renderer.setAnimationLoop(() => {
        const t = clock.getElapsedTime();
        const sp = bones['spine_02'];
        if (sp) { const s = 1 + Math.sin(t * 1.6) * 0.012; sp.scale.y = rest['spine_02'].s.y * s; }
        // balanço leve, para parecer vivo
        const sway = (b, q, z) => { if (b && q) b.quaternion.copy(q).multiply(tmpQ.setFromEuler(tmpE.set(0, 0, z))); };
        sway(bones.spine_01, posed.sp, Math.sin(t * 0.9) * 0.018);
        sway(bones.Head, posed.hd, Math.sin(t * 0.9 + 1.2) * 0.03);
        controls.update();
        renderer.render(scene, camera);
    });

    return {
        debug: { bonesRef: bones, root, upAxis, ext: ext.toArray(), U, bindPos, rootQ: root.quaternion.toArray() },
        setLook(next) {
            look = { ...look, ...next };
            U.uColor.value = col(look.skin);
            U.uTop.value = col(look.top);
            U.uBottom.value = col(look.bottom);
            eyeU.uColor.value = col(look.eyes);
            hairU.uColor.value = col(look.hair);
            if (look.shoe) { U.uShoe.value = col(look.shoe); shoeMat.color = col(look.shoe); }
            if ('hairStyle' in next) setPart('hair', look.hairStyle);
            if ('beard' in next) setPart('beard', gender === 'm' && look.beard ? 'hair_beard' : null);
        },
        setStage(s) { stage = s; applyBody(); },
        setFat(v, ms = 900) {
            const from = fat, to = Math.max(0, Math.min(1, v)), t0 = performance.now();
            const step = (now) => { const k = Math.min(1, (now - t0) / ms); fat = from + (to - from) * (1 - Math.pow(1 - k, 3)); applyBody(); if (k < 1) requestAnimationFrame(step); };
            requestAnimationFrame(step);
        },
        setPose(p) { opts.pose = p; applyPose(); },
        getLook: () => ({ ...look }),
    };
}

window.ApexBoneco = { mountBoneco, HAIR_STYLES, DEFAULT_LOOK };
