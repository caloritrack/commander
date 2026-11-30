<?php
// Nombre del archivo: dashboard.php
// Autor: Arturo Enriquez Betancourt con Krillin
// Fecha y Hora: 2026-11-30 17:10:00 CST
// Versión: 2.2 (Integración del Reporte de Planes Alimenticios Más Usados, Dietas Favoritas, Restricciones y alerta de Búsquedas Fallidas)
// Descripción: Pantalla principal del Portal de Héroes. Consolida en tiempo real métricas de los catálogos nutricionales, el ranking de adopción de planes alimenticios y dietas por los usuarios, gráficas de recetario y auditoría de calidad.

require_once __DIR__ . '/includes/auth_protect.php';

$pageTitle = 'Dashboard Nutricional | Portal de Héroes Caloritrack';
$bodyClass = 'bg-wellness min-h-screen flex font-sans text-gray-800 antialiased overflow-hidden relative';

ob_start();
?>
    .submenu {
        transition: max-height 0.3s ease-in-out, opacity 0.3s ease-in-out;
        max-height: 0;
        opacity: 0;
        overflow: hidden;
    }
    .submenu.open {
        max-height: 280px;
        opacity: 1;
    }
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
<?php
$extraHead = ob_get_clean();

ob_start();
?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>

    <script>
        Chart.register(ChartDataLabels);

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

        const enumObjectiveMap = {
            'perder_peso': 'Pérdida de Peso',
            'mantener_peso': 'Mantener Peso',
            'ganar_peso': 'Ganar Peso',
            'recomposicion': 'Recomposición',
            'rendimiento': 'Rendimiento',
            'salud_hormonal': 'Salud Hormonal',
            'antiflamatorio': 'Antiinflamatorio',
            'masa_muscular': 'Masa Muscular'
        };

        const restrictionLabelMap = {
            'ninguno': 'Sin Restricciones',
            'sin_lactosa': 'Sin Lactosa',
            'sin_gluten': 'Sin Gluten',
            'sin_azucar': 'Sin Azúcar',
            'sin_huevo': 'Sin Huevo',
            'sin_puerco': 'Sin Cerdo (Pork)',
            'sin_nueces': 'Sin Frutos Secos',
            'sin_cacahuate': 'Sin Cacahuate',
            'sin_soya': 'Sin Soya',
            'sin_mariscos': 'Sin Mariscos',
            'sin_pescado': 'Sin Pescado'
        };

        function resolvePlatilloImageUrl(rawUrl) {
            if (!rawUrl || String(rawUrl).trim() === '') return '';
            rawUrl = String(rawUrl).trim();
            if (rawUrl.startsWith('http')) return rawUrl;
            if (rawUrl.startsWith('/')) rawUrl = rawUrl.substring(1);
            if (rawUrl.includes('foodimages/platillos/')) return 'https://api.caloritrack.com/' + rawUrl;
            if (rawUrl.includes('platillos/')) return 'https://images.caloritrack.com/' + rawUrl;
            return 'https://images.caloritrack.com/platillos/' + rawUrl;
        }

        let mealTimesChartInst = null;
        let plansObjectiveChartInst = null;
        let dietMacrosChartInst = null;

        const centerTextPlugin = {
            id: 'centerText',
            afterDraw: (chart) => {
                if (chart.config.type !== 'doughnut') return;
                const { ctx, chartArea: { top, width, height } } = chart;
                ctx.save();
                const total = chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                const meta = chart.getDatasetMeta(0);
                const centerX = meta.data.length > 0 ? meta.data[0].x : width / 2;

                ctx.font = 'bold 10px sans-serif';
                ctx.fillStyle = '#94a3b8';
                ctx.textAlign = 'center';
                ctx.fillText('PLATILLOS', centerX, top + (height / 2) - 8);

                ctx.font = 'bold 20px sans-serif';
                ctx.fillStyle = document.documentElement.classList.contains('dark') ? '#ffffff' : '#1e293b';
                ctx.fillText(total.toLocaleString(), centerX, top + (height / 2) + 15);
                ctx.restore();
            }
        };

        function initCharts() {
            mealTimesChartInst = new Chart(document.getElementById('mealTimesChart').getContext('2d'), {
                type: 'doughnut',
                plugins: [centerTextPlugin],
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: ['#f59e0b', '#10b981', '#22c55e', '#3b82f6', '#a855f7', '#64748b'],
                        borderWidth: 2,
                        borderColor: document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '74%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { color: '#9ca3af', font: { size: 11, weight: 'bold' }, boxWidth: 12, padding: 14 }
                        },
                        datalabels: { display: false }
                    }
                }
            });

            plansObjectiveChartInst = new Chart(document.getElementById('plansObjectiveChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Planes',
                        data: [],
                        backgroundColor: '#8b5cf6',
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            anchor: 'end',
                            align: 'end',
                            color: '#94a3b8',
                            font: { size: 11, weight: 'bold' }
                        }
                    },
                    scales: {
                        x: { beginAtZero: true, grid: { display: false }, ticks: { color: '#9ca3af', stepSize: 1 } },
                        y: { grid: { display: false }, ticks: { color: '#9ca3af', font: { size: 11, weight: 'bold' } } }
                    }
                }
            });

            dietMacrosChartInst = new Chart(document.getElementById('dietMacrosChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [
                        { label: '% Proteínas', data: [], backgroundColor: '#3b82f6', borderRadius: 4 },
                        { label: '% Grasas', data: [], backgroundColor: '#eab308', borderRadius: 4 },
                        { label: '% Carbohidratos', data: [], backgroundColor: '#22c55e', borderRadius: 4 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: '#9ca3af', font: { size: 11, weight: 'bold' }, boxWidth: 12 }
                        },
                        datalabels: {
                            color: '#ffffff',
                            font: { size: 10, weight: 'bold' },
                            formatter: (val) => val >= 10 ? val + '%' : ''
                        }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { color: '#9ca3af', font: { size: 10, weight: 'bold' } } },
                        y: { stacked: true, max: 100, grid: { display: false }, ticks: { color: '#9ca3af', callback: (v) => v + '%' } }
                    }
                }
            });
        }

        async function loadNutritionDashboard() {
            const btn = document.getElementById('refreshBtn');
            const icon = btn ? btn.querySelector('i') : null;
            if (icon) icon.classList.add('animate-spin');
            if (btn) btn.disabled = true;

            try {
                const [resAlim, resPlat, resDiet, resPlan, resUnid, resUsedPlans, resFailed] = await Promise.all([
                    fetch('ajax_alimentos.php?action=list&page=1&limit=100&es_publico=1').then(r => r.json()).catch(() => ({})),
                    fetch('ajax_platillos.php?action=list&page=1&limit=250').then(r => r.json()).catch(() => ({})),
                    fetch('ajax_dietas.php?action=list&page=1&limit=100').then(r => r.json()).catch(() => ({})),
                    fetch('ajax_planes_v2.php?action=list&page=1&limit=100').then(r => r.json()).catch(() => ({})),
                    fetch('ajax_unidades.php?action=list').then(r => r.json()).catch(() => ({})),
                    fetch('ajax_analytics.php?action=meal_plans').then(r => r.json()).catch(() => ({})),
                    fetch('ajax_alimentos.php?action=failed_searches&page=1&limit=5&status=pending').then(r => r.json()).catch(() => ({}))
                ]);

                // 1. Alimentos
                const alimentosList = (resAlim.success && resAlim.data && resAlim.data.data) ? resAlim.data.data : [];
                const totalAlimentos = (resAlim.success && resAlim.data && resAlim.data.paginacion) 
                    ? (resAlim.data.paginacion.total_registros || alimentosList.length) 
                    : alimentosList.length;
                const certCount = alimentosList.filter(a => a.certificado_caloritrack == 1).length;
                const ultraCount = alimentosList.filter(a => a.es_ultraprocesado == 1).length;
                const alimNoEn = alimentosList.filter(a => !a.nombre_en || String(a.nombre_en).trim() === '').length;

                document.getElementById('kpi-alimentos').innerText = Number(totalAlimentos).toLocaleString();
                document.getElementById('sub-alimentos').innerText = `${certCount} certificados en muestra`;

                // 2. Platillos
                const platillosList = (resPlat.success && resPlat.data && resPlat.data.data) ? resPlat.data.data : [];
                const totalPlatillos = (resPlat.success && resPlat.data && resPlat.data.paginacion)
                    ? (resPlat.data.paginacion.total_registros || platillosList.length)
                    : platillosList.length;
                const platillosActivos = platillosList.filter(p => p.activo == 1).length;
                const platillosSinFoto = platillosList.filter(p => !p.url_imagen || String(p.url_imagen).trim() === '').length;

                document.getElementById('kpi-platillos').innerText = Number(totalPlatillos).toLocaleString();
                document.getElementById('sub-platillos').innerText = `${platillosActivos} activos en catálogo`;

                const mealCounts = { 'Desayuno': 0, 'Almuerzo': 0, 'Comida': 0, 'Cena': 0, 'Snack': 0 };
                platillosList.forEach(p => {
                    const cat = p.sugerencia_comida || 'Otro';
                    mealCounts[cat] = (mealCounts[cat] || 0) + 1;
                });
                const mealKeys = Object.keys(mealCounts).filter(k => mealCounts[k] > 0);
                if (mealTimesChartInst) {
                    mealTimesChartInst.data.labels = mealKeys;
                    mealTimesChartInst.data.datasets[0].data = mealKeys.map(k => mealCounts[k]);
                    mealTimesChartInst.update();
                }

                renderRecentPlatillos(platillosList.slice(0, 6));

                // 3. Dietas
                const dietasList = (resDiet.success && resDiet.data && resDiet.data.data) ? resDiet.data.data : [];
                const totalDietas = (resDiet.success && resDiet.data && resDiet.data.paginacion)
                    ? (resDiet.data.paginacion.total_registros || dietasList.length)
                    : dietasList.length;
                const dietasActivas = dietasList.filter(d => d.activa == 1);

                document.getElementById('kpi-dietas').innerText = Number(totalDietas).toLocaleString();
                document.getElementById('sub-dietas').innerText = `${dietasActivas.length} perfiles activos`;

                const topDietas = dietasActivas.slice(0, 8);
                if (dietMacrosChartInst) {
                    dietMacrosChartInst.data.labels = topDietas.map(d => d.nombre_es || d.nombre_clave);
                    dietMacrosChartInst.data.datasets[0].data = topDietas.map(d => parseFloat(d.porc_proteinas_std) || 0);
                    dietMacrosChartInst.data.datasets[1].data = topDietas.map(d => parseFloat(d.porc_grasas_std) || 0);
                    dietMacrosChartInst.data.datasets[2].data = topDietas.map(d => parseFloat(d.porc_carbohidratos_std) || 0);
                    dietMacrosChartInst.update();
                }

                // 4. Planes Alimenticios Catálogo
                const planesList = (resPlan.success && resPlan.data && resPlan.data.data) ? resPlan.data.data : [];
                const totalPlanes = (resPlan.success && resPlan.data && resPlan.data.paginacion)
                    ? (resPlan.data.paginacion.total_registros || planesList.length)
                    : planesList.length;
                const planesCiclado = planesList.filter(pl => pl.caloric_cycling_active == 1).length;
                const planesSinDieta = planesList.filter(pl => !pl.dietas_compatibles || String(pl.dietas_compatibles).trim() === '').length;

                document.getElementById('kpi-planes').innerText = Number(totalPlanes).toLocaleString();
                document.getElementById('sub-planes').innerText = `${planesCiclado} con ciclado calórico`;

                const objCounts = {};
                planesList.forEach(pl => {
                    const label = enumObjectiveMap[pl.objective] || pl.objective || 'Otro';
                    objCounts[label] = (objCounts[label] || 0) + 1;
                });
                const sortedObjKeys = Object.keys(objCounts).sort((a, b) => objCounts[b] - objCounts[a]);
                if (plansObjectiveChartInst) {
                    plansObjectiveChartInst.data.labels = sortedObjKeys;
                    plansObjectiveChartInst.data.datasets[0].data = sortedObjKeys.map(k => objCounts[k]);
                    plansObjectiveChartInst.update();
                }

                // 5. Unidades
                const unidadesList = (resUnid.success && resUnid.data && resUnid.data.data) ? resUnid.data.data : [];
                document.getElementById('kpi-unidades').innerText = Number(unidadesList.length).toLocaleString();

                // 6. Reporte de Planes y Dietas Más Usados por los Usuarios
                const usedData = (resUsedPlans.success && resUsedPlans.data)
                    ? (resUsedPlans.data.data || resUsedPlans.data)
                    : null;
                renderMostUsedPlansReport(usedData, planesList, dietasList);

                // 7. Búsquedas Fallidas Pendientes
                const pendingFailedTotal = (resFailed.success && resFailed.data && resFailed.data.paginacion)
                    ? (resFailed.data.paginacion.total_registros || 0)
                    : 0;

                // 8. Auditoría de Calidad
                renderQualityAudit({
                    platillosSinFoto,
                    alimNoEn,
                    planesSinDieta,
                    ultraCount,
                    totalMuestraAlim: alimentosList.length,
                    pendingFailedTotal
                });

            } catch (e) {
                console.error("Error cargando Dashboard Nutricional:", e);
            } finally {
                if (icon) icon.classList.remove('animate-spin');
                if (btn) btn.disabled = false;
            }
        }

        function renderMostUsedPlansReport(usedData, catalogPlanesFallback, catalogDietasFallback) {
            const ativosEl = document.getElementById('stat-planes-activos');
            const completadosEl = document.getElementById('stat-planes-completados');
            const canceladosEl = document.getElementById('stat-planes-cancelados');
            const totalHistEl = document.getElementById('stat-planes-total');

            const tbodyPlanes = document.getElementById('mostUsedPlanesTableBody');
            const dietasContainer = document.getElementById('mostUsedDietasList');
            const restriccionesContainer = document.getElementById('mostUsedRestrictionsList');

            if (!usedData) {
                tbodyPlanes.innerHTML = `<tr><td colspan="5" class="text-center py-8 text-gray-400 text-sm">Sin datos de planes de usuarios disponibles.</td></tr>`;
                return;
            }

            const actCount = Number(usedData.activo ?? usedData.resumen_estados?.activo) || 0;
            const compCount = Number(usedData.completado ?? usedData.resumen_estados?.completado) || 0;
            const cancCount = Number(usedData.cancelado ?? usedData.resumen_estados?.cancelado) || 0;
            const totalHist = actCount + compCount + cancCount;

            ativosEl.innerText = actCount.toLocaleString();
            completadosEl.innerText = compCount.toLocaleString();
            canceladosEl.innerText = cancCount.toLocaleString();
            totalHistEl.innerText = totalHist.toLocaleString();

            // Si Hermes ya tiene la v2.2.0 con top_planes, lo usamos; si aún no se reinicia PM2, mostramos el catálogo base con aviso suave
            const topPlanes = Array.isArray(usedData.top_planes)
                ? usedData.top_planes
                : (catalogPlanesFallback || []).map(p => ({
                    id_plan_catalogo: p.id_plan_catalogo,
                    key_name: p.key_name,
                    nombre_plan: p.display_name_es || p.key_name,
                    objective: p.objective,
                    duration_days: p.duration_days,
                    caloric_cycling_active: p.caloric_cycling_active,
                    total_usos: 0,
                    activos: 0,
                    completados: 0,
                    cancelados: 0,
                    promedio_calorias: 0
                }));

            const maxPlanUses = Math.max(1, ...topPlanes.map(p => Number(p.total_usos) || 0));

            let htmlPlanes = '';
            topPlanes.forEach((plan, idx) => {
                const nombre = escapeHtml(plan.nombre_plan || plan.key_name);
                const keyName = escapeHtml(plan.key_name || '');
                const objLabel = escapeHtml(enumObjectiveMap[plan.objective] || plan.objective || 'General');
                const totalUsos = Number(plan.total_usos) || 0;
                const activos = Number(plan.activos) || 0;
                const completados = Number(plan.completados) || 0;
                const cancelados = Number(plan.cancelados) || 0;
                const avgKcal = Number(plan.promedio_calorias) || 0;
                const barWidth = totalUsos > 0 ? Math.max(8, Math.round((totalUsos / maxPlanUses) * 100)) : 0;

                const rankBadge = idx === 0 && totalUsos > 0
                    ? `<span class="w-7 h-7 rounded-lg bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 font-black text-xs flex items-center justify-center border border-amber-200 dark:border-amber-700"><i class="ph-fill ph-trophy"></i></span>`
                    : `<span class="w-7 h-7 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-500 font-bold text-xs flex items-center justify-center">#${idx + 1}</span>`;

                const cicladoIcon = plan.caloric_cycling_active == 1
                    ? `<i class="ph-fill ph-arrows-clockwise text-purple-500 ml-1" title="Ciclado Calórico"></i>`
                    : '';

                htmlPlanes += `
                    <tr class="border-b border-gray-100 dark:border-gray-800/80 hover:bg-gray-50/60 dark:hover:bg-gray-800/40 transition-colors">
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                ${rankBadge}
                                <div>
                                    <div class="flex items-center">
                                        <p class="text-sm font-bold text-gray-900 dark:text-white">${nombre}</p>
                                        ${cicladoIcon}
                                    </div>
                                    <p class="text-[10px] text-gray-400 font-mono uppercase">${keyName} • ${objLabel}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 w-44">
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-black text-gray-900 dark:text-white">${totalUsos.toLocaleString()} <span class="font-normal text-gray-400">usos</span></span>
                                <span class="text-[10px] font-bold text-gray-400">${totalHist > 0 ? Math.round((totalUsos / totalHist) * 100) : 0}%</span>
                            </div>
                            <div class="w-full h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div class="h-full bg-calori-500 rounded-full transition-all duration-500" style="width: ${barWidth}%"></div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800">${activos}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400">${completados}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-red-50 dark:bg-red-900/20 text-red-500 dark:text-red-400">${cancelados}</span>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap font-mono text-xs font-bold text-gray-600 dark:text-gray-300">
                            ${avgKcal > 0 ? avgKcal.toLocaleString() + ' kcal' : '-'}
                        </td>
                    </tr>
                `;
            });
            tbodyPlanes.innerHTML = htmlPlanes || `<tr><td colspan="6" class="text-center py-8 text-gray-400 text-sm">No hay planes registrados.</td></tr>`;

            // Renderizar Top Dietas Elegidas
            const topDietas = Array.isArray(usedData.top_dietas)
                ? usedData.top_dietas
                : (catalogDietasFallback || []).map(d => ({
                    id_dieta: d.id_dieta,
                    nombre_dieta: d.nombre_es || d.nombre_clave,
                    total_usos: 0,
                    activos: 0
                }));

            let htmlDietas = '';
            topDietas.slice(0, 6).forEach((d, i) => {
                const dName = escapeHtml(d.nombre_dieta || d.nombre_clave);
                const dTotal = Number(d.total_usos) || 0;
                const dAct = Number(d.activos) || 0;

                htmlDietas += `
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/60 dark:bg-darkbase-900/60 border border-gray-100 dark:border-gray-800">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-lg bg-pink-50 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 font-black text-xs flex items-center justify-center shrink-0">${i + 1}</span>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 truncate">${dName}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 ml-2">
                            <span class="text-[11px] font-bold text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/20 px-2 py-0.5 rounded" title="Usuarios activos">${dAct} act.</span>
                            <span class="text-xs font-black text-gray-900 dark:text-white w-8 text-right">${dTotal}</span>
                        </div>
                    </div>
                `;
            });
            dietasContainer.innerHTML = htmlDietas || `<p class="text-xs text-gray-400 text-center py-4">Sin datos de dietas.</p>`;

            // Renderizar Restricciones Alimentarias
            const restricciones = Array.isArray(usedData.restricciones) ? usedData.restricciones : [];
            if (restricciones.length === 0) {
                restriccionesContainer.innerHTML = `<p class="text-xs text-gray-400 py-2">Actualiza Hermes para visualizar el desglose de alergias y restricciones elegidas por los usuarios.</p>`;
            } else {
                let htmlRest = '';
                restricciones.forEach(r => {
                    const label = escapeHtml(restrictionLabelMap[r.restriccion] || r.restriccion);
                    const total = Number(r.total) || 0;
                    const isNone = r.restriccion === 'ninguno';
                    const badgeStyle = isNone
                        ? 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700'
                        : 'bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400 border-orange-200 dark:border-orange-800';

                    htmlRest += `
                        <div class="px-3 py-1.5 rounded-xl border ${badgeStyle} flex items-center gap-2 text-xs font-bold">
                            <span>${label}</span>
                            <span class="px-1.5 py-0.5 rounded-md bg-white/80 dark:bg-darkbase-950/80 font-black text-[11px]">${total}</span>
                        </div>
                    `;
                });
                restriccionesContainer.innerHTML = htmlRest;
            }
        }

        function renderRecentPlatillos(platillos) {
            const container = document.getElementById('recentPlatillosGrid');
            if (!platillos || platillos.length === 0) {
                container.innerHTML = `<div class="col-span-full text-center py-8 text-gray-400 text-sm">No hay platillos registrados todavía.</div>`;
                return;
            }

            let html = '';
            platillos.forEach(item => {
                const imgSrc = resolvePlatilloImageUrl(item.url_imagen);
                const nombre = escapeHtml(item.nombre_es || item.nombre_clave);
                const clave = escapeHtml(item.nombre_clave || '');
                const categoria = escapeHtml(item.sugerencia_comida || 'General');
                const statusDot = item.activo == 1 ? 'bg-green-500' : 'bg-red-400';

                const imgHtml = imgSrc
                    ? `<img src="${escapeHtml(imgSrc)}" alt="${nombre}" class="w-14 h-14 rounded-xl object-cover border border-gray-200 dark:border-gray-700 shrink-0" onerror="this.onerror=null; this.outerHTML='<div class=&quot;w-14 h-14 rounded-xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center shrink-0 border border-gray-200 dark:border-gray-700&quot;><i class=&quot;ph ph-cooking-pot text-2xl text-gray-400&quot;></i></div>';">`
                    : `<div class="w-14 h-14 rounded-xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center shrink-0 border border-gray-200 dark:border-gray-700"><i class="ph ph-cooking-pot text-2xl text-gray-400"></i></div>`;

                html += `
                    <a href="platillos_catalog.php" class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-white/60 dark:bg-darkbase-900/60 border border-gray-100 dark:border-gray-800 hover:border-calori-400 dark:hover:border-calori-600 transition-all group shadow-sm">
                        ${imgHtml}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-calori-50 dark:bg-calori-900/30 text-calori-600 dark:text-calori-400">${categoria}</span>
                                <span class="w-2 h-2 rounded-full ${statusDot}" title="${item.activo == 1 ? 'Activo' : 'Inactivo'}"></span>
                            </div>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate mt-1 group-hover:text-calori-600 transition-colors">${nombre}</h4>
                            <p class="text-[10px] font-mono text-gray-400 truncate">ID: #${parseInt(item.id_platillo, 10) || 0} • ${clave}</p>
                        </div>
                    </a>
                `;
            });
            container.innerHTML = html;
        }

        function renderQualityAudit(metrics) {
            const container = document.getElementById('qualityAuditList');
            const items = [
                {
                    title: 'Búsquedas Fallidas Pendientes (IA)',
                    desc: metrics.pendingFailedTotal === 0 ? 'Cero búsquedas pendientes de revisión' : `${metrics.pendingFailedTotal} término(s) o UPCs buscados por usuarios`,
                    ok: metrics.pendingFailedTotal === 0,
                    link: 'failed_searches.php',
                    icon: 'ph-magnifying-glass-plus'
                },
                {
                    title: 'Fotografías en Recetario',
                    desc: metrics.platillosSinFoto === 0 ? 'Todos los platillos tienen imagen en CDN' : `${metrics.platillosSinFoto} platillo(s) sin imagen asignada`,
                    ok: metrics.platillosSinFoto === 0,
                    link: 'platillos_catalog.php',
                    icon: 'ph-image'
                },
                {
                    title: 'Traducciones Bilingües (EN)',
                    desc: metrics.alimNoEn === 0 ? 'Muestra de alimentos 100% traducida' : `${metrics.alimNoEn} alimento(s) sin nombre en inglés`,
                    ok: metrics.alimNoEn === 0,
                    link: 'alimentos_catalog.php',
                    icon: 'ph-translate'
                },
                {
                    title: 'Integridad de Planes Alimenticios',
                    desc: metrics.planesSinDieta === 0 ? 'Todos los planes tienen dietas vinculadas' : `${metrics.planesSinDieta} plan(es) sin dietas asignadas`,
                    ok: metrics.planesSinDieta === 0,
                    link: 'planes_v2_catalog.php',
                    icon: 'ph-calendar-check'
                }
            ];

            let html = '';
            items.forEach(it => {
                const badgeClass = it.ok
                    ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 border-green-200 dark:border-green-800'
                    : 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400 border-orange-200 dark:border-orange-800';
                const statusIcon = it.ok ? 'ph-check-circle' : 'ph-warning-circle';

                html += `
                    <a href="${it.link}" class="flex items-center justify-between p-3.5 rounded-2xl bg-white/60 dark:bg-darkbase-900/60 border border-gray-100 dark:border-gray-800 hover:bg-white dark:hover:bg-darkbase-800 transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center border ${badgeClass} shrink-0">
                                <i class="ph ${it.icon} text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">${it.title}</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">${it.desc}</p>
                            </div>
                        </div>
                        <i class="ph-fill ${statusIcon} text-xl ${it.ok ? 'text-green-500' : 'text-orange-500'} ml-2 shrink-0"></i>
                    </a>
                `;
            });

            container.innerHTML = html;
        }

        document.addEventListener('DOMContentLoaded', () => {
            initCharts();
            loadNutritionDashboard();
        });
    </script>
