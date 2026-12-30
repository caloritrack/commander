<?php
// Nombre del archivo: customers.php
// Autor: Arturo Enriquez Betancourt con Krillin
// Fecha y Hora: 2026-12-30 14:43:00 CST
// Versión: 3.0 (Rediseño UX/UI State of the Art: compactación inteligente de 15 a 7 columnas sin scroll horizontal, filtros rápidos, chips Apple Relay, tiempo relativo y Drawer de Expediente del Héroe)
// Descripción: Reporte maestro de clientes optimizado para alta densidad visual sin ruido. Agrupa demografía, biometría, membresía/suscripción (Apple IAP, Trial 7d, auto-renovación, gracia e historial Ex-Trial/Ex-Premium) y retención, integrando búsqueda instantánea, filtros por segmento y panel lateral de expediente completo blindado contra DOM XSS.

require_once __DIR__ . '/includes/auth_protect.php';

$pageTitle = 'Reporte de Clientes | Portal de Héroes Caloritrack';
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
        let allCustomersData = [];
        let currentPage = 1;
        let totalPages = 1;
        let activeFilter = 'all';

        const languageNames = {
            'es': 'Español',
            'en': 'Inglés',
            'fr': 'Francés',
            'pt': 'Portugués',
            'de': 'Alemán',
            'it': 'Italiano'
        };

        const countryNamesFull = {
            'MX': 'México',
            'US': 'Estados Unidos',
            'AR': 'Argentina',
            'ES': 'España',
            'FR': 'Francia',
            'IE': 'Irlanda',
            'CO': 'Colombia',
            'CL': 'Chile',
            'PE': 'Perú'
        };

        const countryNamesShort = {
            'MX': 'México',
            'US': 'EE.UU.',
            'AR': 'Argentina',
            'ES': 'España',
            'FR': 'Francia',
            'IE': 'Irlanda',
            'CO': 'Colombia',
            'CL': 'Chile',
            'PE': 'Perú'
        };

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
            if (!toast) return;

            toast.classList.remove('translate-y-full', 'opacity-0', 'bg-green-600', 'bg-red-500', 'bg-orange-500');
            if (type === 'success') {
                toast.classList.add('bg-green-600');
                toastIcon.className = 'ph-fill ph-check-circle text-white text-xl mr-2';
            } else if (type === 'warning') {
                toast.classList.add('bg-orange-500');
                toastIcon.className = 'ph-fill ph-warning text-white text-xl mr-2';
            } else {
                toast.classList.add('bg-red-500');
                toastIcon.className = 'ph-fill ph-x-circle text-white text-xl mr-2';
            }

            toastText.textContent = message;
            toast.classList.remove('hidden');
            toast.classList.add('flex');
            setTimeout(() => {
                toast.classList.add('translate-y-full', 'opacity-0');
            }, 3000);
        }

        // Formateador determinista DD MMM YYYY (ej. "30 Dic 2026")
        function formatShortDate(dateString) {
            if (!dateString) return 'N/A';
            const d = new Date(dateString);
            if (isNaN(d)) return 'N/A';
            const months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            const day = String(d.getDate()).padStart(2, '0');
            const month = months[d.getMonth()];
            const year = d.getFullYear();
            return `${day} ${month} ${year}`;
        }

        // Separa fecha y hora limpiamente
        function splitDateParts(dateString) {
            if (!dateString) return null;
            const d = new Date(dateString);
            if (isNaN(d)) return null;
            const months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            const day = String(d.getDate()).padStart(2, '0');
            const month = months[d.getMonth()];
            const year = d.getFullYear();
            const datePart = `${day} ${month} ${year}`;
            const shortNoYear = `${day} ${month}`;
            const timePart = d.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
            return {
                datePart,
                shortNoYear,
                timePart,
                full: `${datePart}, ${timePart}`,
                compactFull: `${shortNoYear}, ${timePart}`,
                dateObj: d
            };
        }

        // Calcula tiempo relativo amigable para Última Apertura
        function getRelativeActivity(dateString) {
            const parts = splitDateParts(dateString);
            if (!parts) return null;

            const diffMs = Date.now() - parts.dateObj.getTime();
            const diffMin = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMs / 3600000);
            const diffDays = Math.floor(diffMs / 86400000);

            let label = '';
            let isVeryRecent = false;
            let isRecent24h = false;

            if (diffMin < 2) {
                label = 'Justo ahora';
                isVeryRecent = true;
                isRecent24h = true;
            } else if (diffMin < 60) {
                label = `Hace ${diffMin} min`;
                isVeryRecent = true;
                isRecent24h = true;
            } else if (diffHours < 24) {
                label = `Hace ${diffHours} h`;
                isRecent24h = true;
            } else if (diffDays === 1) {
                label = 'Ayer';
            } else if (diffDays < 30) {
                label = `Hace ${diffDays} días`;
            } else if (diffDays < 365) {
                const months = Math.max(1, Math.floor(diffDays / 30));
                label = months === 1 ? 'Hace 1 mes' : `Hace ${months} meses`;
            } else {
                label = parts.datePart;
            }

            return {
                label,
                isVeryRecent,
                isRecent24h,
                parts
            };
        }

        function calculateAgeNumber(dateString) {
            if (!dateString) return null;
            const dob = new Date(dateString);
            if (isNaN(dob)) return null;
            const diff_ms = Date.now() - dob.getTime();
            const age_dt = new Date(diff_ms);
            return Math.abs(age_dt.getUTCFullYear() - 1970);
        }

        function parseLocaleDetails(locale) {
            if (!locale) {
                return {
                    hasLocale: false,
                    flag: '',
                    countryShort: 'N/A',
                    countryFull: 'N/A',
                    langCodeUpper: '',
                    langFull: 'N/A'
                };
            }
            try {
                const parts = String(locale).split(/_|-/);
                const langCode = (parts[0] || '').toLowerCase();
                const countryCode = parts.length > 1 ? parts[1].toUpperCase() : '';

                const flag = /^[A-Z]{2}$/.test(countryCode)
                    ? String.fromCodePoint(...[...countryCode].map(c => c.charCodeAt(0) + 127397))
                    : '';

                return {
                    hasLocale: true,
                    flag,
                    countryCode: escapeHtml(countryCode),
                    countryShort: escapeHtml(countryNamesShort[countryCode] || countryCode || 'N/A'),
                    countryFull: escapeHtml(countryNamesFull[countryCode] || countryCode || 'N/A'),
                    langCodeUpper: escapeHtml(langCode.toUpperCase()),
                    langFull: escapeHtml(languageNames[langCode] || langCode || 'N/A')
                };
            } catch (e) {
                return {
                    hasLocale: false,
                    flag: '',
                    countryShort: 'N/A',
                    countryFull: 'N/A',
                    langCodeUpper: '',
                    langFull: escapeHtml(locale)
                };
            }
        }

        // Analizador centralizado por cliente (fuente única de verdad para Tabla, Filtros y Drawer)
        function analyzeCustomer(user) {
            const rawNombre = String(user.nombre_completo || 'Héroe Anónimo');
            const rawEmail = String(user.email || '');
            const isAppleRelay = rawEmail.toLowerCase().endsWith('@privaterelay.appleid.com');
            const emailPrefix = isAppleRelay ? rawEmail.split('@')[0] : rawEmail;

            const isRegistroIncompleto = !user.genero && !user.fecha_nacimiento && !user.lenguaje_preferido;
            const isAccountActive = (user.estado_cuenta === 'Activo' || !user.estado_cuenta);

            // Suscripción y Membresía
            const subStatus = String(user.subscription_status || '').toLowerCase();
            const rawStatus = String(user.subscription_raw_status || '').toLowerCase();
            const prodId = String(user.subscription_product_id || '').toLowerCase();
            const gateway = String(user.subscription_gateway || '').toLowerCase();

            // Validación estricta contra null para evitar que Number(null) === 0 dé falsos positivos
            const hasTrialFlag = user.subscription_is_trial !== null && user.subscription_is_trial !== undefined && user.subscription_is_trial !== '';
            const isTrial = hasTrialFlag && Number(user.subscription_is_trial) === 1;
            const isPaidSub = hasTrialFlag && Number(user.subscription_is_trial) === 0;

            const hasAutoRenewFlag = user.subscription_auto_renew !== null && user.subscription_auto_renew !== undefined && user.subscription_auto_renew !== '';
            const isAutoRenewCanceled = hasAutoRenewFlag && Number(user.subscription_auto_renew) === 0;

            const hasExpiresAt = user.subscription_expires_at !== null && user.subscription_expires_at !== undefined && String(user.subscription_expires_at).trim() !== '';
            const isPaidMemberTier = (user.nombre_membresia === 'Premium' || user.nombre_membresia === 'Familiar');
            const isSubActive = (subStatus === 'active') || (isPaidMemberTier && !subStatus);
            const isExSubscriber = !isSubActive && hasExpiresAt;

            // Ciclo del plan
            let planCycleLabel = '';
            let isVipManual = false;
            if (isSubActive) {
                if (prodId.includes('yearly')) {
                    planCycleLabel = 'Anual';
                } else if (prodId.includes('monthly')) {
                    planCycleLabel = 'Mensual';
                } else if (!user.subscription_product_id && (gateway === 'manual' || !gateway)) {
                    planCycleLabel = 'VIP Manual';
                    isVipManual = true;
                }
            }

            // IMC
            let imcNum = 0;
            if (user.peso && user.altura_cm) {
                const pesoVal = parseFloat(user.peso);
                const alturaM = parseFloat(user.altura_cm) / 100;
                if (alturaM > 0) imcNum = pesoVal / (alturaM * alturaM);
            } else if (user.imc) {
                imcNum = parseFloat(user.imc) || 0;
            }

            let bmiInfo = null;
            if (imcNum > 0) {
                if (imcNum < 18.5) {
                    bmiInfo = {
                        num: imcNum.toFixed(1),
                        text: 'Bajo peso',
                        cls: 'bg-blue-100/80 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800'
                    };
                } else if (imcNum < 25) {
                    bmiInfo = {
                        num: imcNum.toFixed(1),
                        text: 'Normal',
                        cls: 'bg-green-100/80 dark:bg-green-900/30 text-green-700 dark:text-green-400 border-green-200 dark:border-green-800'
                    };
                } else if (imcNum < 30) {
                    bmiInfo = {
                        num: imcNum.toFixed(1),
                        text: 'Sobrepeso',
                        cls: 'bg-orange-100/80 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 border-orange-200 dark:border-orange-800'
                    };
                } else {
                    bmiInfo = {
                        num: imcNum.toFixed(1),
                        text: 'Obesidad',
                        cls: 'bg-red-100/80 dark:bg-red-900/30 text-red-700 dark:text-red-400 border-red-200 dark:border-red-800'
                    };
                }
            }

            const hasActiveDietPlan = String(user.plan_alimentario_status || '').toLowerCase() === 'activo';
            const lastOpen = getRelativeActivity(user.fecha_ultima_apertura);
            const regParts = splitDateParts(user.fecha_registro);
            const locale = parseLocaleDetails(user.lenguaje_preferido);
            const ageNum = calculateAgeNumber(user.fecha_nacimiento);

            return {
                rawNombre,
                rawEmail,
                isAppleRelay,
                emailPrefix,
                isRegistroIncompleto,
                isAccountActive,
                subStatus,
                rawStatus,
                prodId,
                gateway,
                isTrial,
                isPaidSub,
                hasAutoRenewFlag,
                isAutoRenewCanceled,
                hasExpiresAt,
                isSubActive,
                isExSubscriber,
                planCycleLabel,
                isVipManual,
                bmiInfo,
                hasActiveDietPlan,
                lastOpen,
                regParts,
                locale,
                ageNum
            };
        }

        async function copyCustomerEmail(event, origIdx) {
            if (event) event.stopPropagation();
            const user = allCustomersData[origIdx];
            if (!user || !user.email) return;

            try {
                await navigator.clipboard.writeText(user.email);
                showToast('Correo copiado al portapapeles', 'success');
            } catch (err) {
                const ta = document.createElement('textarea');
                ta.value = user.email;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
                showToast('Correo copiado al portapapeles', 'success');
            }
        }

        function exportToJSON() {
            if (allCustomersData.length === 0) {
                showToast('No hay datos cargados para exportar.', 'warning');
                return;
            }
            const dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(allCustomersData, null, 4));
            const downloadAnchorNode = document.createElement('a');
            downloadAnchorNode.setAttribute("href", dataStr);
            downloadAnchorNode.setAttribute("download", `caloritrack-customers-page-${currentPage}.json`);
            document.body.appendChild(downloadAnchorNode);
            downloadAnchorNode.click();
            downloadAnchorNode.remove();
            showToast(`Exportada página ${currentPage} en JSON`, 'success');
        }

        function setQuickFilter(filterKey) {
            activeFilter = filterKey;
            document.querySelectorAll('.quick-filter-pill').forEach(btn => {
                btn.classList.remove('bg-gray-900', 'text-white', 'dark:bg-white', 'dark:text-gray-900', 'shadow-sm', 'border-transparent');
                btn.classList.add('bg-white/70', 'dark:bg-darkbase-900/70', 'text-gray-600', 'dark:text-gray-300', 'border-gray-200/80', 'dark:border-gray-700');
            });
            const activeBtn = document.getElementById('pill-' + filterKey);
            if (activeBtn) {
                activeBtn.classList.remove('bg-white/70', 'dark:bg-darkbase-900/70', 'text-gray-600', 'dark:text-gray-300', 'border-gray-200/80', 'dark:border-gray-700');
                activeBtn.classList.add('bg-gray-900', 'text-white', 'dark:bg-white', 'dark:text-gray-900', 'shadow-sm', 'border-transparent');
            }
            applyFiltersAndRender();
        }

        function updateFilterCounts(analyzedItems) {
            const counts = {
                all: analyzedItems.length,
                premium: analyzedItems.filter(x => x.meta.isSubActive).length,
                ex: analyzedItems.filter(x => x.meta.isExSubscriber).length,
                diet: analyzedItems.filter(x => x.meta.hasActiveDietPlan).length,
                recent: analyzedItems.filter(x => x.meta.lastOpen && x.meta.lastOpen.isRecent24h).length,
                incomplete: analyzedItems.filter(x => x.meta.isRegistroIncompleto).length
            };

            Object.keys(counts).forEach(k => {
                const badgeEl = document.getElementById('count-pill-' + k);
                if (badgeEl) badgeEl.innerText = counts[k];
            });
        }

        function applyFiltersAndRender() {
            const tbody = document.getElementById('customersTableBody');
            const query = (document.getElementById('localSearchInput')?.value || '').trim().toLowerCase();

            const analyzed = allCustomersData.map((user, origIdx) => ({
                user,
                origIdx,
                meta: analyzeCustomer(user)
            }));

            updateFilterCounts(analyzed);

            const filtered = analyzed.filter(({ user, meta }) => {
                if (activeFilter === 'premium' && !meta.isSubActive) return false;
                if (activeFilter === 'ex' && !meta.isExSubscriber) return false;
                if (activeFilter === 'diet' && !meta.hasActiveDietPlan) return false;
                if (activeFilter === 'recent' && !(meta.lastOpen && meta.lastOpen.isRecent24h)) return false;
                if (activeFilter === 'incomplete' && !meta.isRegistroIncompleto) return false;

                if (query !== '') {
                    const haystack = [
                        meta.rawNombre,
                        meta.rawEmail,
                        meta.locale.countryFull,
                        meta.locale.countryShort,
                        user.nombre_membresia || '',
                        meta.planCycleLabel
                    ].join(' ').toLowerCase();
                    if (!haystack.includes(query)) return false;
                }

                return true;
            });

            const filterStatusEl = document.getElementById('visibleRowsCounter');
            if (filterStatusEl) {
                filterStatusEl.innerText = `Mostrando ${filtered.length} de ${analyzed.length} en esta página`;
            }

            if (filtered.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-14 text-gray-500 dark:text-gray-400">
                            <i class="ph ph-funnel-x text-4xl block mb-2 opacity-60 mx-auto"></i>
                            <p class="text-sm font-bold">No hay héroes que coincidan con este filtro en la página actual.</p>
                            <button type="button" onclick="document.getElementById('localSearchInput').value=''; setQuickFilter('all');" class="mt-3 px-3.5 py-1.5 bg-calori-600 text-white rounded-lg text-xs font-bold hover:bg-calori-700 transition-colors">
                                Limpiar filtros
                            </button>
                        </td>
                    </tr>
                `;
                return;
            }

            let html = '';

            filtered.forEach(({ user, origIdx, meta }) => {
                // =========================================================
                // COLUMNA 1: HÉROE (Avatar + Dot de Estado + Nombre + Email/Relay)
                // =========================================================
                const initialSafe = escapeHtml(meta.rawNombre.charAt(0).toUpperCase() || 'H');
                const nombreSafe = escapeHtml(meta.rawNombre);
                const fullEmailSafe = escapeHtml(meta.rawEmail);

                const statusDotCls = meta.isAccountActive
                    ? 'bg-emerald-500'
                    : 'bg-red-500';
                const statusTitle = meta.isAccountActive
                    ? 'Cuenta Activa'
                    : `Estado: ${escapeHtml(user.estado_cuenta || 'Inactivo')}`;

                let statusExceptionBadge = '';
                if (!meta.isAccountActive) {
                    statusExceptionBadge = `<span class="px-1.5 py-0.5 bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400 rounded text-[10px] font-bold border border-red-200 dark:border-red-800">${escapeHtml(user.estado_cuenta || 'Inactivo')}</span>`;
                }

                let incompleteChip = '';
                if (meta.isRegistroIncompleto) {
                    incompleteChip = `<span class="px-1.5 py-0.5 bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 rounded text-[9px] font-bold uppercase tracking-wide border border-orange-200 dark:border-orange-800">Incompleto</span>`;
                }

                let emailDisplayHtml = '';
                if (meta.isAppleRelay) {
                    const shortPrefix = meta.emailPrefix.length > 14
                        ? escapeHtml(meta.emailPrefix.substring(0, 12)) + '…'
                        : escapeHtml(meta.emailPrefix);
                    emailDisplayHtml = `
                        <span class="text-xs text-gray-500 dark:text-gray-400 font-mono" title="${fullEmailSafe}">${shortPrefix}</span>
                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 bg-gray-200/70 dark:bg-gray-800 text-gray-600 dark:text-gray-400 rounded text-[10px] font-semibold border border-gray-300/60 dark:border-gray-700" title="${fullEmailSafe}">
                            <i class="ph-fill ph-apple-logo text-[10px]"></i>Relay
                        </span>
                    `;
                } else {
                    emailDisplayHtml = `<span class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[190px]" title="${fullEmailSafe}">${fullEmailSafe || 'Sin correo'}</span>`;
                }

                const copyBtnHtml = meta.rawEmail
                    ? `<button type="button" onclick="copyCustomerEmail(event, ${origIdx})" class="p-1 text-gray-400 hover:text-calori-600 dark:hover:text-calori-400 rounded transition-colors" title="Copiar correo: ${fullEmailSafe}"><i class="ph ph-copy text-xs"></i></button>`
                    : '';

                // =========================================================
                // COLUMNA 2: PERFIL Y REGIÓN (Género/Edad + País/Idioma)
                // =========================================================
                let genderIconHtml = '<span class="text-xs text-gray-400">—</span>';
                if (user.genero) {
                    const gLower = String(user.genero).toLowerCase();
                    const gSafe = escapeHtml(user.genero);
                    if (gLower === 'mujer' || gLower === 'femenino' || gLower === 'f') {
                        genderIconHtml = `<span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-800" title="${gSafe}"><i class="ph-bold ph-gender-female text-xs"></i></span>`;
                    } else if (gLower === 'hombre' || gLower === 'masculino' || gLower === 'm') {
                        genderIconHtml = `<span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800" title="${gSafe}"><i class="ph-bold ph-gender-male text-xs"></i></span>`;
                    } else {
                        genderIconHtml = `<span class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-[10px] font-bold">${gSafe}</span>`;
                    }
                }

                const ageTextHtml = meta.ageNum !== null
                    ? `<span class="text-xs font-bold text-gray-800 dark:text-gray-200">${meta.ageNum} años</span>`
                    : (user.genero ? '' : '');

                let regionLineHtml = '<span class="text-[11px] text-gray-400 dark:text-gray-600">Sin región</span>';
                if (meta.locale.hasLocale) {
                    const flagPart = meta.locale.flag ? `<span class="mr-1 text-sm leading-none">${meta.locale.flag}</span>` : '';
                    const langPart = meta.locale.langCodeUpper ? ` <span class="text-gray-400 dark:text-gray-500">· ${meta.locale.langCodeUpper}</span>` : '';
                    regionLineHtml = `<div class="flex items-center text-[11px] text-gray-600 dark:text-gray-400 font-medium" title="${meta.locale.countryFull} — ${meta.locale.langFull}">${flagPart}<span>${meta.locale.countryShort}</span>${langPart}</div>`;
                }

                // =========================================================
                // COLUMNA 3: BIOMETRÍA (Peso/Altura + IMC + Actividad)
                // =========================================================
                let bioColHtml = '<span class="text-xs text-gray-300 dark:text-gray-700 select-none">—</span>';
                if (user.peso || user.altura_cm || meta.bmiInfo || user.nivel_actividad) {
                    const pesoStr = user.peso ? `${escapeHtml(user.peso)} kg` : '—';
                    const alturaStr = user.altura_cm ? `${escapeHtml(user.altura_cm)} cm` : '—';
                    const metricsLine = (user.peso || user.altura_cm)
                        ? `<span class="text-xs font-bold text-gray-800 dark:text-gray-200">${pesoStr} <span class="text-gray-400 font-normal">·</span> ${alturaStr}</span>`
                        : '';

                    const bmiPill = meta.bmiInfo
                        ? `<span class="px-1.5 py-0.5 rounded text-[10px] font-bold border ${meta.bmiInfo.cls}" title="IMC: ${meta.bmiInfo.num}">${meta.bmiInfo.text} · ${meta.bmiInfo.num}</span>`
                        : '';

                    let actLine = '';
                    if (user.nivel_actividad) {
                        const aLower = String(user.nivel_actividad).toLowerCase();
                        let dotColor = 'bg-gray-400';
                        if (aLower.includes('sedentario')) dotColor = 'bg-red-500';
                        else if (aLower.includes('ligero') || aLower.includes('poco')) dotColor = 'bg-orange-400';
                        else if (aLower.includes('moderado')) dotColor = 'bg-yellow-400';
                        else if (aLower.includes('muy activo') || aLower.includes('vigoroso')) dotColor = 'bg-emerald-500';
                        else if (aLower.includes('activo')) dotColor = 'bg-lime-500';

                        actLine = `
                            <div class="flex items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 font-medium">
                                <span class="w-1.5 h-1.5 rounded-full ${dotColor}"></span>
                                <span>${escapeHtml(user.nivel_actividad)}</span>
                            </div>
                        `;
                    }

                    bioColHtml = `
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                ${metricsLine}
                                ${bmiPill}
                            </div>
                            ${actLine}
                        </div>
                    `;
                }

                // =========================================================
                // COLUMNA 4: MEMBRESÍA Y SUSCRIPCIÓN (Fusión estilo Stripe)
                // =========================================================
                let subMergedHtml = '';

                if (meta.isSubActive) {
                    // 1. Badge principal Premium / Familiar
                    let tierBadge = '';
                    if (user.nombre_membresia === 'Familiar') {
                        tierBadge = '<span class="inline-flex items-center px-2 py-0.5 bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-md text-xs font-bold border border-purple-200 dark:border-purple-800"><i class="ph-fill ph-users mr-1"></i>Familiar</span>';
                    } else {
                        const tierName = escapeHtml(user.nombre_membresia && user.nombre_membresia !== 'Free' ? user.nombre_membresia : 'Premium');
                        tierBadge = `<span class="inline-flex items-center px-2 py-0.5 bg-calori-100 dark:bg-calori-900/30 text-calori-700 dark:text-calori-400 rounded-md text-xs font-bold border border-calori-200 dark:border-calori-800"><i class="ph-fill ph-crown mr-1"></i>${tierName}</span>`;
                    }

                    // 2. Plan Anual / Mensual / VIP Manual
                    let cycleChip = '';
                    if (meta.planCycleLabel) {
                        const cycleStyle = meta.isVipManual
                            ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700';
                        const starIcon = meta.isVipManual ? '<i class="ph-fill ph-star mr-1"></i>' : '';
                        cycleChip = `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border ${cycleStyle}">${starIcon}${meta.planCycleLabel}</span>`;
                    }

                    // 3. Trial 7d ($0) [#ADD8E6] vs Pagada [#98FB98]
                    let paymentChip = '';
                    if (meta.isTrial) {
                        paymentChip = '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold border bg-[#ADD8E6]/60 text-sky-950 border-[#ADD8E6] dark:bg-[#ADD8E6]/20 dark:text-[#ADD8E6] dark:border-[#ADD8E6]/40"><i class="ph-fill ph-clock-countdown mr-1"></i>Trial 7d ($0)</span>';
                    } else if (meta.isPaidSub && ['apple_iap', 'stripe', 'google_play'].includes(meta.gateway)) {
                        paymentChip = '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold border bg-[#98FB98]/70 text-green-950 border-[#5BC85B] dark:bg-[#98FB98]/15 dark:text-[#98FB98] dark:border-[#98FB98]/40"><i class="ph-fill ph-check-circle mr-1"></i>Pagada</span>';
                    }

                    // 4. Alertas doradas (#FFD700) sin quitar el badge Premium
                    let goldenAlerts = '';
                    if (meta.isAutoRenewCanceled) {
                        goldenAlerts += '<span class="inline-flex items-center w-fit px-2 py-0.5 rounded-md text-[10px] font-extrabold border bg-[#FFD700]/35 text-amber-950 border-[#FFD700] dark:bg-[#FFD700]/15 dark:text-[#FFD700] dark:border-[#FFD700]/40"><i class="ph-fill ph-calendar-x mr-1"></i>Renovación cancelada</span>';
                    }
                    if (meta.rawStatus === 'past_due') {
                        goldenAlerts += '<span class="inline-flex items-center w-fit px-2 py-0.5 rounded-md text-[10px] font-extrabold border bg-[#FFD700]/35 text-amber-950 border-[#FFD700] dark:bg-[#FFD700]/15 dark:text-[#FFD700] dark:border-[#FFD700]/40"><i class="ph-fill ph-warning mr-1"></i>En periodo de gracia</span>';
                    }

                    // 5. Fechas Inicio y Fin/Vence
                    const startStr = formatShortDate(user.subscription_started_at);
                    const endStr = formatShortDate(user.subscription_expires_at);
                    const endWord = meta.isAutoRenewCanceled ? 'Vence:' : 'Fin:';
                    const datesLine = (user.subscription_started_at || user.subscription_expires_at)
                        ? `<span class="text-[11px] text-gray-500 dark:text-gray-400"><strong class="text-gray-700 dark:text-gray-300">Inicio:</strong> ${startStr} <span class="mx-1 text-gray-300 dark:text-gray-600">·</span> <strong class="text-gray-700 dark:text-gray-300">${endWord}</strong> ${endStr}</span>`
                        : '';

                    subMergedHtml = `
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                ${tierBadge}
                                ${cycleChip}
                                ${paymentChip}
                            </div>
                            ${goldenAlerts ? `<div class="flex items-center gap-1.5 flex-wrap">${goldenAlerts}</div>` : ''}
                            ${datesLine}
                        </div>
                    `;
                } else if (meta.isExSubscriber) {
                    // Usuario Free con historial previo (Ex-Trial o Ex-Premium) en gris suave (#A9A9A9)
                    const exLabel = meta.isTrial ? 'Ex-Trial' : 'Ex-Premium';
                    const histStart = formatShortDate(user.subscription_started_at);
                    const histEnd = formatShortDate(user.subscription_expires_at);
                    const histEndWord = (meta.subStatus === 'canceled' || meta.rawStatus === 'canceled') ? 'Canceló:' : 'Expiró:';

                    subMergedHtml = `
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-md text-xs font-bold border border-blue-100 dark:border-blue-800">Free</span>
                                <span class="px-1.5 py-0.5 bg-gray-100/80 dark:bg-gray-800/80 text-[#A9A9A9] rounded text-[10px] font-bold border border-gray-200 dark:border-gray-700">${exLabel}</span>
                            </div>
                            <span class="text-[11px] text-[#A9A9A9] font-medium">
                                <strong class="font-bold text-[#A9A9A9]">Inicio:</strong> ${histStart} <span class="mx-0.5">·</span> <strong class="font-bold text-[#A9A9A9]">${histEndWord}</strong> ${histEnd}
                            </span>
                        </div>
                    `;
                } else {
                    // Usuario Free puro sin historial (Cero ruido visual de Inicio: N/A / Fin: N/A)
                    const freeName = (!user.nombre_membresia || user.nombre_membresia === 'Free')
                        ? 'Free'
                        : escapeHtml(user.nombre_membresia);
                    subMergedHtml = `<span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-md text-xs font-bold border border-blue-100 dark:border-blue-800">${freeName}</span>`;
                }

                // =========================================================
                // COLUMNA 5: PLAN ALIMENTICIO (Gestión por excepción)
                // =========================================================
                let dietColHtml = '<span class="text-xs text-gray-300 dark:text-gray-700 font-medium select-none">—</span>';
                if (meta.hasActiveDietPlan) {
                    const dietEnd = formatShortDate(user.plan_alimentario_fecha_fin);
                    dietColHtml = `
                        <div class="flex flex-col gap-0.5">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 rounded-md text-xs font-bold border border-emerald-200 dark:border-emerald-800 w-fit">
                                <i class="ph-fill ph-bowl-food"></i>Plan Activo
                            </span>
                            <span class="text-[10px] text-gray-500 dark:text-gray-400 font-medium">Fin: ${dietEnd}</span>
                        </div>
                    `;
                }

                // =========================================================
                // COLUMNA 6: REGISTRO (2 líneas limpias)
                // =========================================================
                let regColHtml = '<span class="text-xs text-gray-400">—</span>';
                if (meta.regParts) {
                    regColHtml = `
                        <div class="flex flex-col">
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">${meta.regParts.datePart}</span>
                            <span class="text-[11px] text-gray-400 dark:text-gray-500">${meta.regParts.timePart}</span>
                        </div>
                    `;
                }

                // =========================================================
                // COLUMNA 7: ÚLTIMA APERTURA (Tiempo relativo + Fecha exacta)
                // =========================================================
                let openColHtml = '<span class="text-xs text-gray-300 dark:text-gray-700 select-none">—</span>';
                if (meta.lastOpen) {
                    const relColor = meta.lastOpen.isRecent24h
                        ? 'text-[#5BC85B] dark:text-[#98FB98] font-bold'
                        : 'text-gray-700 dark:text-gray-300 font-semibold';
                    const pulseDot = meta.lastOpen.isVeryRecent
                        ? '<span class="w-1.5 h-1.5 rounded-full bg-[#5BC85B] dark:bg-[#98FB98] animate-pulse mr-1.5"></span>'
                        : '';

                    openColHtml = `
                        <div class="flex flex-col" title="${meta.lastOpen.parts.full}">
                            <div class="flex items-center text-xs ${relColor}">
                                ${pulseDot}<span>${meta.lastOpen.label}</span>
                            </div>
                            <span class="text-[11px] text-gray-400 dark:text-gray-500">${meta.lastOpen.parts.compactFull}</span>
                        </div>
                    `;
                }

                const rowCssClass = meta.isRegistroIncompleto
                    ? "border-b border-gray-200/80 dark:border-gray-800 bg-gray-100/60 dark:bg-gray-900/50 hover:bg-gray-200/60 dark:hover:bg-gray-800/70 transition-colors cursor-pointer"
                    : "border-b border-gray-100 dark:border-gray-800/80 hover:bg-calori-50/40 dark:hover:bg-gray-800/50 transition-colors cursor-pointer";

                html += `
                    <tr onclick="openCustomerDrawer(${origIdx})" class="${rowCssClass}">
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <div class="relative shrink-0">
                                    <div class="w-9 h-9 rounded-full bg-calori-100 dark:bg-calori-900/50 flex items-center justify-center text-calori-700 dark:text-calori-400 font-bold text-sm border border-calori-200/60 dark:border-calori-800/60">
                                        ${initialSafe}
                                    </div>
                                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full ${statusDotCls} border-2 border-white dark:border-darkbase-950" title="${statusTitle}"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <p class="text-sm font-bold text-gray-900 dark:text-white truncate max-w-[190px]">${nombreSafe}</p>
                                        ${statusExceptionBadge}
                                        ${incompleteChip}
                                    </div>
                                    <div class="flex items-center gap-1 mt-0.5">
                                        ${emailDisplayHtml}
                                        ${copyBtnHtml}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-1.5">
                                    ${genderIconHtml}
                                    ${ageTextHtml}
                                </div>
                                ${regionLineHtml}
                            </div>
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            ${bioColHtml}
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            ${subMergedHtml}
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            ${dietColHtml}
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            ${regColHtml}
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            ${openColHtml}
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
        }

        // =========================================================
        // SLIDE-OVER DRAWER: EXPEDIENTE COMPLETO DEL HÉROE
        // =========================================================
        function openCustomerDrawer(origIdx) {
            const user = allCustomersData[origIdx];
            if (!user) return;

            const meta = analyzeCustomer(user);
            const drawer = document.getElementById('customerDrawer');
            const body = document.getElementById('drawerContentBody');

            const initialSafe = escapeHtml(meta.rawNombre.charAt(0).toUpperCase() || 'H');
            const nombreSafe = escapeHtml(meta.rawNombre);
            const emailSafe = escapeHtml(meta.rawEmail || 'Sin correo');

            const accountBadge = meta.isAccountActive
                ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 text-xs font-bold border border-emerald-200 dark:border-emerald-800">Cuenta Activa</span>'
                : `<span class="px-2.5 py-0.5 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 text-xs font-bold border border-red-200 dark:border-red-800">${escapeHtml(user.estado_cuenta || 'Inactivo')}</span>`;

            const subStartFull = splitDateParts(user.subscription_started_at)?.full || 'N/A';
            const subExpFull = splitDateParts(user.subscription_expires_at)?.full || 'N/A';
            const regFull = meta.regParts?.full || 'N/A';
            const openFull = meta.lastOpen ? `${meta.lastOpen.parts.full} (${meta.lastOpen.label})` : 'Sin registro';
            const loginFull = splitDateParts(user.fecha_ultimo_login || user.ultima_sesion)?.full || 'Gestionado en PostHog';
            const dobFormatted = formatShortDate(user.fecha_nacimiento);

            const autoRenewText = meta.hasAutoRenewFlag
                ? (meta.isAutoRenewCanceled ? 'Cancelada en iOS (0)' : 'Activa (1)')
                : 'N/A';

            const trialText = (user.subscription_is_trial !== null && user.subscription_is_trial !== undefined && user.subscription_is_trial !== '')
                ? (meta.isTrial ? 'Sí — Trial 7 días ($0)' : 'No — Suscripción Pagada')
                : 'N/A';

            let subHeaderSummary = 'Free (Sin suscripción histórica)';
            if (meta.isSubActive) {
                subHeaderSummary = `${escapeHtml(user.nombre_membresia || 'Premium')} ${meta.planCycleLabel ? '· ' + meta.planCycleLabel : ''}`;
            } else if (meta.isExSubscriber) {
                subHeaderSummary = `Free (${meta.isTrial ? 'Ex-Trial' : 'Ex-Premium'})`;
            }

            body.innerHTML = `
                <!-- Perfil Cabecera -->
                <div class="flex items-start gap-4 pb-5 border-b border-gray-200 dark:border-gray-800">
                    <div class="w-14 h-14 rounded-2xl bg-calori-100 dark:bg-calori-900/50 flex items-center justify-center text-calori-700 dark:text-calori-400 font-black text-xl border border-calori-200 dark:border-calori-800 shrink-0">
                        ${initialSafe}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h4 class="text-lg font-bold text-gray-900 dark:text-white leading-tight">${nombreSafe}</h4>
                            ${accountBadge}
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2 p-2 rounded-xl bg-gray-100/80 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700">
                            <span class="text-xs font-mono text-gray-700 dark:text-gray-300 break-all">${emailSafe}</span>
                            <button type="button" onclick="copyCustomerEmail(event, ${origIdx})" class="px-2.5 py-1 bg-white dark:bg-darkbase-900 text-gray-700 dark:text-gray-200 hover:text-calori-600 rounded-lg text-xs font-bold border border-gray-200 dark:border-gray-700 shrink-0 flex items-center gap-1 transition-colors">
                                <i class="ph ph-copy"></i> Copiar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Bloque Membresía y Suscripción -->
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-darkbase-800/70 border border-gray-200 dark:border-gray-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <h5 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                            <i class="ph-fill ph-crown text-amber-500 text-sm"></i> Membresía y Suscripción
                        </h5>
                        <span class="text-xs font-bold text-calori-600 dark:text-calori-400">${subHeaderSummary}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Product ID</span>
                            <span class="font-mono text-gray-800 dark:text-gray-200 break-all">${escapeHtml(user.subscription_product_id || 'N/A')}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Pasarela (Gateway)</span>
                            <span class="font-mono text-gray-800 dark:text-gray-200">${escapeHtml(user.subscription_gateway || 'N/A')}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Estado / Raw Status</span>
                            <span class="font-mono text-gray-800 dark:text-gray-200">${escapeHtml(user.subscription_status || 'N/A')} / ${escapeHtml(user.subscription_raw_status || 'N/A')}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Auto-Renovación</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${autoRenewText}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Modalidad Trial</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${trialText}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Inicio Suscripción</span>
                            <span class="text-gray-800 dark:text-gray-200">${subStartFull}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Expiración / Corte</span>
                            <span class="text-gray-800 dark:text-gray-200">${subExpFull}</span>
                        </div>
                    </div>
                </div>

                <!-- Bloque Biometría y Demografía -->
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-darkbase-800/70 border border-gray-200 dark:border-gray-800 space-y-3">
                    <h5 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                        <i class="ph-fill ph-heartbeat text-pink-500 text-sm"></i> Biometría y Perfil
                    </h5>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Género</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${escapeHtml(user.genero || 'No especificado')}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Edad / Nacimiento</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${meta.ageNum !== null ? meta.ageNum + ' años (' + dobFormatted + ')' : 'N/A'}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">País</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${meta.locale.flag} ${meta.locale.countryFull}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Idioma</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${meta.locale.langFull} (${escapeHtml(user.lenguaje_preferido || 'N/A')})</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Peso y Estatura</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${user.peso ? escapeHtml(user.peso) + ' kg' : '—'} · ${user.altura_cm ? escapeHtml(user.altura_cm) + ' cm' : '—'}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">IMC Calculado</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${meta.bmiInfo ? meta.bmiInfo.num + ' (' + meta.bmiInfo.text + ')' : 'N/A'}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-gray-400 block text-[10px] uppercase font-bold">Nivel de Actividad</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${escapeHtml(user.nivel_actividad || 'No especificado')}</span>
                        </div>
                    </div>
                </div>

                <!-- Bloque Nutrición y Actividad -->
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-darkbase-800/70 border border-gray-200 dark:border-gray-800 space-y-3">
                    <h5 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                        <i class="ph-fill ph-clock-counter-clockwise text-calori-500 text-sm"></i> Nutrición y Retención
                    </h5>
                    <div class="grid grid-cols-1 gap-2.5 text-xs">
                        <div class="flex justify-between">
                            <span class="text-gray-400 font-bold">Plan Alimenticio:</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${meta.hasActiveDietPlan ? 'Activo (Fin: ' + formatShortDate(user.plan_alimentario_fecha_fin) + ')' : 'Sin plan activo'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400 font-bold">Fecha de Registro:</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${regFull}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400 font-bold">Última Apertura App:</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">${openFull}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400 font-bold">Último Login (BD):</span>
                            <span class="text-gray-500 dark:text-gray-400">${loginFull}</span>
                        </div>
                    </div>
                </div>
            `;

            drawer.classList.remove('hidden');
        }

        function closeCustomerDrawer() {
            document.getElementById('customerDrawer')?.classList.add('hidden');
        }

        function changePage(delta) {
            const newPage = currentPage + delta;
            if (newPage >= 1 && newPage <= totalPages) {
                loadCustomers(newPage);
            }
        }

        async function loadCustomers(page = 1) {
            const tbody = document.getElementById('customersTableBody');
            const loader = document.getElementById('tableLoader');
            const counter = document.getElementById('totalCounter');
            const exportBtn = document.getElementById('exportBtn');
            const tableCont = document.getElementById('tableContainer');
            const filterBar = document.getElementById('quickFilterBar');

            loader.classList.remove('hidden');
            tableCont.classList.add('hidden');
            filterBar.classList.add('hidden');
            exportBtn.classList.add('hidden');

            try {
                const res = await fetch(`ajax_analytics.php?action=customers&page=${page}`);
                const json = await res.json();

                if (json.success && json.data) {
                    const payload = json.data;
                    const users = payload.data || [];
                    const pag = payload.pagination;
                    const stats = payload.summary_stats;

                    allCustomersData = users;

                    if (pag) {
                        currentPage = pag.current_page;
                        totalPages = pag.total_pages;
                        document.getElementById('pageIndicator').innerText = `Página ${currentPage} de ${totalPages}`;
                        document.getElementById('prevBtn').disabled = (currentPage === 1);
                        document.getElementById('nextBtn').disabled = (currentPage === totalPages);
                        counter.innerText = (pag.total_records || users.length).toLocaleString();
                    } else {
                        counter.innerText = users.length.toLocaleString();
                    }

                    if (stats) {
                        document.getElementById('val-incompletos').innerText = (stats.usuarios_registro_incompleto || 0).toLocaleString();
                        document.getElementById('val-unica').innerText = (stats.usuarios_sesion_unica || 0).toLocaleString();
                    }

                    exportBtn.classList.remove('hidden');
                    filterBar.classList.remove('hidden');
                    applyFiltersAndRender();
                } else {
                    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-red-500 font-bold">No se pudieron cargar los datos de clientes.</td></tr>`;
                }
            } catch (error) {
                console.error("Error al cargar clientes:", error);
                tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-red-500 font-bold">Error de conexión con Hermes.</td></tr>`;
            } finally {
                loader.classList.add('hidden');
                tableCont.classList.remove('hidden');
            }
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeCustomerDrawer();
        });

        document.addEventListener('DOMContentLoaded', () => loadCustomers(1));
    </script>
