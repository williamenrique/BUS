document.addEventListener('DOMContentLoaded', () => {
    const INST = window.SITGO_INST || 1;
    const API  = (window.SITGO_BASE || '/') + 'flota/escaneo/i/' + INST;
    const BASE = (window.SITGO_BASE || '/');
    const $ = id => document.getElementById(id);

    let dt = null;
    let ssFlota = null;   // SearchSelect de la flota

    /* ============================================ */
    /* HELPERS                                      */
    /* ============================================ */
    async function fetchJSON(url, opts = {}) {
        try {
            const r = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                ...opts
            });
            const ct = r.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                return { ok: false, message: `Error ${r.status}` };
            }
            return await r.json();
        } catch {
            return { ok: false, message: 'Error de conexión' };
        }
    }

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            try { window.lucide.createIcons(); } catch(e) { console.error(e); }
        }
    }

    function toast(msg, type = 'success') {
        let c = document.querySelector('.toast-container');
        if (!c) { c = document.createElement('div'); c.className = 'toast-container'; document.body.appendChild(c); }
        const t = document.createElement('div');
        t.className = `toast ${type}`;
        t.textContent = msg;
        c.appendChild(t);
        setTimeout(() => t.remove(), 3500);
    }

    function esc(s) {
        if (s == null) return '';
        return String(s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function fmtFecha(f) {
        if (!f) return '—';
        try {
            const d = new Date(f.replace(' ', 'T'));
            if (!isNaN(d.getTime())) {
                return d.toLocaleDateString('es-VE') + ' ' + d.toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit' });
            }
            return f;
        } catch { return f; }
    }

    /* ============================================ */
    /* RENDER ROW                                   */
    /* ============================================ */
    function renderRow(r) {
        const diagnostico = r.diagnostico || '';
        const diagnosticoCorto = diagnostico.length > 80 ? diagnostico.substring(0, 80) + '...' : diagnostico;
        
        // Nombre de persona y nick
        const nombrePersona = r.usuario_nombre || 'Sistema';
        const nick = r.usuario_nick || '';
        const nombreCorto = nombrePersona.length > 22 ? nombrePersona.substring(0, 22) + '…' : nombrePersona;

        return `
            <tr>
                <td>
                    <strong>${esc(r.id_unidad || '—')}</strong>
                </td>
                <td><code style="font-size:.72rem;">${esc(r.vim_unidad || '—')}</code></td>
                <td title="${esc(diagnostico)}">${esc(diagnosticoCorto)}</td>
                <td class="text-center">${esc(fmtFecha(r.fecha_escaneo))}</td>
                <td style="line-height:1.3;">
                    <div style="font-size:.75rem; font-weight:500;">${esc(nombreCorto)}</div>
                    ${nick ? `<div style="font-size:.6rem; font-weight:700; color:#64748b;">@${esc(nick)}</div>` : ''}
                </td>
                <td class="text-right">
                    <div class="actions">
                        <button class="action-btn edit" data-action="editar" data-id="${r.id_escaneo}" title="Editar">
                            <i data-lucide="pencil" class="w-4 h-4"></i>
                        </button>
                        <button class="action-btn delete" data-action="eliminar" data-id="${r.id_escaneo}" data-unidad="${esc(r.id_unidad)}" title="Eliminar">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    /* ============================================ */
    /* INIT                                         */
    /* ============================================ */
    (async () => {
        try {
            // SearchSelect de flota
            ssFlota = new SearchSelect({
                wrapperId: 'wrapFlota',
                hiddenInputId: 'id_flota',
                placeholder: 'Seleccione unidad...',
                noResultsText: 'Sin unidades',
                onChange: () => {}
            });

            ssFiltroFlota = new SearchSelect({
                wrapperId: 'wrapFiltroFlota',
                hiddenInputId: 'filtroFlota',
                placeholder: 'Todas las unidades',
                noResultsText: 'Sin unidades',
                onChange: () => dt?.changePage(1) || dt?.reload()
            });

            await cargarCombos();

            dt = new DataTable({
                tbodyId: 'tbodyEscaneo',
                endpoint: API + '/listar',
                columns: ['ID Unidad', 'VIN', 'Diagnóstico', 'Fecha', 'Usuario', 'Acciones'],
                renderRow: renderRow,
                searchInputId: 'filtroBuscar',
                limitSelectorId: 'filtroLimit',
                paginationId: 'paginationEscaneo',
                totalId: 'totalEscaneo',
                startId: 'startEscaneo',
                endId: 'endEscaneo',
                noDataMessage: 'No hay escaneos registrados',
                getExtraParams: () => ({
                    id_flota: ssFiltroFlota ? ssFiltroFlota.getValue() : '',
                    desde:    $('filtroDesde')?.value || '',
                    hasta:    $('filtroHasta')?.value || '',
                }),
                onDataLoaded: () => {
                    bindTableActions();
                    refreshIcons();
                }
            });

            bindEvents();
            refreshIcons();
        } catch (e) {
            console.error(e);
            toast('Error al inicializar: ' + e.message, 'error');
        }
    })();

    /* ============================================ */
    /* COMBOS (flotas)                              */
    /* ============================================ */
    async function cargarCombos() {
        const d = await fetchJSON(API + '/todas');
        if (!d.ok) return;

        const opciones = (d.data || []).map(u => ({
            value: u.id_flota,
            label: `${u.id_unidad}${u.vim_unidad ? ' · ' + u.vim_unidad : ''}`,
            search: `${u.id_unidad || ''} ${u.vim_unidad || ''} ${u.marca_unidad || ''} ${u.modelo_unidad || ''}`.toLowerCase(),
            data: u
        }));

        ssFlota.setOptions(opciones);
        ssFiltroFlota.setOptions(opciones);
    }

    /* ============================================ */
    /* EVENTOS                                      */
    /* ============================================ */
    function bindEvents() {
        ['filtroDesde', 'filtroHasta'].forEach(id => {
            $(id)?.addEventListener('change', () => dt?.changePage(1) || dt?.reload());
        });

        $('btnLimpiar')?.addEventListener('click', () => {
            if ($('filtroBuscar'))  $('filtroBuscar').value  = '';
            if ($('filtroDesde'))   $('filtroDesde').value   = '';
            if ($('filtroHasta'))   $('filtroHasta').value   = '';
            ssFiltroFlota?.clear();
            dt?.changePage(1) || dt?.reload();
        });

        $('btnNuevo')?.addEventListener('click', abrirCrear);
        $('btnCancelar')?.addEventListener('click', cerrarFormulario);
        $('toggleForm')?.addEventListener('click', () => toggleSeccion('seccionForm', 'btnToggleForm'));
        $('btnToggleForm')?.addEventListener('click', (e) => { e.stopPropagation(); toggleSeccion('seccionForm', 'btnToggleForm'); });

        $('formEscaneo')?.addEventListener('submit', guardar);

        $('btnGenerarPdfEscaneo')?.addEventListener('click', generarPdfEscaneo);

        document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarFormulario(); });
    }

    function toggleSeccion(idSeccion, idBtn){
        const s = $(idSeccion);
        s.classList.toggle('collapsed');
        const t = $(idBtn);
        if (t) t.style.transform = s.classList.contains('collapsed') ? 'rotate(0deg)' : 'rotate(180deg)';
    }
    function abrirSeccion(idSeccion, idBtn){
        $(idSeccion).classList.remove('collapsed');
        const t = $(idBtn);
        if (t) t.style.transform = 'rotate(180deg)';
    }
    function cerrarSeccion(idSeccion, idBtn){
        $(idSeccion).classList.add('collapsed');
        const t = $(idBtn);
        if (t) t.style.transform = 'rotate(0deg)';
    }

    function abrirCrear(){
        const f = $('formEscaneo');
        if (f) f.reset();
        const idEscaneo = $('id_escaneo');
        if (idEscaneo) idEscaneo.value = '';
        ssFlota?.clear();

        // Establecer fecha actual por defecto
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        const fechaEl = $('fecha_escaneo');
        if (fechaEl) fechaEl.value = now.toISOString().slice(0, 16);

        const titleEl = $('formSectionTitle');
        if (titleEl) titleEl.textContent = 'Nuevo Escaneo';
        
        const subtitleEl = $('formSectionSubtitle');
        if (subtitleEl) subtitleEl.textContent = 'Registra el diagnóstico del escaneo de motor';
        
        const iconWrap = $('formSectionIconWrap');
        if (iconWrap) iconWrap.innerHTML = '<i data-lucide="cpu" class="w-5 h-5"></i>';
        if (window.lucide) lucide.createIcons();

        const btnNuevoTextEl = $('btnNuevoText');
        if (btnNuevoTextEl) btnNuevoTextEl.textContent = 'Nuevo Escaneo';
        
        const btnGuardar = $('btnGuardar');
        if (btnGuardar) {
            const btnText = btnGuardar.querySelector('.btn-text');
            if (btnText) btnText.textContent = 'Guardar';
        }

        limpiarErrores();
        abrirSeccion('seccionForm', 'btnToggleForm');
        const seccionForm = $('seccionForm');
        if (seccionForm) seccionForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        setTimeout(() => ssFlota?.focus(), 300);
    }

    async function abrirEditar(id){
        try{
            const d = await fetchJSON(API + '/obtener/' + id);
            if (!d.ok) throw new Error(d.message);
            const e = d.data;

            const idEscaneo = $('id_escaneo');
            if (idEscaneo) idEscaneo.value = e.id_escaneo;
            ssFlota?.setValue(e.id_flota);
            
            const fechaEl = $('fecha_escaneo');
            if (fechaEl) fechaEl.value = e.fecha_escaneo ? e.fecha_escaneo.replace(' ', 'T').slice(0, 16) : '';
            
            const diagnosticoEl = $('diagnostico');
            if (diagnosticoEl) diagnosticoEl.value = e.diagnostico || '';

            const titleEl = $('formSectionTitle');
            if (titleEl) titleEl.textContent = 'Editar Escaneo';
            
            const subtitleEl = $('formSectionSubtitle');
            if (subtitleEl) subtitleEl.textContent = `Editando escaneo de "${e.id_unidad}"`;
            
            const iconWrap = $('formSectionIconWrap');
            if (iconWrap) iconWrap.innerHTML = '<i data-lucide="pencil" class="w-5 h-5"></i>';
            if (window.lucide) lucide.createIcons();

            const btnNuevoTextEl = $('btnNuevoText');
            if (btnNuevoTextEl) btnNuevoTextEl.textContent = 'Cancelar edición';
            
            const btnGuardar = $('btnGuardar');
            if (btnGuardar) {
                const btnText = btnGuardar.querySelector('.btn-text');
                if (btnText) btnText.textContent = 'Actualizar';
            }

            limpiarErrores();
            abrirSeccion('seccionForm', 'btnToggleForm');
            const seccionForm = $('seccionForm');
            if (seccionForm) seccionForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (e){
            toast('Error al cargar: ' + e.message, 'error');
        }
    }

    function bindTableActions(){
        const tbody = $('tbodyEscaneo');
        if (!tbody || tbody._bound) return;
        tbody._bound = true;

        tbody.addEventListener('click', e => {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const { action, id, unidad } = btn.dataset;
            if (action === 'editar') abrirEditar(id);
            if (action === 'eliminar') eliminarEscaneo(id, unidad);
        });
    }

    async function guardar(e){
        e.preventDefault();
        limpiarErrores();

        const form = $('formEscaneo');
        const id = $('id_escaneo').value;
        const payload = Object.fromEntries(new FormData(form).entries());

        const btn = $('btnGuardar');
        btn.disabled = true;
        const btnText = btn.querySelector('.btn-text');
        const original = btnText.textContent;
        btnText.textContent = id ? 'Actualizando...' : 'Guardando...';

        try{
            const url = id ? `${API}/actualizar/${id}` : `${API}/guardar`;
            const d = await fetchJSON(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            if (!d.ok){
                if (d.errors){
                    Object.entries(d.errors).forEach(([f, m]) => {
                        const errSpan = form.querySelector(`[data-error="${f}"]`);
                        const input = form.querySelector(`[name="${f}"]`);
                        if (errSpan) errSpan.textContent = m;
                        if (input) input.classList.add('error');
                    });
                } else {
                    toast(d.message || 'Error al guardar', 'error');
                }
                return;
            }

            toast(d.message, 'success');
            form.reset();
            $('id_escaneo').value = '';
            cerrarFormulario();
            dt?.refresh();
        } catch (err){
            console.error(err);
            toast('Error de conexión', 'error');
        } finally{
            btn.disabled = false;
            btnText.textContent = original;
        }
    }

    function cerrarFormulario(){
        const form = $('formEscaneo');
        if (form) form.reset();
        const idEscaneo = $('id_escaneo');
        if (idEscaneo) idEscaneo.value = '';
        ssFlota?.clear();
        limpiarErrores();

        const titleEl = $('formSectionTitle');
        if (titleEl) titleEl.textContent = 'Nuevo Escaneo';
        
        const subtitleEl = $('formSectionSubtitle');
        if (subtitleEl) subtitleEl.textContent = 'Registra el diagnóstico del escaneo de motor';
        
        const iconWrap = $('formSectionIconWrap');
        if (iconWrap) iconWrap.innerHTML = '<i data-lucide="cpu" class="w-5 h-5"></i>';
        if (window.lucide) lucide.createIcons();

        const btnNuevoTextEl = $('btnNuevoText');
        if (btnNuevoTextEl) btnNuevoTextEl.textContent = 'Nuevo Escaneo';
        
        const btnGuardar = $('btnGuardar');
        if (btnGuardar) {
            const btnText = btnGuardar.querySelector('.btn-text');
            if (btnText) btnText.textContent = 'Guardar';
        }
        
        cerrarSeccion('seccionForm', 'btnToggleForm');
    }

    async function eliminarEscaneo(id, unidad){
        const ok = await sitgoConfirm({
            title: 'Eliminar escaneo',
            message: `¿Eliminar el escaneo de la unidad "${unidad}"? Esta acción no se puede deshacer.`,
            okText: 'Sí, eliminar',
            cancelText: 'Cancelar',
            type: 'danger',
            icon: 'trash-2',
        });
        if (!ok) return;

        try {
            const d = await fetchJSON(`${API}/eliminar/${id}`, { method: 'POST' });
            if (!d.ok) { toast(d.message || 'Error al eliminar', 'error'); return; }
            toast(d.message, 'success');
            dt?.refresh();
        } catch (e) {
            console.error(e);
            toast('Error de conexión', 'error');
        }
    }

    function limpiarErrores(){
        const form = $('formEscaneo');
        form.querySelectorAll('.error').forEach(el => el.textContent = '');
        form.querySelectorAll('input.error, select.error, textarea.error')
            .forEach(el => el.classList.remove('error'));
    }

    /* ============================================ */
    /* GENERAR PDF                                  */
    /* ============================================ */
    async function generarPdfEscaneo(){
        const btn = $('btnGenerarPdfEscaneo');
        btn.disabled = true;

        try {
            const params = new URLSearchParams({
                id_flota: ssFiltroFlota ? ssFiltroFlota.getValue() : '',
                desde:    $('filtroDesde')?.value || '',
                hasta:    $('filtroHasta')?.value || '',
                q:        $('filtroBuscar')?.value || '',
                limit:    9999,
                offset:   0,
            });

            const r = await fetch(`${API}/listar?${params}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const d = await r.json();

            if (!d.ok) {
                toast(d.message || 'Error al cargar los escaneos.', 'error');
                return;
            }

            const items = d.data || [];

            if (!items.length) {
                toast('No hay escaneos para generar el PDF.', 'error');
                return;
            }

            await SITGO_PDF.generar(
                'flota_escaneo',
                {
                    items: items,
                    filtro: {
                                    unidad: ssFiltroFlota ? ssFiltroFlota.getSelectedLabel() : 'Todas',
                                    desde: $('filtroDesde')?.value || '',
                                    hasta: $('filtroHasta')?.value || '',
                    }
                },
                `escaneo_unidades_${new Date().toISOString().slice(0,10)}.pdf`,
                {
                    titulo_documento: 'REPORTE DE ESCANEOS DE UNIDADES',
                    doc_color: '#0f172a',
                }
            );
        } catch (e) {
            console.error(e);
            toast('Error de conexión al generar el PDF.', 'error');
        } finally {
            btn.disabled = false;
        }
    }
});