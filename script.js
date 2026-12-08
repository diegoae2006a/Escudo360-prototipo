
document.addEventListener("DOMContentLoaded", function () {

    const sidebar = document.getElementById("sidebar");
    const menuBoton = document.getElementById("menuBoton");
    const menuFondo = document.getElementById("menuFondo");

    function cambiarMenu(abierto) {

        if (!sidebar || !menuBoton || !menuFondo) {
            return;
        }

        sidebar.classList.toggle("abierto", abierto);
        menuFondo.classList.toggle("visible", abierto);

        menuBoton.setAttribute(
            "aria-expanded", String(abierto)
        );
    }

    if (menuBoton && sidebar && menuFondo) {

        menuBoton.addEventListener("click", function () {

            cambiarMenu(
                !sidebar.classList.contains("abierto")
            );

        });

        menuFondo.addEventListener("click", function () {
            cambiarMenu(false);
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape") {
                cambiarMenu(false);
            }
        });
    }

    const reducirMovimiento = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    ).matches;

    if (!reducirMovimiento) {

        const tarjetas = document.querySelectorAll(".tarjeta");

        tarjetas.forEach(function (tarjeta, indice) {

            tarjeta.animate(
                [
                    {
                        opacity: 0,
                        transform: "translateY(15px)"
                    },
                    {
                        opacity: 1,
                        transform: "translateY(0)"
                    }
                ],
                {
                    duration: 500,
                    delay: indice * 100,
                    fill: "backwards"
                }
            );

        });

        const numeros = document.querySelectorAll(".tarjeta strong");

        numeros.forEach(function (numero) {

            const valor = numero.textContent.trim();

            if (!/^\d+$/.test(valor)) {
                return;
            }

            const total = Number(valor);
            const inicio = performance.now();

            function animar(tiempo) {

                const progreso = Math.min(
                    (tiempo - inicio) / 800, 1
                );

                numero.textContent = Math.floor(
                    total * progreso
                );

                if (progreso < 1) {
                    requestAnimationFrame(animar);
                }
            }

            requestAnimationFrame(animar);

        });
    }

});
