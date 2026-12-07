// Boneco do app do aluno, estilo anime (three.js + VRM). Modelos VRoid CC0 em public/boneco-anime.
// O aluno gira com o dedo e troca pele, olhos, cabelo e roupa. O corpo segue a avaliação física (gordura)
// e fica mais forte com os treinos (estágio 0 a 4). A roupa de treino é pintada no corpo (por altura).
import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { VRMLoaderPlugin, VRMUtils } from '@pixiv/three-vrm';

const BASE = '/boneco-anime/';

export const HAIR_STYLES = {
    f: [['hair_ponytail', 'Rabo de cavalo'], ['hair_bob', 'Chanel'], ['hair_short', 'Curto'], ['hair_twintail', 'Maria-chiquinha'], ['none', 'Raspado']],
    m: [['hair_messy', 'Espetado'], ['none', 'Raspado']],
};

export const DEFAULT_LOOK = {
    f: { skin: '#f1c6a8', eyes: '#6b3e22', hair: '#5a3825', hairStyle: 'hair_ponytail', top: '#1f1c26', bottom: '#241e2c', shoe: '#f4f4f7' },
    m: { skin: '#e9b995', eyes: '#3d2a1c', hair: '#1d1a22', hairStyle: 'hair_messy', top: '#7c3aed', bottom: '#111827', shoe: '#f4f4f7' },
};

const loader = new GLTFLoader();
loader.register((p) => new VRMLoaderPlugin(p));

// Baixa uma vez (com novas tentativas se a rede falhar) e monta um VRM novo a cada uso
const bytes = {};
async function fetchBytes(name, tries = 4) {
    for (let i = 1; ; i++) {
        try {
            const r = await fetch(BASE + name + '.vrm');
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return await r.arrayBuffer();
        } catch (e) {
            if (i >= tries) throw e;
            await new Promise((res) => setTimeout(res, 400 * i));
        }
    }
}
async function loadVrm(name) {
    const buf = await (bytes[name] ??= fetchBytes(name).catch((e) => { delete bytes[name]; throw e; }));
    const gltf = await loader.parseAsync(buf.slice(0), BASE);
    return gltf.userData.vrm;
}

const col = (hex) => new THREE.Color(hex);
const surface = (m) => (Array.isArray(m.material) ? m.material[0] : m.material);

/** Cor média (linear) dos pixels de uma textura, só os claros o bastante (pele, cabelo...). */
function avgColor(tex, minLum = 0.03) {
    const img = tex?.image;
    if (!img) return new THREE.Color(0.8, 0.6, 0.5);
    const c = document.createElement('canvas');
    c.width = c.height = 64;
    const g = c.getContext('2d');
    g.drawImage(img, 0, 0, 64, 64);
    const d = g.getImageData(0, 0, 64, 64).data;
    const lin = (v) => Math.pow(v / 255, 2.2);
    let r = 0, gg = 0, b = 0, n = 0;
    for (let i = 0; i < d.length; i += 4) {
        if (d[i + 3] < 128) continue;
        const R = lin(d[i]), G = lin(d[i + 1]), B = lin(d[i + 2]);
        if (0.299 * R + 0.587 * G + 0.114 * B < minLum) continue;
        r += R; gg += G; b += B; n++;
    }
    return n ? new THREE.Color(r / n, gg / n, b / n) : new THREE.Color(0.8, 0.6, 0.5);
}
const lumOf = (c) => 0.299 * c.r + 0.587 * c.g + 0.114 * c.b;

