/*
 * Enquadramento do antes/depois (Painel → Resultados → Enquadramento).
 *
 * 1. Abre as fotos originais (rota do painel, mesma origem) e acha o corpo em cada uma com o MediaPipe Pose.
 *    A detecção roda AQUI no navegador: a foto não é enviada para nenhum serviço. Da internet vêm só o
 *    programa (WASM) e o modelo, que não recebem nada do painel.
 * 2. Para cada linha (antes | depois) iguala a ESCALA pela distância vertical entre pontos do corpo que
 *    aparecem nas duas fotos (cabeça, ombros, quadril, joelhos, tornozelos) — nunca pela largura do corpo,
 *    que é justamente o que muda com o resultado — e alinha a altura desses pontos.
 * 3. Mostra a prévia na mesma montagem que o servidor gera (1095×795) e deixa ajustar cada foto à mão.
 *
 * Só recorte, zoom igual nos dois eixos e deslocamento. Nenhum pixel da pessoa é alterado.
 * Ao salvar, manda para o servidor de qual foto vem cada quadro e a janela visível; o servidor confere e monta.
 */

const WASM_URL = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.3.0/wasm';
const MODEL_URL = 'https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_full/float16/1/pose_landmarker_full.task';

const VISIBLE = 0.35;
const ANCHORS = [
    ['head', [0]],
    ['shoulders', [11, 12]],
    ['hips', [23, 24]],
    ['knees', [25, 26]],
    ['ankles', [27, 28]],
];
const FEET = [29, 30, 31, 32];
const GUIDE_COLOR = 'rgba(74, 222, 128, .85)';

const root = document.querySelector('[data-framing]');
if (root) {
    start(root, JSON.parse(root.querySelector('[data-framing-config]').textContent));
}

