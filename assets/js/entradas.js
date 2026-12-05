(function () {
                var cuerpo = document.getElementById('lineas');
                var plantilla = document.getElementById('plantilla-fila');
                var totalEl = document.getElementById('total-entrada');

                function pesos(n) { return '$' + Math.round(n).toLocaleString('es-CO'); }

                function recalcular() {
                    var total = 0;
                    cuerpo.querySelectorAll('tr').forEach(function (tr) {
                        var c = parseFloat(tr.querySelector('.in-cant').value) || 0;
                        var p = parseFloat(tr.querySelector('.in-precio').value) || 0;
                        tr.querySelector('.sub').textContent = pesos(c * p);
                        total += c * p;
                    });
                    totalEl.textContent = pesos(total);
                }

                document.getElementById('agregar-fila').addEventListener('click', function () {
                    cuerpo.appendChild(plantilla.content.querySelector('tr').cloneNode(true));
                    recalcular();
                });

                cuerpo.addEventListener('input', recalcular);

                cuerpo.addEventListener('change', function (e) {
                    if (e.target.classList.contains('in-prod')) {
                        var tr = e.target.closest('tr');
                        var opcion = e.target.options[e.target.selectedIndex];
                        var precio = tr.querySelector('.in-precio');
                        // Sugiere el precio de compra del producto si todavía no se escribió uno
                        if (opcion && opcion.dataset.precio && precio.value === '') {
                            precio.value = opcion.dataset.precio;
                        }
                        recalcular();
                    }
                });

                cuerpo.addEventListener('click', function (e) {
                    if (e.target.classList.contains('quitar')) {
                        var filas = cuerpo.querySelectorAll('tr');
                        var tr = e.target.closest('tr');
                        if (filas.length > 1) {
                            tr.remove();
                        } else {
                            tr.querySelector('.in-prod').value = '';
                            tr.querySelector('.in-cant').value = '';
                            tr.querySelector('.in-precio').value = '';
                        }
                        recalcular();
                    }
                });

                recalcular();
            })();