/** Muda o shader MToon (anime): troca a cor e a cor de sombra; o contorno e o sombreado "desenho" continuam. */
function patchMToon(mat, key, uniforms, decl, main, shade) {
    if (mat.userData.apxPatched) return; // o mesmo material pode estar em várias partes
    mat.userData.apxPatched = true;
    const prev = mat.onBeforeCompile;
    mat.onBeforeCompile = (shader, r) => {
        prev?.call(mat, shader, r);
        Object.assign(shader.uniforms, uniforms);
        shader.vertexShader = shader.vertexShader
            .replace('#include <common>', '#include <common>\nvarying vec3 vBind;')
            .replace('#include <begin_vertex>', '#include <begin_vertex>\nvBind = position;');
        shader.fragmentShader = shader.fragmentShader
            .replace('#include <common>', '#include <common>\nvarying vec3 vBind;\n' + decl)
            .replace('  // #include <color_fragment>', main + '\n  // #include <color_fragment>')
            .replace('  material.shadingShift = shadingShiftFactor;', shade + '\n  material.shadingShift = shadingShiftFactor;');
    };
    const prevKey = mat.customProgramCacheKey.bind(mat);
    mat.customProgramCacheKey = () => prevKey() + '|apx-' + key;
    mat.needsUpdate = true;
}

const SKIN_SHADE = 'vec3( 0.9, 0.74, 0.76 )';

/** Tênis: peça própria presa no osso do pé (o modelo tem sapato social, que fica escondido). */
function addShoes(vrm, look, gender) {
    const upperMat = new THREE.MeshToonMaterial({ color: col(look.shoe || '#f4f4f7') });
    const soleMat = new THREE.MeshToonMaterial({ color: 0xffffff });
    const stripeMat = new THREE.MeshToonMaterial({ color: 0x9ca3af });
    const k = gender === 'f' ? 0.92 : 1.02;
    const flatBelow = (g, y0) => { const p = g.attributes.position; for (let i = 0; i < p.count; i++) if (p.getY(i) < y0) p.setY(i, y0); g.computeVertexNormals(); return g; };
    const shoeGeo = (r, len, sx, sy, cy, floor) => {
        const g = new THREE.CapsuleGeometry(r, len, 6, 16);
        g.rotateX(Math.PI / 2); g.scale(sx, sy, 1); g.translate(0, cy, 0);
        return flatBelow(g, floor);
    };
    for (const sd of ['left', 'right']) {
        const foot = vrm.humanoid.getRawBoneNode(sd + 'Foot'), toes = vrm.humanoid.getRawBoneNode(sd + 'Toes');
        if (!foot) continue;
        const fp = foot.getWorldPosition(new THREE.Vector3());
        const tp = toes ? toes.getWorldPosition(new THREE.Vector3()) : fp.clone().add(new THREE.Vector3(0, 0, 0.12));
        const dir = Math.sign(tp.z - fp.z) || 1; // para onde o pé aponta
        const heel = fp.z - dir * 0.065 * k, toe = tp.z + dir * 0.075 * k;
        const len = Math.abs(toe - heel), mid = (toe + heel) / 2;
        const g = new THREE.Group();
        g.add(new THREE.Mesh(shoeGeo(0.048 * k, len - 0.096 * k, 1.0, 0.9, 0.045, 0.01), upperMat));
        g.add(new THREE.Mesh(shoeGeo(0.053 * k, len - 0.096 * k, 1.03, 0.4, 0.012, -0.004), soleMat));
        const stripe = new THREE.Mesh(shoeGeo(0.0495 * k, len * 0.42, 1.0, 0.22, 0.04, 0.03), stripeMat);
        stripe.position.z = -dir * len * 0.08;
        g.add(stripe);
        g.position.set(fp.x, 0, mid);
        g.updateMatrixWorld(true);
        foot.attach(g);
    }
    return upperMat;
}