<?php
$extraScripts = ob_get_clean();

require_once __DIR__ . '/includes/header.php';
?>

    <div class="absolute top-[-10%] left-[20%] w-96 h-96 bg-green-200 rounded-full mix-blend-multiply filter blur-3xl opacity-40 animate-pulse pointer-events-none"></div>
    <div class="absolute bottom-[-10%] right-[10%] w-[500px] h-[500px] bg-blue-200 rounded-full mix-blend-multiply filter blur-3xl opacity-40 animate-pulse pointer-events-none" style="animation-delay: 2s;"></div>

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden z-10 relative">
        
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-8">
            
            <!-- Encabezado y Acciones Rápidas -->
            <div class="mb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Centro de Inteligencia Nutricional</h1>
                        <span class="px-2.5 py-1 bg-calori-100 dark:bg-calori-900/40 text-calori-700 dark:text-calori-400 text-xs font-bold rounded-lg uppercase">En Vivo</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 mt-1">Panorama maestro de alimentos, recetario, adopción real de planes alimenticios y auditoría IA.</p>
                </div>
                
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="failed_searches.php" class="px-3.5 py-2 bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-xl text-xs font-bold text-orange-700 dark:text-orange-400 hover:bg-orange-100 transition-all flex items-center gap-1.5 shadow-sm">
                        <i class="ph ph-magnifying-glass-plus text-base"></i> Búsquedas Fallidas (IA)
                    </a>
                    <a href="alimentos_catalog.php" class="px-3.5 py-2 bg-white/80 dark:bg-darkbase-900/80 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 hover:border-calori-500 transition-all flex items-center gap-1.5 shadow-sm">
                        <i class="ph ph-apple-logo text-calori-600 text-base"></i> + Alimento
                    </a>
                    <a href="platillos_catalog.php" class="px-3.5 py-2 bg-white/80 dark:bg-darkbase-900/80 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 hover:border-calori-500 transition-all flex items-center gap-1.5 shadow-sm">
                        <i class="ph ph-cooking-pot text-orange-500 text-base"></i> + Platillo
                    </a>
                    <a href="planes_v2_catalog.php" class="px-3.5 py-2 bg-white/80 dark:bg-darkbase-900/80 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 hover:border-calori-500 transition-all flex items-center gap-1.5 shadow-sm">
                        <i class="ph ph-calendar-check text-purple-500 text-base"></i> + Plan
                    </a>
                    <button id="refreshBtn" onclick="loadNutritionDashboard()" class="p-2.5 bg-calori-600 text-white rounded-xl hover:bg-calori-700 transition-colors shadow-lg shadow-calori-600/20" title="Actualizar Tablero">
                        <i class="ph ph-arrows-clockwise font-bold"></i>
                    </button>
                </div>
            </div>

            <!-- 5 Tarjetas KPI del Ecosistema Nutricional -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5 mb-8">
                
                <a href="alimentos_catalog.php" class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 p-5 rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Alimentos</p>
                            <h3 id="kpi-alimentos" class="text-3xl font-black text-gray-900 dark:text-white">--</h3>
                            <p id="sub-alimentos" class="text-[11px] text-calori-600 dark:text-calori-400 font-semibold mt-1">Cargando...</p>
                        </div>
                        <div class="p-2.5 bg-calori-50 dark:bg-calori-900/20 text-calori-600 dark:text-calori-400 rounded-xl">
                            <i class="ph ph-apple-logo text-2xl"></i>
                        </div>
                    </div>
                </a>

                <a href="platillos_catalog.php" class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 p-5 rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Platillos</p>
                            <h3 id="kpi-platillos" class="text-3xl font-black text-gray-900 dark:text-white">--</h3>
                            <p id="sub-platillos" class="text-[11px] text-orange-500 font-semibold mt-1">Cargando...</p>
                        </div>
                        <div class="p-2.5 bg-orange-50 dark:bg-orange-900/20 text-orange-500 rounded-xl">
                            <i class="ph ph-cooking-pot text-2xl"></i>
                        </div>
                    </div>
                </a>

                <a href="dietas_catalog.php" class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 p-5 rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Dietas Base</p>
                            <h3 id="kpi-dietas" class="text-3xl font-black text-gray-900 dark:text-white">--</h3>
                            <p id="sub-dietas" class="text-[11px] text-pink-500 font-semibold mt-1">Cargando...</p>
                        </div>
                        <div class="p-2.5 bg-pink-50 dark:bg-pink-900/20 text-pink-500 rounded-xl">
                            <i class="ph ph-heartbeat text-2xl"></i>
                        </div>
                    </div>
                </a>

                <a href="planes_v2_catalog.php" class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 p-5 rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Planes</p>
                            <h3 id="kpi-planes" class="text-3xl font-black text-gray-900 dark:text-white">--</h3>
                            <p id="sub-planes" class="text-[11px] text-purple-500 font-semibold mt-1">Cargando...</p>
                        </div>
                        <div class="p-2.5 bg-purple-50 dark:bg-purple-900/20 text-purple-500 rounded-xl">
                            <i class="ph ph-calendar-check text-2xl"></i>
                        </div>
                    </div>
                </a>

                <a href="unidades_catalog.php" class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 p-5 rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Unidades</p>
                            <h3 id="kpi-unidades" class="text-3xl font-black text-gray-900 dark:text-white">--</h3>
                            <p class="text-[11px] text-blue-500 font-semibold mt-1">Conversiones g/ml</p>
                        </div>
                        <div class="p-2.5 bg-blue-50 dark:bg-blue-900/20 text-blue-500 rounded-xl">
                            <i class="ph ph-scales text-2xl"></i>
                        </div>
                    </div>
                </a>

            </div>

            <!-- ========================================================================= -->
            <!-- NUEVO REPORTE: PLANES ALIMENTICIOS Y DIETAS MÁS USADOS POR LOS USUARIOS -->
            <!-- ========================================================================= -->
            <div class="mb-8 bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-3xl p-6 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 mb-6 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <div class="flex items-center gap-2">
                            <i class="ph-fill ph-trophy text-amber-500 text-2xl"></i>
                            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Reporte de Planes y Dietas Más Usados</h2>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Adopción real de planes algorítmicos (`alim_plan_user`), estado de adherencia y preferencias dietéticas de los héroes.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="px-3.5 py-2 rounded-xl bg-gray-100/80 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 flex items-center gap-2">
                            <span class="text-[10px] font-bold uppercase text-gray-500">Total Histórico:</span>
                            <span id="stat-planes-total" class="text-sm font-black text-gray-900 dark:text-white">--</span>
                        </div>
                        <div class="px-3.5 py-2 rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                            <span class="text-[10px] font-bold uppercase text-green-700 dark:text-green-400">Activos Hoy:</span>
                            <span id="stat-planes-activos" class="text-sm font-black text-green-700 dark:text-green-400">--</span>
                        </div>
                        <div class="px-3.5 py-2 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 flex items-center gap-2">
                            <span class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-400">Completados:</span>
                            <span id="stat-planes-completados" class="text-sm font-black text-amber-700 dark:text-amber-400">--</span>
                        </div>
                        <div class="px-3.5 py-2 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 flex items-center gap-2">
                            <span class="text-[10px] font-bold uppercase text-red-600 dark:text-red-400">Cancelados:</span>
                            <span id="stat-planes-cancelados" class="text-sm font-black text-red-600 dark:text-red-400">--</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Tabla Ranking de Planes -->
                    <div class="lg:col-span-2 overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-800 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                                    <th class="py-3 px-4">Plan Alimenticio</th>
                                    <th class="py-3 px-4">Popularidad / Cuota</th>
                                    <th class="py-3 px-4 text-center">Activos</th>
                                    <th class="py-3 px-4 text-center">Completados</th>
                                    <th class="py-3 px-4 text-center">Cancelados</th>
                                    <th class="py-3 px-4 text-right">Meta Promedio</th>
                                </tr>
                            </thead>
                            <tbody id="mostUsedPlanesTableBody">
                                <tr><td colspan="6" class="text-center py-8 text-gray-400 text-sm">Calculando ranking de planes...</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Columna Derecha: Top Dietas + Restricciones -->
                    <div class="lg:col-span-1 flex flex-col gap-5">
                        <div class="p-4 rounded-2xl bg-gray-50/70 dark:bg-darkbase-900/40 border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Dietas Más Elegidas en Planes</h3>
                                <i class="ph-fill ph-heartbeat text-pink-500"></i>
                            </div>
                            <div id="mostUsedDietasList" class="space-y-2">
                                <div class="h-10 bg-gray-200/60 dark:bg-gray-800 rounded-xl animate-pulse"></div>
                                <div class="h-10 bg-gray-200/60 dark:bg-gray-800 rounded-xl animate-pulse"></div>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-gray-50/70 dark:bg-darkbase-900/40 border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Restricciones y Alergias Activas</h3>
                                <i class="ph-fill ph-shield-check text-orange-500"></i>
                            </div>
                            <div id="mostUsedRestrictionsList" class="flex flex-wrap gap-2">
                                <div class="h-8 w-24 bg-gray-200/60 dark:bg-gray-800 rounded-xl animate-pulse"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fila de Gráficas Nutricionales -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                
                <!-- Dona: Platillos por Tiempo de Comida -->
                <div class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-2xl p-6 shadow-sm flex flex-col">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-md font-bold text-gray-900 dark:text-white">Recetario por Tiempo</h3>
                            <p class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">Cobertura de Platillos</p>
                        </div>
                        <i class="ph ph-bowl-food text-xl text-orange-500"></i>
                    </div>
                    <div class="h-60 w-full relative">
                        <canvas id="mealTimesChart"></canvas>
                    </div>
                </div>

                <!-- Barras: Planes por Objetivo -->
                <div class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-2xl p-6 shadow-sm flex flex-col">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-md font-bold text-gray-900 dark:text-white">Catálogo por Objetivo</h3>
                            <p class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">Oferta Algorítmica</p>
                        </div>
                        <i class="ph ph-target text-xl text-purple-500"></i>
                    </div>
                    <div class="h-60 w-full relative">
                        <canvas id="plansObjectiveChart"></canvas>
                    </div>
                </div>

                <!-- Barras Apiladas: Macros por Dieta -->
                <div class="bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-2xl p-6 shadow-sm flex flex-col">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-md font-bold text-gray-900 dark:text-white">Fórmula de Macros (STD)</h3>
                            <p class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">Comparativa de Dietas Activas</p>
                        </div>
                        <i class="ph ph-sliders text-xl text-calori-600"></i>
                    </div>
                    <div class="h-60 w-full relative">
                        <canvas id="dietMacrosChart"></canvas>
                    </div>
                </div>

            </div>

            <!-- Fila Inferior: Vitrina de Platillos Recientes + Radar de Calidad de Datos -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Vitrina Visual del Recetario -->
                <div class="lg:col-span-2 bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-2xl p-6 shadow-sm flex flex-col">
                    <div class="flex justify-between items-center mb-5">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Vitrina del Recetario</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Platillos destacados disponibles para los planes alimenticios.</p>
                        </div>
                        <a href="platillos_catalog.php" class="text-xs font-bold text-calori-600 dark:text-calori-400 hover:underline flex items-center gap-1">
                            Ver todos <i class="ph ph-arrow-right"></i>
                        </a>
                    </div>
                    <div id="recentPlatillosGrid" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="h-20 bg-gray-100 dark:bg-gray-800 rounded-2xl animate-pulse"></div>
                        <div class="h-20 bg-gray-100 dark:bg-gray-800 rounded-2xl animate-pulse"></div>
                        <div class="h-20 bg-gray-100 dark:bg-gray-800 rounded-2xl animate-pulse"></div>
                        <div class="h-20 bg-gray-100 dark:bg-gray-800 rounded-2xl animate-pulse"></div>
                    </div>
                </div>

                <!-- Radar de Auditoría de Calidad del Catálogo -->
                <div class="lg:col-span-1 bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-2xl p-6 shadow-sm flex flex-col">
                    <div class="flex justify-between items-center mb-5">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Auditoría de Calidad</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Salud e integridad de los catálogos</p>
                        </div>
                        <div class="p-2.5 bg-calori-50 dark:bg-calori-900/30 text-calori-600 rounded-xl">
                            <i class="ph ph-seal-check text-xl"></i>
                        </div>
                    </div>
                    <div id="qualityAuditList" class="space-y-3 flex-1">
                        <div class="h-16 bg-gray-100 dark:bg-gray-800 rounded-2xl animate-pulse"></div>
                        <div class="h-16 bg-gray-100 dark:bg-gray-800 rounded-2xl animate-pulse"></div>
                        <div class="h-16 bg-gray-100 dark:bg-gray-800 rounded-2xl animate-pulse"></div>
                    </div>
                </div>

            </div>

        </div>
    </main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>