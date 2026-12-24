<nav class="navbar">
    <a class="brand" href="<?= $e($url('/')) ?>">⚡ Stardato</a>
    <div class="nav-links">
        <a href="<?= $e($url('/')) ?>">Inicio</a>
        <a href="<?= $e($url('/tasks')) ?>">Tareas</a>
        <a href="<?= $e($url('/products')) ?>">Productos</a>
        <a href="<?= $e($url('/about')) ?>">Acerca</a>
        <a href="<?= $e($url('/settings')) ?>">Ajustes</a>
        <a href="<?= $e($url('/docs/getting-started')) ?>">Docs</a>
        <a href="<?= $e($url('/streaming')) ?>">Streaming</a>
    </div>
    <div class="nav-badge" title="Este elemento vive en el layout persistente y no se destruye al navegar">
        Layout persistente · cargado <span id="layout-boot-time"></span>
    </div>
</nav>
<script>
    (() => {
        const el = document.getElementById('layout-boot-time');
        if (el && !el.textContent) {
            el.textContent = new Date().toLocaleTimeString();
        }
    })();
</script>