export async function mountBoneco(el, opts) {
    const gender = opts.gender === 'f' ? 'f' : 'm';
    const styles = HAIR_STYLES[gender].map((s) => s[0]);
    let look = { ...DEFAULT_LOOK[gender], ...(opts.look || {}) };
    if (!styles.includes(look.hairStyle)) look.hairStyle = DEFAULT_LOOK[gender].hairStyle; // visual salvo do boneco antigo
    let stage = Math.max(0, Math.min(4, opts.stage ?? 0));
    const tired = !!opts.tired;
    const interactive = opts.interactive !== false;

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    el.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(26, 1, 0.05, 50);
    scene.add(new THREE.HemisphereLight(0xffffff, 0xb9a5e8, 1.1));
    const key = new THREE.DirectionalLight(0xffffff, 2.2); key.position.set(0.6, 2.2, 3); scene.add(key);
    const rim = new THREE.DirectionalLight(0xd8b4fe, 1.2); rim.position.set(-2, 2, -2.5); scene.add(rim);
    const shadowTex = (() => {
        const c = document.createElement('canvas'); c.width = c.height = 128;
        const g = c.getContext('2d'), gr = g.createRadialGradient(64, 64, 0, 64, 64, 64);
        gr.addColorStop(0, 'rgba(20,10,40,0.45)'); gr.addColorStop(1, 'rgba(20,10,40,0)');
        g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
        return new THREE.CanvasTexture(c);
    })();
    const shadow = new THREE.Mesh(new THREE.PlaneGeometry(0.9, 0.55), new THREE.MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false }));
    shadow.rotation.x = -Math.PI / 2; shadow.position.y = 0.002;
    scene.add(shadow);

    const vrm = await loadVrm(gender === 'f' ? 'female' : 'male');
    VRMUtils.rotateVRM0(vrm);
    scene.add(vrm.scene);
    vrm.scene.updateMatrixWorld(true);
    const H = vrm.humanoid;
    const raw = (n) => H.getRawBoneNode(n);
    const wpos = (n) => raw(n)?.getWorldPosition(new THREE.Vector3());

    // Medidas do corpo (pose original): alturas para pintar a roupa
    const neck = wpos('neck'), chest = wpos('chest'), upperChest = wpos('upperChest') || chest, spine = wpos('spine'), hips = wpos('hips'),
        thigh = wpos('leftUpperLeg'), knee = wpos('leftLowerLeg'), ankle = wpos('leftFoot'), ua = wpos('leftUpperArm');

    // Materiais
    let faceTex = null;
    const meshes = [];
    vrm.scene.traverse((o) => { if (o.isMesh) { o.frustumCulled = false; meshes.push(o); } });
    meshes.forEach((m) => { if (/Face_00_SKIN/.test(surface(m).name)) faceTex = surface(m).map; });
    const skinBase = avgColor(faceTex, 0.35);

    const U = {
        uSkin: { value: col(look.skin) }, uSkinBase: { value: skinBase }, uTop: { value: col(look.top) }, uBottom: { value: col(look.bottom) },
        uNeckY: { value: neck.y }, uChestY: { value: chest.y + (upperChest.y - chest.y) * 0.2 },
        uWaistY: { value: spine.y + (chest.y - spine.y) * (gender === 'f' ? 0.1 : 0.2) },
        uBandY: { value: spine.y + (chest.y - spine.y) * (gender === 'f' ? 0.18 : 0.05) },
        uHipY: { value: thigh.y }, uKneeY: { value: knee.y }, uAnkleY: { value: ankle.y + (knee.y - ankle.y) * 0.1 },
        uArmX: { value: Math.abs(ua.x) }, uArmY: { value: ua.y }, uFemale: { value: gender === 'f' ? 1 : 0 },
    };
    const hairU = { uHair: { value: col(look.hair) }, uRef: { value: 0.3 } };
    const eyeU = { uEye: { value: col(look.eyes) }, uRef: { value: 0.3 } };
    const browU = { uHair: hairU.uHair, uRef: { value: 0.1 } };

    const bodyDecl = `
        uniform vec3 uSkin; uniform vec3 uSkinBase; uniform vec3 uTop; uniform vec3 uBottom;
        uniform float uNeckY; uniform float uChestY; uniform float uWaistY; uniform float uBandY; uniform float uHipY; uniform float uKneeY; uniform float uAnkleY;
        uniform float uArmX; uniform float uArmY; uniform float uFemale;`;
    const skinCode = `
        vec3 apxRatio = diffuseColor.rgb / max( uSkinBase, vec3( 0.01 ) );
        float apxSkinM = 1.0 - smoothstep( 0.14, 0.32, length( apxRatio - vec3( 1.0 ) ) ); // fora disso: meia, roupa íntima
        vec3 apxCol = uSkin * mix( vec3( 1.0 ), clamp( apxRatio, vec3( 0.72 ), vec3( 1.12 ) ), apxSkinM );
        float apxCloth = 0.0;`;
    const bodyMain = skinCode + `
        float y = vBind.y; float ax = abs( vBind.x );
        float inTorso = 1.0 - step( uArmX * 0.98, ax ) * step( uArmY - 0.1, y );
        float span = uNeckY - uChestY;
        // mulher: top cropped de gola alta; homem: regata
        float topLow = uFemale > 0.5 ? mix( uChestY, uWaistY, 0.25 ) : uWaistY;
        float scoopY = uNeckY - span * ( uFemale > 0.5 ? 0.3 : 0.42 );
        float strapIn = uArmX * ( uFemale > 0.5 ? 0.0 : 0.3 ), strapOut = uArmX * ( uFemale > 0.5 ? 0.55 : 0.68 );
        float onStrap = smoothstep( strapIn - 0.012, strapIn + 0.004, ax ) * ( 1.0 - smoothstep( strapOut - 0.004, strapOut + 0.012, ax ) );
        float upper = mix( scoopY, uNeckY - span * 0.12, onStrap );
        upper = mix( upper, uChestY + span * ( uFemale > 0.5 ? 0.15 : 0.32 ), smoothstep( strapOut, uArmX * 0.98, ax ) );
        float topM = smoothstep( topLow - 0.003, topLow + 0.003, y ) * ( 1.0 - smoothstep( upper - 0.003, upper + 0.003, y ) ) * inTorso;
        // legging (mulher) ou short (homem)
        float botLow = uFemale > 0.5 ? uAnkleY : mix( uKneeY, uHipY, 0.35 );
        float onLegs = y < uArmY - 0.2 ? 1.0 : 0.0;
        float botM = smoothstep( botLow - 0.003, botLow + 0.003, y ) * ( 1.0 - smoothstep( uBandY - 0.004, uBandY + 0.002, y ) ) * onLegs;
        float band = smoothstep( uBandY - 0.04, uBandY - 0.036, y );
        apxCol = mix( apxCol, uTop, topM );
        apxCol = mix( apxCol, uBottom * mix( 1.0, 0.7, band ), botM * ( 1.0 - topM ) );
        apxCloth = max( topM, botM );
        diffuseColor.rgb = apxCol;`;
    const bodyShade = `material.shadeColor = diffuseColor.rgb * mix( ${SKIN_SHADE}, vec3( 0.6 ), apxCloth );`;
    const lumTint = (u, mixK, lo, hi) => `
        float apxL = dot( diffuseColor.rgb, vec3( 0.299, 0.587, 0.114 ) );
        diffuseColor.rgb = ${u} * clamp( mix( 1.0, apxL / uRef, ${mixK} ), ${lo}, ${hi} );`;
    const patchHair = (mat) => {
        hairU.uRef.value = Math.max(0.02, lumOf(avgColor(mat.map, 0.01)));
        patchMToon(mat, 'hair', { uHair: hairU.uHair, uRef: { value: hairU.uRef.value } }, 'uniform vec3 uHair; uniform float uRef;',
            lumTint('uHair', '0.7', '0.25', '1.7'), 'material.shadeColor = diffuseColor.rgb * 0.6;');
    };

    for (const m of meshes) {
        const mat = surface(m), n = mat.name || '';
        if (/_CLOTH/.test(n)) { m.visible = false; continue; } // uniforme do modelo original (vira roupa de treino pintada)
        if (/Body_00_SKIN/.test(n)) patchMToon(mat, 'body', U, bodyDecl, bodyMain, bodyShade);
        else if (/Face_00_SKIN/.test(n)) patchMToon(mat, 'face', U, bodyDecl, skinCode + 'diffuseColor.rgb = apxCol;', `material.shadeColor = diffuseColor.rgb * ${SKIN_SHADE};`);
        else if (/HairBack|_HAIR/.test(n)) patchHair(mat);
        else if (/FaceBrow/.test(n)) {
            browU.uRef.value = Math.max(0.01, lumOf(avgColor(mat.map, 0.005)));
            patchMToon(mat, 'brow', browU, 'uniform vec3 uHair; uniform float uRef;', lumTint('uHair * 0.75', '0.5', '0.3', '1.4'), 'material.shadeColor = diffuseColor.rgb * 0.7;');
        } else if (/EyeIris/.test(n)) {
            eyeU.uRef.value = Math.max(0.02, lumOf(avgColor(mat.map, 0.01)));
            patchMToon(mat, 'iris', eyeU, 'uniform vec3 uEye; uniform float uRef;', lumTint('uEye', '0.85', '0.15', '1.8'), 'material.shadeColor = diffuseColor.rgb * 0.85;');
        }
    }

    const shoeMat = addShoes(vrm, look, gender);

    // Cabelo: vem de outro modelo; vira peça fixa presa na cabeça (na pose original)
    const head = raw('head');
    const headRest = head.matrixWorld.clone();
    let hairPart = null, hairToken = 0;
    async function setHair(name) {
        const token = ++hairToken;
        if (hairPart) { hairPart.removeFromParent(); hairPart = null; }
        if (!name || name === 'none') return;
        let donor;
        try { donor = await loadVrm(name); } catch { return; } // sem cabelo se a rede falhar
        if (token !== hairToken) return;
        VRMUtils.rotateVRM0(donor);
        donor.scene.updateMatrixWorld(true);
        // Na pose original a malha com esqueleto fica onde está a própria malha: leva para o espaço da cabeça do doador,
        // e põe na cabeça do boneco na mesma posição relativa.
        const dHead = donor.humanoid.getRawBoneNode('head');
        const toHead = new THREE.Matrix4().copy(dHead.matrixWorld).invert();
        const grp = new THREE.Group();
        donor.scene.traverse((o) => {
            if (!o.isMesh) return;
            const n = surface(o).name || '';
            if (!/_HAIR/.test(n) || /HairBack/.test(n)) return;
            const mats = Array.isArray(o.material) ? o.material : [o.material];
            patchHair(mats[0]);
            const mesh = new THREE.Mesh(o.geometry, o.material);
            new THREE.Matrix4().multiplyMatrices(toHead, o.matrixWorld).decompose(mesh.position, mesh.quaternion, mesh.scale);
            mesh.frustumCulled = false;
            grp.add(mesh);
        });
        // a cabeça do boneco pode estar engrossada (pescoço/gordura): o cabelo acompanha
        head.add(grp);
        hairPart = grp;
        void headRest;
    }

    // Forma do corpo = gordura (avaliação) + músculo (treinos). Escala de grossura por osso (eixos do mundo).
    const rest = {};
    const BONES = ['hips', 'spine', 'chest', 'upperChest', 'neck', 'head', 'leftShoulder', 'rightShoulder', 'leftUpperArm', 'rightUpperArm',
        'leftLowerArm', 'rightLowerArm', 'leftHand', 'rightHand', 'leftUpperLeg', 'rightUpperLeg', 'leftLowerLeg', 'rightLowerLeg', 'leftFoot', 'rightFoot'];
    BONES.forEach((n) => { const b = raw(n); if (b) rest[n] = b.scale.clone(); });
    let fat = Math.max(0, Math.min(1, opts.fat ?? 0.25));
    function applyBody() {
        const t = stage / 4, f = fat, female = gender === 'f';
        const L = THREE.MathUtils.lerp;
        // base adulta e atlética; quanto mais treino, mais músculo (homem bem mais forte, estilo lutador)
        const limb = L(1.0, female ? 1.16 : 1.5, t);      // braços
        const leg = L(1.0, female ? 1.12 : 1.18, t);      // pernas (sem exagero: o short vira saia)
        const chestW = L(female ? 1.0 : 1.08, female ? 1.06 : 1.4, t);
        const chestD = L(1.0, female ? 1.05 : 1.35, t);
        const want = {
            hips: [1 + (female ? 0.45 : 0.32) * f, 1, 1 + 0.45 * f],
            spine: [1 + (female ? 0.62 : 0.7) * f, 1, 1 + (female ? 1.15 : 1.45) * f],
            chest: [L(1, chestW, 0.6) * (1 + 0.3 * f), 1, L(1, chestD, 0.6) * (1 + 0.75 * f)],
            upperChest: [chestW * (1 + 0.08 * f), 1, chestD * (1 + 0.2 * f)],
            neck: [L(1, 1.15, female ? 0 : t) * (1 + 0.35 * f), 1, L(1, 1.15, female ? 0 : t) * (1 + 0.35 * f)],
            head: [1, 1, 1],
        };
        for (const sd of ['left', 'right']) {
            want[sd + 'Shoulder'] = [1, 1, 1];
            want[sd + 'UpperArm'] = [1, limb * (1 + 0.4 * f), limb * (1 + 0.4 * f)];
            want[sd + 'LowerArm'] = [1, L(1, limb, 0.7) * (1 + 0.22 * f), L(1, limb, 0.7) * (1 + 0.22 * f)];
            want[sd + 'Hand'] = [1, 1 + 0.08 * f, 1 + 0.08 * f];
            want[sd + 'UpperLeg'] = [leg * (1 + 0.6 * f), 1, leg * (1 + 0.6 * f)];
            want[sd + 'LowerLeg'] = [L(1, leg, 1.2) * (1 + 0.35 * f), 1, L(1, leg, 1.2) * (1 + 0.35 * f)];
            want[sd + 'Foot'] = [1, 1, 1];
        }
        const byNode = new Map(BONES.map((n) => [raw(n), n]).filter(([b]) => b));
        const abs = (o) => { while (o) { const n = byNode.get(o); if (n && want[n]) return want[n]; o = o.parent; } return [1, 1, 1]; };
        for (const n of BONES) {
            const b = raw(n);
            if (!b || !want[n]) continue;
            const p = abs(b.parent), w = want[n];
            b.scale.set(rest[n].x * w[0] / p[0], rest[n].y * w[1] / p[1], rest[n].z * w[2] / p[2]);
        }
        applyPose();
    }

    // Pose: braços relaxados; a mulher fica com a mão na cintura
    let pose = opts.pose || (gender === 'f' ? 'hip' : 'relaxed');
    const N = (n) => H.getNormalizedBoneNode(n);
    function applyPose() {
        ['leftUpperArm', 'rightUpperArm', 'leftLowerArm', 'rightLowerArm', 'leftHand', 'rightHand', 'neck', 'upperChest', 'spine', 'head']
            .forEach((n) => N(n)?.quaternion.identity());
        const rot = (n, x, y, z) => { const b = N(n); if (b) b.quaternion.multiply(new THREE.Quaternion().setFromEuler(new THREE.Euler(x, y, z))); };
        const down = 1.22 - 0.25 * fat; // braços mais abertos quando o corpo é mais largo
        rot('leftUpperArm', 0, 0, down);
        rot('rightUpperArm', 0, 0, -down);
        if (pose === 'hip' && !tired) {
            rot('leftUpperArm', 0, -0.2, -0.55 + 0.1 * fat);
            rot('leftLowerArm', 0, 0, 1.9);
            rot('leftHand', 0, 0, 0.35);
        }
        if (tired) { rot('neck', 0.3, 0, 0); rot('upperChest', 0.12, 0, 0); }
    }
    const posed = () => ({ sp: N('spine')?.quaternion.clone(), hd: N('head')?.quaternion.clone() });
    let base = {};
    function poseNow() { applyBody(); base = posed(); }
    poseNow();

    await setHair(look.hairStyle);

    // Câmera enquadrando o corpo
    vrm.update(0);
    vrm.scene.updateMatrixWorld(true);
    const box = new THREE.Box3().setFromObject(vrm.scene);
    const size = box.getSize(new THREE.Vector3()), center = box.getCenter(new THREE.Vector3());
    const dist = size.y / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2))) * 1.08;
    camera.position.set(center.x, center.y + size.y * 0.02, center.z + dist);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.target.copy(center);
    controls.enablePan = false;
    controls.enableZoom = interactive;
    controls.enableRotate = interactive;
    controls.minDistance = dist * 0.4; controls.maxDistance = dist * 1.3;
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

    // Rosto: sorriso leve, pisca de vez em quando; cansado fica com o olho meio fechado
    const E = vrm.expressionManager;
    const setE = (n, v) => { try { E?.setValue(n, v); } catch { /* expressão não existe */ } };
    setE('relaxed', tired ? 0 : 0.35);
    let nextBlink = 2, blinkT = -1;
    const clock = new THREE.Clock();
    const tmpQ = new THREE.Quaternion(), tmpE = new THREE.Euler();
    renderer.setAnimationLoop(() => {
        const dt = Math.min(clock.getDelta(), 0.1), t = clock.elapsedTime;
        // respira e balança de leve
        const sway = (n, q, z, x = 0) => { const b = N(n); if (b && q) b.quaternion.copy(q).multiply(tmpQ.setFromEuler(tmpE.set(x, 0, z))); };
        sway('spine', base.sp, Math.sin(t * 0.9) * 0.02, Math.sin(t * 1.6) * 0.012);
        sway('head', base.hd, Math.sin(t * 0.9 + 1.2) * 0.035);
        if (t > nextBlink && blinkT < 0) blinkT = 0;
        let blink = tired ? 0.55 : 0;
        if (blinkT >= 0) {
            blinkT += dt;
            const k = blinkT / 0.16;
            blink = Math.max(blink, k < 1 ? Math.sin(k * Math.PI) : 0);
            if (k >= 1) { blinkT = -1; nextBlink = t + 2 + Math.random() * 3; }
        }
        setE('blink', blink);
        vrm.update(dt);
        controls.update();
        renderer.render(scene, camera);
    });

    return {
        debug: { vrm, U, raw, N, rest },
        setLook(next) {
            look = { ...look, ...next };
            U.uSkin.value = col(look.skin);
            U.uTop.value = col(look.top);
            U.uBottom.value = col(look.bottom);
            eyeU.uEye.value = col(look.eyes);
            hairU.uHair.value.copy(col(look.hair));
            if (look.shoe) shoeMat.color = col(look.shoe);
            if ('hairStyle' in next) setHair(styles.includes(look.hairStyle) ? look.hairStyle : 'none');
        },
        setStage(s) { stage = s; poseNow(); },
        setFat(v, ms = 900) {
            const from = fat, to = Math.max(0, Math.min(1, v)), t0 = performance.now();
            const step = (now) => { const k = Math.min(1, (now - t0) / ms); fat = from + (to - from) * (1 - Math.pow(1 - k, 3)); poseNow(); if (k < 1) requestAnimationFrame(step); };
            requestAnimationFrame(step);
        },
        setPose(p) { pose = p; poseNow(); },
        getLook: () => ({ ...look }),
    };
}

window.ApexBoneco = { mountBoneco, HAIR_STYLES, DEFAULT_LOOK, style: 'anime' };
