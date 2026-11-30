<?php
// Nombre del archivo: failed_searches.php
// Autor: Arturo Enriquez Betancourt con Krillin
// Fecha y Hora: 2026-11-30 17:10:00 CST
// Versión: 1.0 (Creación: Reporte detallado de Búsquedas Fallidas y Códigos UPC con expediente de investigación IA Gemini Grounding)
// Descripción: Interfaz administrativa de Business Intelligence para auditar términos y códigos de barras buscados por los usuarios y no encontrados. Permite inspeccionar la investigación de Gemini Grounding (prosa, JSON, queries y fuentes web) y gestionar su estado (pending, resolved, ignored).

require_once __DIR__ . '/includes/auth_protect.php';

$pageTitle = 'Búsquedas Fallidas (IA) | Portal de Héroes Caloritrack';
$bodyClass = 'bg-wellness min-h-screen flex font-sans text-gray-800 antialiased overflow-hidden relative';

ob_start();
?>
    .submenu { transition: max-height 0.3s ease-in-out, opacity 0.3s ease-in-out; max-height: 0; opacity: 0; overflow: hidden; }
    .submenu.open { max-height: 280px; opacity: 1; }
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
<?php
$extraHead = ob_get_clean();

ob_start();
?>
    <script>
        let currentPage = 1;
        let totalPages = 1;
        let currentStatusFilter = 'pending';
        let currentFailedRows = [];

        function toggleSubmenu(submenuId, iconId) {
            const submenu = document.getElementById(submenuId);
            const icon = document.getElementById(iconId);
            if (!submenu || !icon) return;
            if (submenu.classList.contains('open')) {
                submenu.classList.remove('open');
                icon.classList.remove('rotate-180');
            } else {
                submenu.classList.add('open');
                icon.classList.add('rotate-180');
            }
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('globalToast');
            const toastIcon = document.getElementById('toastIcon');
            const toastText = document.getElementById('toastText');
            
            toast.classList.remove('translate-y-full', 'opacity-0', 'bg-green-500', 'bg-red-500', 'bg-orange-500');
            if (type === 'success') {
                toast.classList.add('bg-green-500');
                toastIcon.className = 'ph ph-check-circle text-white text-xl mr-2';
            } else if (type === 'warning') {
                toast.classList.add('bg-orange-500');
                toastIcon.className = 'ph ph-warning text-white text-xl mr-2';
            } else {
                toast.classList.add('bg-red-500');
                toastIcon.className = 'ph ph-x-circle text-white text-xl mr-2';
            }
            
            toastText.textContent = message;
            toast.classList.remove('hidden');
            setTimeout(() => { toast.classList.add('translate-y-full', 'opacity-0'); }, 3500);
        }

        function formatDateTime(dateStr) {
            if (!dateStr) return '<span class="text-gray-400">N/A</span>';
            const d = new Date(dateStr);
            if (isNaN(d)) return escapeHtml(dateStr);
            return d.toLocaleDateString('es-MX', { year: 'numeric', month: 'short', day: 'numeric' }) +
                   ' <span class="text-[10px] text-gray-400 block">' +
                   d.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' }) + '</span>';
        }

        function setStatusFilter(status) {
            currentStatusFilter = status;
            document.querySelectorAll('.status-filter-btn').forEach(btn => {
                btn.classList.remove('bg-gray-900', 'text-white', 'dark:bg-white', 'dark:text-gray-900', 'shadow-md');
                btn.classList.add('bg-white/70', 'dark:bg-darkbase-900/70', 'text-gray-600', 'dark:text-gray-300');
            });
            const activeBtn = document.getElementById('btn-filter-' + (status || 'all'));
            if (activeBtn) {
                activeBtn.classList.remove('bg-white/70', 'dark:bg-darkbase-900/70', 'text-gray-600', 'dark:text-gray-300');
                activeBtn.classList.add('bg-gray-900', 'text-white', 'dark:bg-white', 'dark:text-gray-900', 'shadow-md');
            }
            loadFailedSearches(1);
        }

        async function loadFailedSearches(page = 1) {
            const tbody = document.getElementById('failedTableBody');
            const loader = document.getElementById('tableLoader');
            const tableCont = document.getElementById('tableContainer');
            const searchVal = document.getElementById('searchInput').value.trim();

            loader.classList.remove('hidden');
            tableCont.classList.add('hidden');

            try {
                const url = `ajax_alimentos.php?action=failed_searches&page=${page}&limit=50&status=${encodeURIComponent(currentStatusFilter)}&search=${encodeURIComponent(searchVal)}`;
                const res = await fetch(url);
                const json = await res.json();

                if (json.success && json.data) {
                    const rows = json.data.data || [];
                    const pag = json.data.paginacion;
                    currentFailedRows = rows;

                    if (pag) {
                        currentPage = pag.pagina_actual || 1;
                        totalPages = Math.max(1, pag.paginas_totales || 1);
                        document.getElementById('pageIndicator').innerText = `Página ${currentPage} de ${totalPages}`;
                        document.getElementById('prevBtn').disabled = (currentPage === 1);
                        document.getElementById('nextBtn').disabled = (currentPage >= totalPages);
                        document.getElementById('totalCounter').innerText = (pag.total_registros ?? rows.length).toLocaleString();
                    } else {
                        document.getElementById('totalCounter').innerText = rows.length.toLocaleString();
                    }

                    // Calcular KPIs de la vista actual
                    const upcCount = rows.filter(r => r.is_upc).length;
                    const textCount = rows.length - upcCount;
                    const withAiCount = rows.filter(r => r.ultimo_diagnostico_ia !== null).length;

                    document.getElementById('kpi-upcs').innerText = upcCount.toLocaleString();
                    document.getElementById('kpi-texts').innerText = textCount.toLocaleString();
                    document.getElementById('kpi-ai-diag').innerText = withAiCount.toLocaleString();

                    let html = '';
                    if (rows.length === 0) {
                        html = `
                            <tr>
                                <td colspan="6" class="text-center py-14 text-gray-500 font-medium">
                                    <i class="ph ph-check-circle text-4xl text-calori-500 block mb-2"></i>
                                    No hay búsquedas fallidas en esta categoría.
                                </td>
                            </tr>
                        `;
                    } else {
                        rows.forEach((item, index) => {
                            const termSafe = escapeHtml(item.search_term || '');
                            const attempts = parseInt(item.attempt_count, 10) || 1;
                            const status = String(item.status || 'pending').toLowerCase();

                            const typeBadge = item.is_upc
                                ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 text-[10px] font-bold uppercase"><i class="ph ph-barcode text-xs"></i> UPC</span>`
                                : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-[10px] font-bold uppercase"><i class="ph ph-text-aa text-xs"></i> Texto</span>`;

                            let statusBadge = '';
                            if (status === 'resolved') {
                                statusBadge = `<span class="px-2.5 py-1 rounded-lg bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 text-xs font-bold">Resuelto</span>`;
                            } else if (status === 'ignored') {
                                statusBadge = `<span class="px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 text-xs font-bold">Ignorado</span>`;
                            } else {
                                statusBadge = `<span class="px-2.5 py-1 rounded-lg bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 text-xs font-bold">Pendiente</span>`;
                            }

                            const diag = item.ultimo_diagnostico_ia;
                            let aiCellHtml = `<span class="text-xs text-gray-400 italic">Sin log de Grounding</span>`;
                            if (diag) {
                                const modelSafe = escapeHtml(diag.model_used || 'Gemini');
                                const latency = parseInt(diag.latency_ms, 10) || 0;
                                const urlsCount = Array.isArray(diag.urls_consultadas) ? diag.urls_consultadas.length : 0;
                                const hasError = Boolean(diag.error_message);

                                aiCellHtml = `
                                    <div class="flex items-center gap-2">
                                        <button type="button" onclick="openAiDiagnosticModal(${index})" class="px-3 py-1.5 rounded-xl bg-calori-50 dark:bg-calori-900/30 text-calori-700 dark:text-calori-400 hover:bg-calori-100 border border-calori-200 dark:border-calori-800 text-xs font-bold flex items-center gap-1.5 transition-all">
                                            <i class="ph-fill ph-sparkle"></i> Ver Investigación IA
                                        </button>
                                        <div class="text-[10px] text-gray-400 font-mono leading-tight">
                                            <div>${modelSafe}</div>
                                            <div>${latency}ms • ${urlsCount} fuentes ${hasError ? '• <span class="text-red-500 font-bold">Error</span>' : ''}</div>
                                        </div>
                                    </div>
                                `;
                            }

                            html += `
                                <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2.5">
                                            ${typeBadge}
                                            <span class="text-sm font-bold text-gray-900 dark:text-white ${item.is_upc ? 'font-mono' : ''}">${termSafe}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <span class="px-3 py-1 rounded-xl font-black text-xs ${attempts >= 5 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200'}">
                                            ${attempts.toLocaleString()}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-300">
                                        ${formatDateTime(item.last_attempt_date)}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        ${aiCellHtml}
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap text-center">
                                        ${statusBadge}
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            ${status !== 'resolved' ? `
                                                <button type="button" onclick="changeSearchStatus(${index}, 'resolved')" class="p-2 bg-green-50 dark:bg-green-900/20 text-green-600 dark:text-green-400 hover:bg-green-100 rounded-lg transition-colors" title="Marcar como Resuelto">
                                                    <i class="ph ph-check-circle text-lg"></i>
                                                </button>
                                            ` : ''}
                                            ${status !== 'ignored' ? `
                                                <button type="button" onclick="changeSearchStatus(${index}, 'ignored')" class="p-2 bg-gray-100 dark:bg-gray-800 text-gray-500 hover:bg-gray-200 rounded-lg transition-colors" title="Ignorar Término">
                                                    <i class="ph ph-eye-slash text-lg"></i>
                                                </button>
                                            ` : ''}
                                            ${status !== 'pending' ? `
                                                <button type="button" onclick="changeSearchStatus(${index}, 'pending')" class="p-2 bg-orange-50 dark:bg-orange-900/20 text-orange-600 hover:bg-orange-100 rounded-lg transition-colors" title="Reabrir como Pendiente">
                                                    <i class="ph ph-arrow-counter-clockwise text-lg"></i>
                                                </button>
                                            ` : ''}
                                            <a href="alimentos_catalog.php" class="p-2 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 hover:bg-blue-100 rounded-lg transition-colors" title="Ir al Catálogo Maestro para darlo de alta">
                                                <i class="ph ph-plus-circle text-lg"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }

                    tbody.innerHTML = html;
                } else {
                    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-red-500">No se pudo cargar el reporte de búsquedas fallidas.</td></tr>`;
                }
            } catch (error) {
                console.error(error);
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-red-500">Error de conexión con Hermes.</td></tr>`;
            } finally {
                loader.classList.add('hidden');
                tableCont.classList.remove('hidden');
            }
        }

        async function changeSearchStatus(index, newStatus) {
            const item = currentFailedRows[index];
            if (!item || !item.search_term) return;

            try {
                const res = await fetch('ajax_alimentos.php?action=update_failed_status', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        search_term: item.search_term,
                        status: newStatus
                    })
                });
                const json = await res.json();

                if (json.success) {
                    showToast(`Estado actualizado a '${newStatus}'.`, 'success');
                    loadFailedSearches(currentPage);
                } else {
                    showToast(json.data?.error || 'No se pudo actualizar el estado.', 'error');
                }
            } catch (e) {
                showToast('Error de red al actualizar el estado.', 'error');
            }
        }

        function openAiDiagnosticModal(index) {
            const item = currentFailedRows[index];
            if (!item || !item.ultimo_diagnostico_ia) return;

            const diag = item.ultimo_diagnostico_ia;
            document.getElementById('diagTermTitle').innerText = item.search_term || '';
            document.getElementById('diagMetaInfo').innerText = `Modelo: ${diag.model_used || 'N/A'} • Config: ${diag.config_key || 'N/A'} • Latencia: ${diag.latency_ms || 0} ms`;

            const errBox = document.getElementById('diagErrorBox');
            if (diag.error_message) {
                errBox.classList.remove('hidden');
                document.getElementById('diagErrorText').innerText = diag.error_message;
            } else {
                errBox.classList.add('hidden');
            }

            document.getElementById('diagProseText').innerText = diag.explicacion_ia || 'El modelo no devolvió prosa en el Paso 1.';
            document.getElementById('diagJsonPre').innerText = diag.json_estructurado
                ? JSON.stringify(diag.json_estructurado, null, 2)
                : 'Sin JSON estructurado.';

            // Queries Google
            const queriesContainer = document.getElementById('diagQueriesList');
            const queries = Array.isArray(diag.queries_google) ? diag.queries_google : [];
            if (queries.length === 0) {
                queriesContainer.innerHTML = `<span class="text-xs text-gray-400">Sin consultas registradas.</span>`;
            } else {
                queriesContainer.innerHTML = queries.map(q => `
                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-mono">
                        <i class="ph ph-magnifying-glass mr-1"></i>${escapeHtml(q)}
                    </span>
                `).join('');
            }

            // URLs Consultadas
            const urlsContainer = document.getElementById('diagUrlsList');
            const urls = Array.isArray(diag.urls_consultadas) ? diag.urls_consultadas : [];
            if (urls.length === 0) {
                urlsContainer.innerHTML = `<p class="text-xs text-gray-400">No se registraron fuentes web externas.</p>`;
            } else {
                urlsContainer.innerHTML = urls.map(u => {
                    const titleSafe = escapeHtml(u.title || u.uri || 'Fuente Web');
                    const rawUri = String(u.uri || '').trim();
                    const isSafeUrl = rawUri.startsWith('https://') || rawUri.startsWith('http://');
                    if (!isSafeUrl) {
                        return `<div class="text-xs text-gray-500 truncate">${titleSafe}</div>`;
                    }
                    return `
                        <a href="${escapeHtml(rawUri)}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/70 hover:bg-calori-50 dark:hover:bg-calori-900/20 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 transition-colors">
                            <span class="truncate pr-3"><i class="ph ph-globe mr-1.5 text-calori-600"></i>${titleSafe}</span>
                            <i class="ph ph-arrow-square-out text-gray-400 shrink-0"></i>
                        </a>
                    `;
                }).join('');
            }

            document.getElementById('aiDiagnosticModal').classList.remove('hidden');
        }

        function closeAiDiagnosticModal() {
            document.getElementById('aiDiagnosticModal').classList.add('hidden');
        }

        function searchAction(e) {
            if (e.key === 'Enter') loadFailedSearches(1);
        }

        function changePage(delta) {
            const newP = currentPage + delta;
            if (newP >= 1 && newP <= totalPages) loadFailedSearches(newP);
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadFailedSearches(1);
        });
    </script>
