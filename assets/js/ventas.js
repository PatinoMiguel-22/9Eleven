(function () {
                var cuerpo = document.getElementById('lineas');
                var plantilla = document.getElementById('plantilla-fila');
                var totalEl = document.getElementById('total-venta');

                function pesos(n) {
                    return '$' + Math.round(n).toLocaleString('es-CO');
                }

                function recalcular() {
                    var total = 0;
                    cuerpo.querySelectorAll('tr').forEach(function (tr) {
                        var select = tr.querySelector('.in-prod');
                        var opcion = select.options[select.selectedIndex];
                        var precio = (opcion && opcion.dataset.precio) ? parseFloat(opcion.dataset.precio) : 0;
                        var stock  = (opcion && opcion.dataset.stock)  ? parseInt(opcion.dataset.stock, 10) : null;
                        var cantInput = tr.querySelector('.in-cant');
                        var c = parseFloat(cantInput.value) || 0;

                        tr.querySelector('.stock-disp').textContent = (stock !== null) ? stock : '-';
                        tr.querySelector('.precio-unit').textContent = pesos(precio);

                        if (stock !== null) {
                            cantInput.max = stock;
                        } else {
                            cantInput.removeAttribute('max');
                        }

                        var sub = c * precio;
                        tr.querySelector('.sub').textContent = pesos(sub);
                        total += sub;
                    });
                    totalEl.textContent = pesos(total);
                }

                document.getElementById('agregar-fila').addEventListener('click', function () {
                    cuerpo.appendChild(plantilla.content.querySelector('tr').cloneNode(true));
                    recalcular();
                });

                cuerpo.addEventListener('input', recalcular);
                cuerpo.addEventListener('change', recalcular);

                cuerpo.addEventListener('click', function (e) {
                    if (e.target.classList.contains('quitar')) {
                        var filas = cuerpo.querySelectorAll('tr');
                        var tr = e.target.closest('tr');
                        if (filas.length > 1) {
                            tr.remove();
                        } else {
                            tr.querySelector('.in-prod').value = '';
                            tr.querySelector('.in-cant').value = '';
                        }
                        recalcular();
                    }
                });

                recalcular();
            })();
