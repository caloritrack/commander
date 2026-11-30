<?php
// Nombre del archivo: includes/sidebar.php
// Autor: Arturo Enriquez Betancourt con Krillin
// Fecha y Hora: 2026-11-30 17:10:00 CST
// Versión: 1.19 (Incorporación de enlace a Búsquedas Fallidas (IA) dentro del módulo de Alimentación)
// Descripción: Barra de navegación lateral del Portal de Héroes. Presenta una estructura limpia centrada en el Dashboard Nutricional, los catálogos de Alimentación, Auditoría de Búsquedas Fallidas, Reporte de Clientes y Bóveda Legal.

// Detectamos la página actual para marcar la navegación activa
$current_page = basename($_SERVER['PHP_SELF']);

$food_pages = [
    'alimentos_catalog.php',
    'platillos_catalog.php',
    'dietas_catalog.php',
    'planes_v2_catalog.php',
    'unidades_catalog.php',
    'failed_searches.php'
];
$is_food_section = in_array($current_page, $food_pages, true);
?>
    <aside id="main-sidebar" class="w-64 bg-white/80 dark:bg-darkbase-950/80 backdrop-blur-xl border-r border-white/50 dark:border-gray-800 flex flex-col z-20 shadow-[4px_0_24px_rgba(0,0,0,0.02)] transition-all duration-300">
        <div class="h-20 flex items-center px-6 border-b border-gray-100/50 dark:border-gray-800">
            <div class="w-8 h-8 flex items-center justify-center mr-3 shrink-0">
                <img src="assets/img/caloritrack-Logo-120-x-120-transparente.png" alt="Logo" class="w-full h-full object-contain">
            </div>
            <span class="text-xl font-bold tracking-tight text-gray-900 dark:text-white sidebar-header-text">CaloriTrack</span>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1.5">
            
            <a href="dashboard.php" class="nav-item flex items-center px-3 py-2.5 rounded-xl font-medium transition-colors <?php echo ($current_page == 'dashboard.php') ? 'bg-calori-50 dark:bg-calori-900/30 text-calori-600 dark:text-calori-400 font-bold' : 'text-gray-600 dark:text-gray-400 hover:bg-calori-50 dark:hover:bg-calori-900/20'; ?>">
                <i class="ph ph-chart-pie-slice text-xl mr-3"></i>
                <span class="nav-label">Dashboard Nutricional</span>
            </a>

            <div>
                <button onclick="toggleSubmenu('submenu-food', 'icon-food')" class="nav-item w-full flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition-colors focus:outline-none <?php echo $is_food_section ? 'text-calori-600 dark:text-calori-400 font-bold bg-calori-50/50 dark:bg-calori-900/10' : 'text-gray-600 dark:text-gray-400 hover:bg-calori-50 dark:hover:bg-calori-900/20'; ?>">
                    <div class="flex items-center">
                        <i class="ph ph-apple-logo text-xl mr-3"></i>
                        <span class="nav-label">Alimentación</span>
                    </div>
                    <i id="icon-food" class="ph ph-caret-down text-sm transition-transform duration-300 nav-label rotate-180"></i>
                </button>
                <div id="submenu-food" class="submenu open pl-11 pr-3 mt-1 space-y-0.5">
                    <a href="alimentos_catalog.php" class="block py-2 text-sm transition-colors <?php echo ($current_page == 'alimentos_catalog.php') ? 'text-calori-600 dark:text-calori-500 font-bold' : 'text-gray-500 hover:text-calori-600'; ?>">Catálogo Maestro</a>
                    <a href="platillos_catalog.php" class="block py-2 text-sm transition-colors <?php echo ($current_page == 'platillos_catalog.php') ? 'text-calori-600 dark:text-calori-500 font-bold' : 'text-gray-500 hover:text-calori-600'; ?>">Catálogo de Platillos</a>
                    <a href="dietas_catalog.php" class="block py-2 text-sm transition-colors <?php echo ($current_page == 'dietas_catalog.php') ? 'text-calori-600 dark:text-calori-500 font-bold' : 'text-gray-500 hover:text-calori-600'; ?>">Catálogo de Dietas</a>
                    <a href="planes_v2_catalog.php" class="block py-2 text-sm transition-colors <?php echo ($current_page == 'planes_v2_catalog.php') ? 'text-calori-600 dark:text-calori-500 font-bold' : 'text-gray-500 hover:text-calori-600'; ?>">Planes Alimenticios</a>
                    <a href="unidades_catalog.php" class="block py-2 text-sm transition-colors <?php echo ($current_page == 'unidades_catalog.php') ? 'text-calori-600 dark:text-calori-500 font-bold' : 'text-gray-500 hover:text-calori-600'; ?>">Unidades de Medida</a>
                    <a href="failed_searches.php" class="flex items-center justify-between py-2 text-sm transition-colors <?php echo ($current_page == 'failed_searches.php') ? 'text-orange-600 dark:text-orange-400 font-bold' : 'text-gray-500 hover:text-orange-500'; ?>">
                        <span>Búsquedas Fallidas</span>
                        <span class="px-1.5 py-0.5 text-[9px] font-black uppercase bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 rounded">IA</span>
                    </a>
                </div>
            </div>

            <a href="customers.php" class="nav-item flex items-center px-3 py-2.5 rounded-xl font-medium transition-colors <?php echo ($current_page == 'customers.php') ? 'bg-calori-50 dark:bg-calori-900/30 text-calori-600 dark:text-calori-400 font-bold' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                <i class="ph ph-users-three text-xl mr-3"></i>
                <span class="nav-label">Reporte de Clientes</span>
            </a>

            <a href="legal_documents.php" class="nav-item flex items-center px-3 py-2.5 rounded-xl font-medium transition-colors <?php echo ($current_page == 'legal_documents.php') ? 'bg-calori-50 dark:bg-calori-900/30 text-calori-600 dark:text-calori-400 font-bold' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                <i class="ph ph-scales text-xl mr-3"></i>
                <span class="nav-label">Bóveda Legal</span>
            </a>

        </nav>

        <div class="p-4 border-t border-gray-100/50 dark:border-gray-800">
            <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-calori-50/60 dark:bg-darkbase-900/60 border border-calori-100 dark:border-gray-800">
                <span class="w-2 h-2 rounded-full bg-calori-500 animate-pulse shrink-0"></span>
                <span class="text-xs font-bold text-gray-600 dark:text-gray-400 nav-label truncate">Hermes API Activo</span>
            </div>
        </div>
    </aside>