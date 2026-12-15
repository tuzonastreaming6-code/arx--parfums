</div>
</div>
<script src="<?= APP_URL_BASE ?>/assets/js/app.js"></script>

<!-- Menu movil: abre y cierra el cajon lateral en celular -->
<script>
(function () {
    var boton   = document.getElementById('menuToggle');
    var fondo   = document.getElementById('menuBackdrop');
    var sidebar = document.querySelector('.sidebar');
    if (!boton || !fondo || !sidebar) return;

    function abrir() {
        sidebar.classList.add('abierto');
        fondo.classList.add('visible');
        boton.innerHTML = '&#10005;';   // se convierte en X
    }
    function cerrar() {
        sidebar.classList.remove('abierto');
        fondo.classList.remove('visible');
        boton.innerHTML = '&#9776;';    // vuelve a ser ☰
    }

    boton.addEventListener('click', function () {
        sidebar.classList.contains('abierto') ? cerrar() : abrir();
    });

    fondo.addEventListener('click', cerrar);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrar();
    });
})();
</script>
</body>
</html>