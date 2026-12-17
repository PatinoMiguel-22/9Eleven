    </main>
</div>
<footer class="footer app-footer">9ELEVEN <span>·</span> Gestión de inventario y ventas</footer>
<div class="toast-region" aria-live="polite" aria-atomic="false" data-toast-region></div>
<?php if (!empty($exito)): ?><div data-toast="<?= h($exito) ?>" data-toast-type="success" hidden></div><?php endif; ?>
<?php if (!empty($error)): ?><div data-toast="<?= h($error) ?>" data-toast-type="error" hidden></div><?php endif; ?>
<dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-title">
    <form method="dialog" class="confirm-dialog-content">
        <span class="confirm-icon" aria-hidden="true">?</span>
        <h2 id="confirm-title">Confirmar acción</h2>
        <p data-confirm-message>¿Deseas continuar?</p>
        <div class="confirm-actions">
            <button type="submit" value="cancel" class="btn btn-secundario">Cancelar</button>
            <button type="submit" value="confirm" class="btn btn-rojo" data-confirm-accept>Confirmar</button>
        </div>
    </form>
</dialog>

<?php
$paginaActual = $paginaActual ?? '';
?>
<?php if ($paginaActual === 'ventas.php'): ?><script src="assets/js/ventas.js" defer></script><?php endif; ?>
<?php if ($paginaActual === 'entradas.php'): ?><script src="assets/js/entradas.js" defer></script><?php endif; ?>
<?php if ($paginaActual === 'productos.php'): ?><script src="assets/js/productos.js" defer></script><?php endif; ?>
<?php if (isset($paginaActual) && $paginaActual === 'dashboard.php'): ?>
    <script src="assets/vendor/chartjs/chart.umd.min.js" defer></script>
    <script src="assets/js/dashboard.js" defer></script>
<?php endif; ?>

<script src="assets/js/mobile-table-cards.js" defer></script>
<script src="assets/js/app.js" defer></script>
</body>
</html>