<?php
$extraScripts = ob_get_clean();

require_once __DIR__ . '/includes/header.php';
?>

    <div class="absolute top-[-10%] left-[20%] w-96 h-96 bg-green-200 rounded-full mix-blend-multiply filter blur-3xl opacity-40 animate-pulse pointer-events-none"></div>
    <div class="absolute bottom-[-10%] right-[10%] w-[500px] h-[500px] bg-blue-200 rounded-full mix-blend-multiply filter blur-3xl opacity-40 animate-pulse pointer-events-none" style="animation-delay: 2s;"></div>

    <div id="globalToast" class="fixed top-8 left-1/2 transform -translate-x-1/2 z-[200] hidden items-center px-6 py-3 rounded-2xl shadow-2xl transition-all duration-300 translate-y-full opacity-0">
        <i id="toastIcon" class=""></i>
        <span id="toastText" class="text-white font-bold text-sm tracking-wide"></span>
    </div>

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden z-10 relative">
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-8 flex flex-col">
            
            <!-- Encabezado -->
            <div class="mb-6 flex flex-col lg:flex-row lg:items-end justify-between gap-4 shrink-0">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Búsquedas No Encontradas</h1>
                        <span class="px-2.5 py-1 bg-orange-100 dark:bg-orange-900/40 text-orange-700 dark:text-orange-400 text-xs font-bold rounded-lg uppercase">BI & Gemini Grounding</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 mt-1">Alimentos y códigos de barras (UPC) solicitados por los usuarios que no arrojaron coincidencia verificable.</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative w-64">
                        <i class="ph ph-magnifying-glass absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-lg"></i>
                        <input type="text" id="searchInput" onkeydown="searchAction(event)" placeholder="Buscar término o UPC..." class="w-full bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-700 rounded-xl py-2 pl-10 pr-4 text-sm focus:outline-none focus:ring-2 focus:ring-calori-500 transition-all dark:text-white shadow-sm">
                    </div>
                    <button onclick="loadFailedSearches(1)" class="p-2.5 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors shadow-sm" title="Refrescar">
                        <i class="ph ph-arrows-clockwise font-bold"></i>
                    </button>
                    <a href="alimentos_catalog.php" class="flex items-center gap-2 px-4 py-2.5 bg-calori-600 text-white rounded-xl text-sm font-bold hover:bg-calori-700 transition-all shadow-lg shadow-calori-600/20">
                        <i class="ph ph-plus-circle text-lg"></i> Ir al Catálogo Maestro
                    </a>
                </div>
            </div>

            <!-- Filtros de Estado y Mini KPIs -->
            <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4 shrink-0">
                <div class="flex flex-wrap items-center gap-2">
                    <button id="btn-filter-pending" onclick="setStatusFilter('pending')" class="status-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-gray-900 text-white dark:bg-white dark:text-gray-900 shadow-md">
                        Pendientes
                    </button>
                    <button id="btn-filter-resolved" onclick="setStatusFilter('resolved')" class="status-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300">
                        Resueltos
                    </button>
                    <button id="btn-filter-ignored" onclick="setStatusFilter('ignored')" class="status-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300">
                        Ignorados
                    </button>
                    <button id="btn-filter-all" onclick="setStatusFilter('')" class="status-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300">
                        Todos
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <div class="px-3.5 py-2 rounded-xl bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-800 font-bold text-gray-500">
                        Total Registros: <span id="totalCounter" class="text-gray-900 dark:text-white font-black ml-1">--</span>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-800 font-bold text-gray-500">
                        Códigos UPC: <span id="kpi-upcs" class="text-purple-600 dark:text-purple-400 font-black ml-1">--</span>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-800 font-bold text-gray-500">
                        Texto Libre: <span id="kpi-texts" class="text-blue-600 dark:text-blue-400 font-black ml-1">--</span>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-800 font-bold text-gray-500">
                        Con Diagnóstico IA: <span id="kpi-ai-diag" class="text-calori-600 dark:text-calori-400 font-black ml-1">--</span>
                    </div>
                </div>
            </div>

            <!-- Loader -->
            <div id="tableLoader" class="flex-1 flex flex-col items-center justify-center">
                <i class="ph ph-spinner animate-spin text-4xl text-calori-500 mb-4"></i>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium">Consultando bitácora de búsquedas y logs de Gemini Grounding...</p>
            </div>

            <!-- Tabla Principal -->
            <div id="tableContainer" class="hidden flex-1 bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-3xl shadow-sm overflow-hidden flex flex-col">
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50/80 dark:bg-darkbase-900/80 sticky top-0 z-10 backdrop-blur-md border-b border-gray-200 dark:border-gray-800">
                            <tr>
                                <th class="py-4 px-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Término / Código UPC</th>
                                <th class="py-4 px-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-center">Intentos</th>
                                <th class="py-4 px-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Último Intento</th>
                                <th class="py-4 px-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Diagnóstico Gemini Grounding</th>
                                <th class="py-4 px-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-center">Estado</th>
                                <th class="py-4 px-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="failedTableBody" class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between bg-white/50 dark:bg-darkbase-900/50 backdrop-blur-md">
                    <span id="pageIndicator" class="text-sm font-bold text-gray-600 dark:text-gray-400">Página 1 de 1</span>
                    <div class="flex items-center gap-3">
                        <button id="prevBtn" onclick="changePage(-1)" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl text-sm font-bold disabled:opacity-40 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                            <i class="ph ph-caret-left mr-1"></i> Anterior
                        </button>
                        <button id="nextBtn" onclick="changePage(1)" class="px-4 py-2 bg-calori-600 text-white rounded-xl text-sm font-bold disabled:opacity-40 hover:bg-calori-700 transition-colors shadow-lg shadow-calori-600/20">
                            Siguiente <i class="ph ph-caret-right ml-1"></i>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Modal de Expediente de Investigación IA (Gemini Grounding) -->
    <div id="aiDiagnosticModal" class="hidden fixed inset-0 z-[120] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closeAiDiagnosticModal()"></div>
        <div class="bg-white dark:bg-darkbase-900 border border-gray-200 dark:border-gray-700 w-full max-w-4xl max-h-[90vh] flex flex-col rounded-3xl shadow-2xl relative overflow-hidden">
            
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex justify-between items-center bg-gray-50/60 dark:bg-darkbase-950/60">
                <div>
                    <div class="flex items-center gap-2">
                        <i class="ph-fill ph-sparkle text-calori-500 text-xl"></i>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Expediente Gemini Grounding: <span id="diagTermTitle" class="text-calori-600 dark:text-calori-400 font-mono"></span></h3>
                    </div>
                    <p id="diagMetaInfo" class="text-xs text-gray-500 font-mono mt-0.5"></p>
                </div>
                <button type="button" onclick="closeAiDiagnosticModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-2">
                    <i class="ph ph-x text-xl"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-5">
                
                <div id="diagErrorBox" class="hidden p-4 rounded-2xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 text-xs font-bold">
                    <i class="ph-fill ph-warning-octagon mr-1"></i> Error Técnico Reportado: <span id="diagErrorText" class="font-mono"></span>
                </div>

                <!-- Paso 1: Investigación en Prosa -->
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-darkbase-800 border border-gray-200 dark:border-gray-700">
                    <h4 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Paso 1: Investigación Web en Prosa (Google Search Grounding)</h4>
                    <p id="diagProseText" class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-wrap leading-relaxed"></p>
                </div>

                <!-- Queries y Fuentes Consultadas -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-darkbase-800 border border-gray-200 dark:border-gray-700">
                        <h4 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Búsquedas Ejecutadas en Google</h4>
                        <div id="diagQueriesList" class="flex flex-wrap gap-2"></div>
                    </div>

                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-darkbase-800 border border-gray-200 dark:border-gray-700">
                        <h4 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Sitios Web Consultados</h4>
                        <div id="diagUrlsList" class="space-y-2 max-h-40 overflow-y-auto pr-1"></div>
                    </div>
                </div>

                <!-- Paso 2: JSON Estructurado -->
                <div class="p-4 rounded-2xl bg-gray-900 text-gray-100 border border-gray-800">
                    <h4 class="text-xs font-black uppercase tracking-wider text-calori-400 mb-2">Paso 2: Salida JSON Estructurada</h4>
                    <pre id="diagJsonPre" class="text-xs font-mono overflow-x-auto"></pre>
                </div>

            </div>

            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-3 bg-gray-50/60 dark:bg-darkbase-950/60">
                <a href="alimentos_catalog.php" class="px-5 py-2.5 bg-calori-600 text-white text-sm font-bold rounded-xl hover:bg-calori-700 transition-all flex items-center gap-2">
                    <i class="ph ph-plus-circle"></i> Crear Alimento en Catálogo
                </a>
                <button type="button" onclick="closeAiDiagnosticModal()" class="px-5 py-2.5 bg-gray-200 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm font-bold rounded-xl hover:bg-gray-300 transition-colors">
                    Cerrar
                </button>
            </div>

        </div>
    </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>