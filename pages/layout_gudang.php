<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);

// Hasil export SketchUp: model 3D
$adaModel = is_file(APP_ROOT . '/assets/models/layout.glb');

render_header('Layout Gudang3D', ['subtitle' => 'Desain layout gudang dari SketchUp']);
?>
<style>
    .content { width: 100%; max-width: 1800px; margin: 0 auto; padding-left: 16px; padding-right: 16px; }
    .sk { padding: 16px; margin-bottom: 16px; }
    .sk model-viewer { width: 100%; height: calc(100vh - 170px); min-height: 640px; border-radius: 12px; background: #dfe6f1; }
    .sk p { margin: 10px 0 0; color: var(--muted); }
    @media (max-width: 900px) { .sk model-viewer { height: 420px; min-height: 0; } }
</style>

<?php if ($adaModel): ?>
<script type="module" src="https://cdn.jsdelivr.net/npm/@google/model-viewer@3.5.0/dist/model-viewer.min.js"></script>
<section class="card sk">
    <model-viewer src="<?= e(asset('models/layout.glb')) ?>" alt="Model 3D layout gudang"
                  camera-orbit="0deg 60deg 70%"
                  camera-controls touch-action="pan-y" shadow-intensity="1" exposure="1"></model-viewer>
    <p>Seret untuk memutar, scroll untuk memperbesar.</p>
</section>
<script>
    // Tampilkan kedua sisi bidang, supaya tembok tidak tembus dari belakang
    (function () {
        var viewer = document.querySelector('model-viewer');
        function duaSisi() {
            if (!viewer.model) return;
            viewer.model.materials.forEach(function (m) {
                if (m.setDoubleSided) m.setDoubleSided(true);
            });
        }
        viewer.addEventListener('load', duaSisi);
    })();
</script>
<?php else: ?>
<section class="card sk">
    <p>Belum ada file. Simpan hasil export SketchUp sebagai <code>assets/models/layout.glb</code>.</p>
</section>
<?php endif; ?>
<?php render_footer();