function start(root, config) {
    const canvas = root.querySelector('[data-preview]');
    const ctx = canvas.getContext('2d');
    const status = root.querySelector('[data-status]');
    const notes = root.querySelector('[data-notes]');
    const output = root.querySelector('[data-composition]');
    const selectedLabel = root.querySelector('[data-selected-label]');
    const zoom = root.querySelector('[data-zoom]');
    const guidesToggle = root.querySelector('[data-guides]');
    const grid = config.cells.length === 4;

    canvas.width = config.width;
    canvas.height = config.height;

    const labels = grid
        ? ['Antes (1º ângulo)', 'Depois (1º ângulo)', 'Antes (2º ângulo)', 'Depois (2º ângulo)']
        : ['Antes', 'Depois'];

    // Cada quadro: de onde vem (foto + área útil), a pose achada e a janela visível (crop).
    const cells = config.composition.cells.map((cell, index) => ({
        box: config.cells[index],
        source: { slot: cell.slot, region: cell.region, pose: null },
        crop: { ...cell.crop },
        auto: null,
    }));

    const images = {};
    let selected = 0;
    let detected = false;

    // ------------------------------------------------------------------ desenho

    function draw() {
        ctx.fillStyle = '#000';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        cells.forEach((cell) => {
            const image = images[cell.source.slot];
            if (!image) return;
            const { box, crop } = cell;
            ctx.drawImage(image, crop.x, crop.y, crop.w, crop.w * box.h / box.w, box.x, box.y, box.w, box.h);
        });

        if (guidesToggle.checked) drawGuides();

        const box = cells[selected].box;
        ctx.strokeStyle = '#E10600';
        ctx.lineWidth = 4;
        ctx.setLineDash([]);
        ctx.strokeRect(box.x + 2, box.y + 2, box.w - 4, box.h - 4);

        refreshPanel();
    }

    // Linhas na altura dos pontos do corpo da foto da ESQUERDA de cada linha: a da direita deve encostar nelas.
    function drawGuides() {
        ctx.save();
        ctx.strokeStyle = GUIDE_COLOR;
        ctx.lineWidth = 2;
        ctx.setLineDash([10, 8]);

        for (let row = 0; row < cells.length; row += 2) {
            const left = cells[row];
            const pose = left.source.pose;
            if (!pose) continue;
            const scale = left.box.w / left.crop.w;
            const extent = bodyExtent(pose);
            const ys = [extent.top, ...ANCHORS.map(([key]) => pose.anchors[key]?.y).filter((y) => y !== undefined), extent.bottom];

            ys.forEach((y) => {
                const out = left.box.y + (y - left.crop.y) * scale;
                if (out < left.box.y || out > left.box.y + left.box.h) return;
                ctx.beginPath();
                ctx.moveTo(0, out);
                ctx.lineTo(canvas.width, out);
                ctx.stroke();
            });
        }

        ctx.restore();
    }

    function refreshPanel() {
        const cell = cells[selected];
        selectedLabel.textContent = labels[selected];

        const [minW, maxW] = cropWidthLimits(cell);
        zoom.value = maxW === minW ? 0 : Math.round(1000 * Math.log(maxW / cell.crop.w) / Math.log(maxW / minW));

        output.value = JSON.stringify(cells.map((c) => ({
            slot: c.source.slot,
            region: c.source.region,
            crop: { x: round(c.crop.x), y: round(c.crop.y), w: round(c.crop.w) },
        })));

        const list = [];
        cells.forEach((c, index) => {
            const upscale = c.box.w / c.crop.w;
            if (upscale > config.softUpscale) {
                list.push(`${labels[index]}: ampliada ${upscale.toFixed(1).replace('.', ',')}× — pode perder nitidez (foto com pouca resolução ou tirada de longe).`);
            }
            if (c.source.pose && cutsBody(c)) {
                list.push(`${labels[index]}: parte do corpo ficou fora do quadro. Afaste o zoom ou reposicione, se quiser mostrar inteiro.`);
            }
        });
        notes.innerHTML = '';
        list.forEach((text) => {
            const li = document.createElement('li');
            li.textContent = text;
            notes.appendChild(li);
        });
        notes.hidden = list.length === 0;
    }

    // ------------------------------------------------------------------ geometria

    function cropWidthLimits(cell) {
        const { region } = cell.source;
        const ratio = cell.box.h / cell.box.w;
        const maxW = Math.min(region.w, region.h / ratio);
        const minW = Math.min(maxW, cell.box.w / config.maxUpscale);
        return [minW, maxW];
    }

    // Mesma regra do servidor (ResultComposer::clampCrop): sem área vazia, sem esticar, até 4× de zoom.
    function clamp(cell) {
        const { region } = cell.source;
        const [minW, maxW] = cropWidthLimits(cell);
        const crop = cell.crop;
        crop.w = Math.max(minW, Math.min(maxW, crop.w));
        const h = crop.w * cell.box.h / cell.box.w;
        crop.x = Math.max(region.x, Math.min(region.x + region.w - crop.w, crop.x));
        crop.y = Math.max(region.y, Math.min(region.y + region.h - h, crop.y));
    }

    function coverCrop(cell) {
        const [, maxW] = cropWidthLimits(cell);
        const { region } = cell.source;
        const h = maxW * cell.box.h / cell.box.w;
        return { x: region.x + (region.w - maxW) / 2, y: region.y + (region.h - h) / 2, w: maxW };
    }

    function zoomAround(cell, newWidth, fx = 0.5, fy = 0.5) {
        const ratio = cell.box.h / cell.box.w;
        const crop = cell.crop;
        const px = crop.x + crop.w * fx;
        const py = crop.y + crop.w * ratio * fy;
        crop.w = newWidth;
        crop.x = px - newWidth * fx;
        crop.y = py - newWidth * ratio * fy;
        clamp(cell);
    }

    function cutsBody(cell) {
        const extent = bodyExtent(cell.source.pose);
        const bottom = cell.crop.y + cell.crop.w * cell.box.h / cell.box.w;
        const tolerance = 0.02 * (extent.bottom - extent.top);
        return extent.top < cell.crop.y - tolerance || extent.bottom > bottom + tolerance;
    }

    // ------------------------------------------------------------------ enquadramento automático

    function autoFrameRow(row) {
        const pair = [cells[row], cells[row + 1]];
        const poses = pair.map((c) => c.source.pose);

        if (poses[0] && poses[1]) {
            const common = ANCHORS.map(([key]) => key).filter((key) => poses[0].anchors[key] && poses[1].anchors[key]);
            if (common.length >= 2) {
                const top = common[0];
                const bottom = common[common.length - 1];
                const spans = poses.map((p) => p.anchors[bottom].y - p.anchors[top].y);
                if (spans[0] > 0 && spans[1] > 0) {
                    // k: quanto a foto da direita precisa de zoom em relação à da esquerda para a pessoa ficar do mesmo tamanho
                    framePair(pair, spans[0] / spans[1], top, bottom);
                    return 'aligned';
                }
            }
        }

        pair.forEach((cell) => (cell.source.pose ? frameAlone(cell) : Object.assign(cell.crop, coverCrop(cell))));
        return poses[0] || poses[1] ? 'partial' : 'none';
    }

    function framePair(pair, k, topKey, bottomKey) {
        const [a, b] = pair;
        const H = a.box.h;
        const margin = 0.035 * H;
        const extA = bodyExtent(a.source.pose);
        const extB = bodyExtent(b.source.pose);

        // escala da esquerda (px da montagem por px da foto); a da direita é sempre scale * k
        let scale = Math.min((H - 2 * margin) / (extA.bottom - extA.top), (H - 2 * margin) / ((extB.bottom - extB.top) * k));
        scale = Math.max(scale, coverScale(a), coverScale(b) / k);   // sem área vazia
        scale = Math.min(scale, config.maxUpscale, config.maxUpscale / k);
        const scales = [scale, scale * k];

        // Ponto de referência: meio dos pontos comuns. Os dois ficam na mesma altura (Y0) da montagem.
        const centers = pair.map((c) => (c.source.pose.anchors[topKey].y + c.source.pose.anchors[bottomKey].y) / 2);
        const tops = [scales[0] * (extA.top - centers[0]), scales[1] * (extB.top - centers[1])];
        const bottoms = [scales[0] * (extA.bottom - centers[0]), scales[1] * (extB.bottom - centers[1])];
        let y0 = H / 2 - (Math.min(...tops) + Math.max(...bottoms)) / 2;

        // Faixa de Y0 que cada foto aceita sem mostrar área vazia; se as faixas se cruzam, o alinhamento é exato.
        const ranges = pair.map((c, i) => {
            const { region } = c.source;
            const visible = H / scales[i];
            return [(centers[i] - (region.y + region.h - visible)) * scales[i], (centers[i] - region.y) * scales[i]];
        });
        const low = Math.max(ranges[0][0], ranges[1][0]);
        const high = Math.min(ranges[0][1], ranges[1][1]);
        if (low <= high) y0 = Math.max(low, Math.min(high, y0));

        pair.forEach((cell, i) => {
            cell.crop.w = cell.box.w / scales[i];
            cell.crop.y = centers[i] - y0 / scales[i];
            cell.crop.x = cell.source.pose.centerX - cell.crop.w / 2;
            clamp(cell);
        });
    }

    function frameAlone(cell) {
        const H = cell.box.h;
        const extent = bodyExtent(cell.source.pose);
        let scale = (H * 0.93) / (extent.bottom - extent.top);
        scale = Math.min(config.maxUpscale, Math.max(scale, coverScale(cell)));
        cell.crop.w = cell.box.w / scale;
        cell.crop.y = (extent.top + extent.bottom) / 2 - H / 2 / scale;
        cell.crop.x = cell.source.pose.centerX - cell.crop.w / 2;
        clamp(cell);
    }

    function coverScale(cell) {
        const { region } = cell.source;
        return Math.max(cell.box.w / region.w, cell.box.h / region.h);
    }

    function autoFrameAll() {
        const outcomes = [];
        for (let row = 0; row < cells.length; row += 2) outcomes.push(autoFrameRow(row));
        cells.forEach((cell) => (cell.auto = { ...cell.crop }));
        return outcomes;
    }

    // ------------------------------------------------------------------ detecção de pose

    async function loadImages() {
        await Promise.all(Object.entries(config.images).map(([slot, url]) => new Promise((resolve, reject) => {
            const image = new Image();
            image.onload = () => { images[slot] = image; resolve(); };
            image.onerror = reject;
            image.src = url;
        })));
    }

    async function detectPoses() {
        const { FilesetResolver, PoseLandmarker } = await import('@mediapipe/tasks-vision');
        const fileset = await FilesetResolver.forVisionTasks(WASM_URL);
        const landmarker = await PoseLandmarker.createFromOptions(fileset, {
            baseOptions: { modelAssetPath: MODEL_URL, delegate: 'CPU' },
            runningMode: 'IMAGE',
            numPoses: 1,
        });

        for (const cell of cells) {
            cell.source.pose = detectIn(landmarker, images[cell.source.slot], cell.source.region);
        }
        landmarker.close();
    }

    // Roda a detecção só na área útil da foto (metade, quando vieram as duas juntas) e devolve em px da foto.
    function detectIn(landmarker, image, region) {
        const scale = Math.min(1, 1024 / Math.max(region.w, region.h));
        const work = document.createElement('canvas');
        work.width = Math.round(region.w * scale);
        work.height = Math.round(region.h * scale);
        work.getContext('2d').drawImage(image, region.x, region.y, region.w, region.h, 0, 0, work.width, work.height);

        const result = landmarker.detect(work);
        const marks = result.landmarks?.[0];
        if (!marks) return null;

        const point = (i) => ({
            x: region.x + marks[i].x * region.w,
            y: region.y + marks[i].y * region.h,
            visible: (marks[i].visibility ?? 1) >= VISIBLE,
        });

        const anchors = {};
        ANCHORS.forEach(([key, indexes]) => {
            const seen = indexes.map(point).filter((p) => p.visible);
            if (seen.length) anchors[key] = { x: avg(seen.map((p) => p.x)), y: avg(seen.map((p) => p.y)) };
        });
        if (Object.keys(anchors).length < 2) return null;

        const feet = FEET.map(point).filter((p) => p.visible);
        const torso = [11, 12, 23, 24].map(point).filter((p) => p.visible);

        return {
            anchors,
            feetY: feet.length ? Math.max(...feet.map((p) => p.y)) : null,
            centerX: torso.length ? avg(torso.map((p) => p.x)) : avg(Object.values(anchors).map((p) => p.x)),
        };
    }

    // Do topo da cabeça até a sola do pé (ou até o ponto mais baixo que aparece).
    function bodyExtent(pose) {
        const { anchors } = pose;
        const ys = Object.values(anchors).map((p) => p.y);
        let top = Math.min(...ys);
        if (anchors.head && anchors.shoulders) top = anchors.head.y - 0.75 * (anchors.shoulders.y - anchors.head.y);
        else if (anchors.shoulders && anchors.hips) top = anchors.shoulders.y - 0.6 * (anchors.hips.y - anchors.shoulders.y);

        let bottom = Math.max(...ys);
        if (pose.feetY !== null) bottom = Math.max(bottom, pose.feetY);
        else if (anchors.ankles) bottom = anchors.ankles.y + 0.04 * (anchors.ankles.y - top);

        return { top, bottom };
    }

    // ------------------------------------------------------------------ controles

    function cellAt(event) {
        const rect = canvas.getBoundingClientRect();
        const x = (event.clientX - rect.left) * canvas.width / rect.width;
        const y = (event.clientY - rect.top) * canvas.height / rect.height;
        const index = cells.findIndex(({ box }) => x >= box.x && x < box.x + box.w && y >= box.y && y < box.y + box.h);
        return { index, x, y };
    }

    let drag = null;
    canvas.addEventListener('pointerdown', (event) => {
        const { index, x, y } = cellAt(event);
        if (index < 0) return;
        selected = index;
        drag = { x, y };
        canvas.setPointerCapture(event.pointerId);
        draw();
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!drag) return;
        const { x, y } = cellAt(event);
        const cell = cells[selected];
        const scale = cell.box.w / cell.crop.w;
        cell.crop.x -= (x - drag.x) / scale;
        cell.crop.y -= (y - drag.y) / scale;
        drag = { x, y };
        clamp(cell);
        draw();
    });
    ['pointerup', 'pointercancel'].forEach((type) => canvas.addEventListener(type, () => { drag = null; }));
    canvas.addEventListener('wheel', (event) => {
        const { index, x, y } = cellAt(event);
        if (index < 0) return;
        event.preventDefault();
        selected = index;
        const cell = cells[index];
        const factor = event.deltaY > 0 ? 1.06 : 1 / 1.06;
        zoomAround(cell, cell.crop.w * factor, (x - cell.box.x) / cell.box.w, (y - cell.box.y) / cell.box.h);
        draw();
    }, { passive: false });

    zoom.addEventListener('input', () => {
        const cell = cells[selected];
        const [minW, maxW] = cropWidthLimits(cell);
        zoomAround(cell, maxW * Math.pow(minW / maxW, zoom.value / 1000));
        draw();
    });

    root.querySelectorAll('[data-move]').forEach((button) => button.addEventListener('click', () => {
        const cell = cells[selected];
        const step = 0.02 * cell.crop.w;
        const [dx, dy] = { up: [0, 1], down: [0, -1], left: [1, 0], right: [-1, 0] }[button.dataset.move];
        cell.crop.x += dx * step;
        cell.crop.y += dy * step;
        clamp(cell);
        draw();
    }));

    root.querySelectorAll('[data-zoom-step]').forEach((button) => button.addEventListener('click', () => {
        const cell = cells[selected];
        zoomAround(cell, cell.crop.w * (button.dataset.zoomStep === 'in' ? 1 / 1.08 : 1.08));
        draw();
    }));

    root.querySelector('[data-reset-cell]').addEventListener('click', () => {
        const cell = cells[selected];
        Object.assign(cell.crop, cell.auto ?? coverCrop(cell));
        clamp(cell);
        draw();
    });

    root.querySelector('[data-reset-all]').addEventListener('click', () => {
        if (detected) autoFrameAll();
        else cells.forEach((cell) => Object.assign(cell.crop, coverCrop(cell)));
        draw();
    });

    // Trocar de lado (ex.: as fotos vieram na ordem errada): a foto vai com a pose; a linha é reenquadrada.
    root.querySelector('[data-swap-side]').addEventListener('click', () => {
        const row = selected - (selected % 2);
        [cells[row].source, cells[row + 1].source] = [cells[row + 1].source, cells[row].source];
        reframeRow(row);
        draw();
    });

    const swapRows = root.querySelector('[data-swap-rows]');
    if (swapRows) {
        swapRows.addEventListener('click', () => {
            [0, 1].forEach((i) => { [cells[i].source, cells[i + 2].source] = [cells[i + 2].source, cells[i].source]; });
            reframeRow(0);
            reframeRow(2);
            draw();
        });
    }

    function reframeRow(row) {
        autoFrameRow(row);
        [row, row + 1].forEach((i) => { cells[i].auto = { ...cells[i].crop }; });
    }

    guidesToggle.addEventListener('change', draw);

    // ------------------------------------------------------------------ início

    (async () => {
        try {
            await loadImages();
        } catch {
            status.textContent = 'Não consegui abrir as fotos. Recarregue a página.';
            return;
        }
        cells.forEach(clamp);
        draw();

        status.textContent = 'Procurando o corpo nas fotos…';
        try {
            await detectPoses();
            detected = true;
        } catch (error) {
            console.error(error);
            status.textContent = 'A detecção automática não carregou (sem internet?). O enquadramento está pelo centro: ajuste à mão se precisar.';
            return;
        }

        const savedByHand = config.composition.reviewed;
        const saved = cells.map((cell) => ({ ...cell.crop }));
        const outcomes = autoFrameAll();
        if (savedByHand) cells.forEach((cell, i) => Object.assign(cell.crop, saved[i]));   // mantém o que já foi aprovado

        const found = cells.filter((cell) => cell.source.pose).length;
        status.textContent = outcomes.every((o) => o === 'aligned')
            ? `Corpo encontrado nas ${cells.length} fotos: zoom e altura igualados.${savedByHand ? ' Mostrando o enquadramento salvo ("Restaurar tudo" volta ao automático).' : ''}`
            : `Corpo encontrado em ${found} de ${cells.length} fotos. ${found ? 'Onde não achei, enquadrei pelo centro: confira e ajuste.' : 'Enquadrei pelo centro: ajuste à mão.'}`;
        draw();
    })();
}

function avg(values) {
    return values.reduce((sum, v) => sum + v, 0) / values.length;
}

function round(value) {
    return Math.round(value * 100) / 100;
}
