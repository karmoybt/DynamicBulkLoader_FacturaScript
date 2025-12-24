// Traducciones pasadas por Twig
let map = {};                       // csvCol → modelField
let offset = 0;                     // filas ya enviadas
let total  = 0;                     // total de filas
let chunkSize = 100;                // tamaño de cada chunk
let file = null;                    // objeto File
let model = '';                     // modelo seleccionado
let controllerUrl = fs_url + 'DynamicBulkLoader/chunk';

// --- Inicialización ---
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-import');
    if (!form) return;

    form.addEventListener('submit', onFormSubmit);
    document.getElementById('btn-start').addEventListener('click', startChunkedUpload);
});

// --- Submit del form (lectura del CSV y apertura de modal) ---
function onFormSubmit(e) {
    e.preventDefault();
    file  = document.getElementById('csvfile').files[0];
    model = document.getElementById('model').value;
    if (!file || !model) return alert(trans_csv_required || 'Selecciona archivo y modelo');

    // Leemos solo la cabecera para generar el mapeo
    Papa.parse(file, {
        preview: 1,
        complete: res => {
            const csvHeader = res.data[0];
            const modelFields = fs_available_models[model]?.fields || [];
            buildMapModal(csvHeader, modelFields);
            $('#modal-map').modal('show');
        }
    });
}

// --- Construye el modal de mapeo (drag & drop simple) ---
function buildMapModal(csvHeader, modelFields) {
    const area = document.getElementById('map-area');
    area.innerHTML = '';

    const auto = ColumnMapper.map(csvHeader, modelFields); // sugerencias

    const tbl = document.createElement('table');
    tbl.className = 'table table-sm';
    tbl.innerHTML = `<thead><tr><th>CSV</th><th>→</th><th>Modelo</th></tr></thead><tbody></tbody>`;
    const tbody = tbl.querySelector('tbody');

    csvHeader.forEach(col => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><span class="badge badge-secondary">${col}</span></td>
            <td>→</td>
            <td>
                <select class="form-control form-control-sm map-select" data-csv="${col}">
                    <option value="">-- ignorar --</option>
                    ${modelFields.map(f => `<option value="${f}"${auto[col] === f ? ' selected' : ''}>${f}</option>`).join('')}
                </select>
            </td>`;
        tbody.appendChild(tr);
    });
    area.appendChild(tbl);
}

// --- Recoge el mapeo y comienza el chunk ---
function startChunkedUpload() {
    // Recoger mapeo
    map = {};
    document.querySelectorAll('.map-select').forEach(sel => {
        const csv = sel.dataset.csv;
        const fld = sel.value;
        if (fld) map[csv] = fld;
    });
    if (Object.keys(map).length === 0) return alert(trans_map_required || 'Mapea al menos una columna');

    $('#modal-map').modal('hide');
    document.getElementById('progress-bar').style.display = 'block';
    offset = 0;

    // Contar filas totales
    Papa.parse(file, {
        skipEmptyLines: true,
        complete: res => {
            total = res.data.length - 1; // restamos cabecera
            uploadNextChunk();
        }
    });
}

// --- Envío de chunk vía AJAX ---
function uploadNextChunk() {
    if (offset >= total) {
        document.getElementById('progress').style.width = '100%';
        document.getElementById('progress').textContent = '100 %';
        alert(trans_import_finished || 'Importación finalizada');
        location.reload(); // recargar para ver errores
        return;
    }

    const form = new FormData();
    form.append('chunk', file);
    form.append('model', model);
    form.append('map', JSON.stringify(map));
    form.append('offset', offset);

    fetch(controllerUrl, { method: 'POST', body: form })
        .then(r => r.json())
        .then(d => {
            if (!d.ok && d.errors) console.error(d.errors);
            offset = d.done;
            const pct = Math.min(100, Math.round((offset / total) * 100));
            const bar = document.getElementById('progress');
            bar.style.width = pct + '%';
            bar.textContent = pct + ' %';
            uploadNextChunk(); // siguiente trozo
        })
        .catch(err => {
            console.error(err);
            alert('Error en chunk: ' + err);
        });
}

// --- Utilidades ---
const trans_csv_required   = typeof trans_csv_required !== 'undefined' ? trans_csv_required : 'Selecciona archivo y modelo';
const trans_map_required   = typeof trans_map_required !== 'undefined' ? trans_map_required : 'Mapea al menos una columna';
const trans_import_finished= typeof trans_import_finished !== 'undefined' ? trans_import_finished : 'Importación finalizada';