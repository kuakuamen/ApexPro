/**
 * "Meu boneco" com imagens prontas (public/boneco-img): 6 personagens × 5 corpos × 3 músculos × 4 lados.
 * Arquivo: <personagem>-b<corpo>-<músculo>-<lado>.webp, lado 0 frente, 1 lado, 2 costas, 3 outro lado.
 * Arrastar gira o boneco de lado em lado (com troca suave); no card do início ele gira sozinho.
 * Mesma API dos outros visualizadores (mountBoneco, setLook, setFat, setStage), para a página não mudar.
 */
const BASE = '/boneco-img/';
const VIEWS = 4;

export const CHARACTERS = { f: ['f', 'f2', 'f3'], m: ['m', 'm2', 'm3'] };
export const DEFAULT_LOOK = { f: { character: 'f' }, m: { character: 'm' } };

/** Igual a Boneco::bodyLevel no PHP. */
export function bodyLevel(fat) {
    if (fat === null || fat === undefined || Number.isNaN(fat)) return 2;
    for (const [max, lv] of [[0.12, 1], [0.3, 2], [0.5, 3], [0.75, 4]]) if (fat < max) return lv;
    return 5;
}

/** Igual a Boneco::muscleLevel no PHP. */
export function muscleLevel(stage) {
    return stage <= 1 ? 'A' : stage === 2 ? 'B' : 'C';
}

export const imageUrl = (character, body, muscle, view) => `${BASE}${character}-b${body}-${muscle}-${view}.webp`;

const STYLE_ID = 'bn-img-style';
function injectStyle() {
    if (document.getElementById(STYLE_ID)) return;
    const s = document.createElement('style');
    s.id = STYLE_ID;
    s.textContent = `
        .bn-img { position: absolute; inset: 0; display: flex; justify-content: center; align-items: flex-end; pointer-events: none; }
        .bn-img-fig { position: relative; height: 100%; aspect-ratio: 420 / 900; transform-origin: 50% 100%; animation: bnbreathe 3.6s ease-in-out infinite; }
        .bn-img-fig img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; opacity: 0; transition: opacity .22s ease;
            -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 14%, #000 86%, transparent 100%);
                    mask-image: linear-gradient(90deg, transparent 0, #000 14%, #000 86%, transparent 100%); user-select: none; -webkit-user-drag: none; }
        .bn-img-fig img.on { opacity: 1; }
        .bn-img.tired .bn-img-fig { animation: bntired 4.5s ease-in-out infinite; filter: saturate(.55) brightness(.92); }
        @keyframes bnbreathe { 0%, 100% { transform: scaleY(1); } 50% { transform: scaleY(1.008); } }
        @keyframes bntired { 0%, 100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(3px) rotate(-.4deg); } }
        @media (prefers-reduced-motion: reduce) { .bn-img-fig, .bn-img.tired .bn-img-fig { animation: none; } }
    `;
    document.head.appendChild(s);
}

const loaded = new Map();
function preload(url) {
    if (!loaded.has(url)) {
        loaded.set(url, new Promise((ok, fail) => {
            const i = new Image();
            i.decoding = 'async';
            i.onload = () => ok(url);
            i.onerror = () => { loaded.delete(url); fail(new Error('boneco: imagem não carregou ' + url)); };
            i.src = url;
        }));
    }
    return loaded.get(url);
}

/**
 * @param {HTMLElement} el
 * @param {{gender:'f'|'m', stage?:number, tired?:boolean, look?:object, fat?:number, interactive?:boolean, autoRotate?:boolean}} opts
 */
export async function mountBoneco(el, opts = {}) {
    injectStyle();
    const gender = opts.gender === 'f' ? 'f' : 'm';
    const state = {
        character: CHARACTERS[gender].includes(opts.look?.character) ? opts.look.character : DEFAULT_LOOK[gender].character,
        body: bodyLevel(opts.fat),
        muscle: muscleLevel(opts.stage ?? 0),
        view: 0,
    };

    const wrap = document.createElement('div');
    wrap.className = 'bn-img' + (opts.tired ? ' tired' : '');
    const fig = document.createElement('div');
    fig.className = 'bn-img-fig';
    const imgs = Array.from({ length: VIEWS }, (_, v) => {
        const i = document.createElement('img');
        i.alt = v === 0 ? 'Seu boneco' : '';
        i.draggable = false;
        fig.appendChild(i);
        return i;
    });
    wrap.appendChild(fig);

    const urls = () => Array.from({ length: VIEWS }, (_, v) => imageUrl(state.character, state.body, state.muscle, v));
    let token = 0;
    /** Carrega as 4 vistas do conjunto atual e só então troca (sem piscar). */
    async function apply() {
        const my = ++token;
        const list = urls();
        await preload(list[state.view]);          // a vista visível primeiro
        if (my !== token) return;
        await Promise.all(list.map(preload));
        if (my !== token) return;
        list.forEach((u, v) => { imgs[v].src = u; });
        showView(state.view);
    }
    function showView(v) {
        state.view = ((v % VIEWS) + VIEWS) % VIEWS;
        imgs.forEach((i, k) => i.classList.toggle('on', k === state.view));
    }

    await apply();
    el.appendChild(wrap);

    // Arrastar para girar: cada ~55 px muda de lado.
    if (opts.interactive !== false) {
        let startX = null, startView = 0;
        el.addEventListener('pointerdown', (e) => { startX = e.clientX; startView = state.view; el.setPointerCapture?.(e.pointerId); el.style.cursor = 'grabbing'; });
        el.addEventListener('pointermove', (e) => {
            if (startX === null) return;
            const steps = Math.round((e.clientX - startX) / 55);
            if (((startView - steps) % VIEWS + VIEWS) % VIEWS !== state.view) showView(startView - steps);
        });
        const end = () => { startX = null; el.style.cursor = ''; };
        el.addEventListener('pointerup', end);
        el.addEventListener('pointercancel', end);
        el.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') showView(state.view + 1);
            if (e.key === 'ArrowRight') showView(state.view - 1);
        });
        if (!el.hasAttribute('tabindex')) el.tabIndex = 0;
    }

    let timer = null;
    if (opts.autoRotate && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        timer = setInterval(() => showView(state.view + 1), 1400);
    }

    return {
        setLook(look = {}) {
            if (CHARACTERS[gender].includes(look.character) && look.character !== state.character) {
                state.character = look.character;
                return apply();
            }
        },
        setFat(fat) {
            const b = bodyLevel(fat);
            if (b !== state.body) { state.body = b; return apply(); }
        },
        setStage(stage) {
            const m = muscleLevel(stage);
            if (m !== state.muscle) { state.muscle = m; return apply(); }
        },
        setView: showView,
        setPose() {},
        getLook: () => ({ character: state.character }),
        debug: () => ({ ...state, urls: urls() }),
        destroy() { clearInterval(timer); wrap.remove(); },
    };
}

window.ApexBoneco = { mountBoneco, DEFAULT_LOOK, CHARACTERS, bodyLevel, muscleLevel, imageUrl, style: 'img' };