<?php
$extraScripts = ob_get_clean();

require_once __DIR__ . '/includes/header.php';
?>

    <div class="absolute top-[-10%] left-[20%] w-96 h-96 bg-green-200 rounded-full mix-blend-multiply filter blur-3xl opacity-40 animate-pulse pointer-events-none"></div>
    <div class="absolute bottom-[-10%] right-[10%] w-[500px] h-[500px] bg-blue-200 rounded-full mix-blend-multiply filter blur-3xl opacity-40 animate-pulse pointer-events-none" style="animation-delay: 2s;"></div>

    <!-- Toast Global -->
    <div id="globalToast" class="fixed top-8 left-1/2 transform -translate-x-1/2 z-[250] hidden items-center px-5 py-3 rounded-2xl shadow-2xl transition-all duration-300 translate-y-full opacity-0">
        <i id="toastIcon" class=""></i>
        <span id="toastText" class="text-white font-bold text-sm tracking-wide"></span>
    </div>

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden z-10 relative">
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 flex flex-col">
            
            <!-- Cabecera y KPIs Globales -->
            <div class="mb-5 flex flex-col xl:flex-row xl:items-center justify-between gap-4 shrink-0 relative z-40">
                
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Reporte de Clientes</h1>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Directorio maestro de héroes registrados. Haz clic en cualquier fila para abrir su expediente.</p>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-700 px-3.5 py-2 rounded-xl backdrop-blur-sm shadow-sm flex items-center gap-2.5">
                            <i class="ph ph-users text-green-600 dark:text-green-400 text-xl"></i>
                            <div class="flex flex-col">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Total</span>
                                <span id="totalCounter" class="text-lg font-black text-gray-800 dark:text-white leading-none mt-0.5">--</span>
                            </div>
                        </div>

                        <div class="group relative bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-700 px-3.5 py-2 rounded-xl backdrop-blur-sm shadow-sm flex items-center gap-2.5 cursor-help">
                            <i class="ph ph-user-minus text-orange-500 text-xl"></i>
                            <div class="flex flex-col">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Incompletos</span>
                                <span id="val-incompletos" class="text-lg font-black text-gray-800 dark:text-white leading-none mt-0.5">--</span>
                            </div>
                            <div class="absolute top-full left-1/2 -translate-x-1/2 mt-3 w-64 p-3 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs text-center rounded-xl shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-[100] font-medium pointer-events-none">
                                Clientes que iniciaron el registro pero no completaron su perfil inicial.
                                <div class="absolute bottom-full left-1/2 -translate-x-1/2 border-8 border-transparent border-b-gray-900 dark:border-b-gray-100"></div>
                            </div>
                        </div>

                        <div class="group relative bg-white/70 dark:bg-darkbase-900/70 border border-white/50 dark:border-gray-700 px-3.5 py-2 rounded-xl backdrop-blur-sm shadow-sm flex items-center gap-2.5 cursor-help">
                            <i class="ph ph-user-focus text-blue-500 text-xl"></i>
                            <div class="flex flex-col">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Sesión Única</span>
                                <span id="val-unica" class="text-lg font-black text-gray-800 dark:text-white leading-none mt-0.5">--</span>
                            </div>
                            <div class="absolute top-full left-1/2 -translate-x-1/2 mt-3 w-64 p-3 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs text-center rounded-xl shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-[100] font-medium pointer-events-none">
                                Clientes que completaron el registro pero solo abrieron la app ese primer día.
                                <div class="absolute bottom-full left-1/2 -translate-x-1/2 border-8 border-transparent border-b-gray-900 dark:border-b-gray-100"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center gap-2.5">
                    <button onclick="loadCustomers(currentPage)" class="p-2.5 bg-white/80 dark:bg-darkbase-900/80 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors shadow-sm" title="Refrescar página">
                        <i class="ph ph-arrows-clockwise font-bold"></i>
                    </button>
                    <button id="exportBtn" onclick="exportToJSON()" class="hidden flex items-center gap-2 px-4 py-2.5 bg-gray-900 dark:bg-white text-white dark:text-gray-900 rounded-xl text-xs font-bold hover:bg-gray-800 dark:hover:bg-gray-100 transition-all shadow-lg shadow-gray-900/10 dark:shadow-white/5">
                        <i class="ph ph-download-simple text-sm"></i>
                        Exportar JSON
                    </button>
                </div>
            </div>

            <!-- Barra de Exploración Instantánea (Pills + Buscador Local) -->
            <div id="quickFilterBar" class="hidden mb-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" id="pill-all" onclick="setQuickFilter('all')" class="quick-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold border border-transparent transition-all bg-gray-900 text-white dark:bg-white dark:text-gray-900 shadow-sm flex items-center gap-1.5">
                        <span>Todos</span>
                        <span id="count-pill-all" class="px-1.5 py-0.2 rounded-md bg-white/20 dark:bg-black/10 text-[10px]">0</span>
                    </button>
                    <button type="button" id="pill-premium" onclick="setQuickFilter('premium')" class="quick-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold border border-gray-200/80 dark:border-gray-700 transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300 flex items-center gap-1.5 hover:border-calori-400">
                        <i class="ph-fill ph-crown text-amber-500"></i>
                        <span>Premium / Trial</span>
                        <span id="count-pill-premium" class="px-1.5 py-0.2 rounded-md bg-gray-200/70 dark:bg-gray-800 text-[10px]">0</span>
                    </button>
                    <button type="button" id="pill-ex" onclick="setQuickFilter('ex')" class="quick-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold border border-gray-200/80 dark:border-gray-700 transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300 flex items-center gap-1.5 hover:border-calori-400">
                        <i class="ph ph-clock-counter-clockwise text-gray-400"></i>
                        <span>Ex-Trial / Ex-Premium</span>
                        <span id="count-pill-ex" class="px-1.5 py-0.2 rounded-md bg-gray-200/70 dark:bg-gray-800 text-[10px]">0</span>
                    </button>
                    <button type="button" id="pill-diet" onclick="setQuickFilter('diet')" class="quick-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold border border-gray-200/80 dark:border-gray-700 transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300 flex items-center gap-1.5 hover:border-calori-400">
                        <i class="ph-fill ph-bowl-food text-emerald-500"></i>
                        <span>Plan Activo</span>
                        <span id="count-pill-diet" class="px-1.5 py-0.2 rounded-md bg-gray-200/70 dark:bg-gray-800 text-[10px]">0</span>
                    </button>
                    <button type="button" id="pill-recent" onclick="setQuickFilter('recent')" class="quick-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold border border-gray-200/80 dark:border-gray-700 transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300 flex items-center gap-1.5 hover:border-calori-400">
                        <i class="ph-fill ph-lightning text-calori-500"></i>
                        <span>Activos 24h</span>
                        <span id="count-pill-recent" class="px-1.5 py-0.2 rounded-md bg-gray-200/70 dark:bg-gray-800 text-[10px]">0</span>
                    </button>
                    <button type="button" id="pill-incomplete" onclick="setQuickFilter('incomplete')" class="quick-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold border border-gray-200/80 dark:border-gray-700 transition-all bg-white/70 dark:bg-darkbase-900/70 text-gray-600 dark:text-gray-300 flex items-center gap-1.5 hover:border-calori-400">
                        <i class="ph ph-warning-circle text-orange-500"></i>
                        <span>Incompletos</span>
                        <span id="count-pill-incomplete" class="px-1.5 py-0.2 rounded-md bg-gray-200/70 dark:bg-gray-800 text-[10px]">0</span>
                    </button>
                </div>

                <div class="relative w-full lg:w-72">
                    <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="localSearchInput" oninput="applyFiltersAndRender()" placeholder="Filtrar nombre, correo o país..." class="w-full bg-white/80 dark:bg-darkbase-900/80 border border-gray-200 dark:border-gray-700 rounded-xl py-1.5 pl-9 pr-3 text-xs focus:outline-none focus:ring-2 focus:ring-calori-500 dark:text-white shadow-sm">
                </div>
            </div>

            <!-- Loader -->
            <div id="tableLoader" class="flex-1 flex flex-col items-center justify-center">
                <i class="ph ph-spinner animate-spin text-4xl text-calori-500 mb-4"></i>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium">Desencriptando base de datos de Hermes...</p>
            </div>

            <!-- Tabla Compacta de 7 Columnas (Cero Scroll Horizontal en Desktop) -->
            <div id="tableContainer" class="hidden flex-1 bg-white/70 dark:bg-darkbase-950/90 backdrop-blur-lg border border-white/40 dark:border-gray-800 rounded-3xl shadow-sm overflow-hidden flex flex-col relative z-10">
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50/90 dark:bg-darkbase-900/90 sticky top-0 z-10 backdrop-blur-md border-b border-gray-200/80 dark:border-gray-800">
                            <tr>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Héroe</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Perfil y Región</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Biometría</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Membresía y Suscripción</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Plan Alimenticio</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Registro</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Última Apertura</th>
                            </tr>
                        </thead>
                        <tbody id="customersTableBody" class="divide-y divide-gray-100 dark:divide-gray-800/80">
                        </tbody>
                    </table>
                </div>

                <!-- Pie de Paginación -->
                <div class="px-5 py-3.5 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-2 bg-white/50 dark:bg-darkbase-900/50 backdrop-blur-md">
                    <div class="flex items-center gap-3">
                        <span id="pageIndicator" class="text-sm font-bold text-gray-700 dark:text-gray-300">Página 1 de 1</span>
                        <span id="visibleRowsCounter" class="text-xs text-gray-400 dark:text-gray-500 font-medium"></span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button id="prevBtn" onclick="changePage(-1)" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                            <i class="ph ph-caret-left mr-1"></i> Anterior
                        </button>
                        <button id="nextBtn" onclick="changePage(1)" class="px-4 py-2 bg-calori-600 text-white rounded-xl text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed hover:bg-calori-700 transition-colors shadow-lg shadow-calori-600/20">
                            Siguiente <i class="ph ph-caret-right ml-1"></i>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Slide-Over Drawer: Expediente del Héroe -->
    <div id="customerDrawer" class="hidden fixed inset-0 z-[200] overflow-hidden">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity" onclick="closeCustomerDrawer()"></div>
        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div class="w-screen max-w-md bg-white dark:bg-darkbase-900 border-l border-gray-200 dark:border-gray-800 shadow-2xl flex flex-col">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/70 dark:bg-darkbase-950/70">
                    <div class="flex items-center gap-2">
                        <i class="ph-fill ph-identification-card text-calori-600 dark:text-calori-400 text-xl"></i>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Expediente del Héroe</h3>
                    </div>
                    <button type="button" onclick="closeCustomerDrawer()" class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                        <i class="ph ph-x text-lg"></i>
                    </button>
                </div>
                <div id="drawerContentBody" class="flex-1 overflow-y-auto p-6 space-y-5">
                </div>
                <div class="px-6 py-3.5 border-t border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-darkbase-950/70 flex justify-end">
                    <button type="button" onclick="closeCustomerDrawer()" class="px-5 py-2 bg-gray-900 dark:bg-white text-white dark:text-gray-900 rounded-xl text-xs font-bold hover:opacity-90 transition-opacity">
                        Cerrar Expediente
                    </button>
                </div>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>