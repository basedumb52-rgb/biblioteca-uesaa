/* MODELO A · NOCTURNO */
(function () {
    /* Menú lateral en celular */
    const lateral = document.getElementById("lateral");
    const velo = document.getElementById("velo");
    const abrir = document.getElementById("abrirMenu");
    const cerrar = document.getElementById("cerrarMenu");
    const toggle = (ver) => {
        if (!lateral) return;
        lateral.classList.toggle("abierto", ver);
        velo.classList.toggle("ver", ver);
    };
    abrir && abrir.addEventListener("click", () => toggle(true));
    cerrar && cerrar.addEventListener("click", () => toggle(false));
    velo && velo.addEventListener("click", () => toggle(false));

    /* Buscador: el texto de ayuda cambia según el campo elegido */
    const campo = document.getElementById("buscarCampo");
    const texto = document.getElementById("buscarTexto");
    if (campo && texto) {
        const actualizar = () => {
            const op = campo.options[campo.selectedIndex];
            if (op && op.dataset.ph) texto.placeholder = op.dataset.ph;
        };
        campo.addEventListener("change", () => { actualizar(); texto.focus(); });
        actualizar();
    }

    /* Cifras iniciales: cuentan desde cero */
    const reducir = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (!reducir) {
        document.querySelectorAll("[data-cuenta]").forEach((el) => {
            const fin = parseInt(el.dataset.cuenta, 10) || 0;
            const dur = 1400;
            const ini = performance.now() + 500;
            el.textContent = "0";
            const paso = (t) => {
                const p = Math.min(Math.max((t - ini) / dur, 0), 1);
                const v = Math.round(fin * (1 - Math.pow(1 - p, 3)));
                el.textContent = v.toLocaleString("en-US");
                if (p < 1) requestAnimationFrame(paso);
            };
            requestAnimationFrame(paso);
        });
    }

    /* Filtros: aplicar al cambiar */
    const filtros = document.getElementById("filtros");
    if (filtros) {
        filtros.querySelectorAll("[data-auto]").forEach((c) =>
            c.addEventListener("change", () => filtros.submit())
        );
        filtros.addEventListener("submit", () => {
            filtros.querySelectorAll("input,select").forEach((c) => {
                if (!c.value || (c.name === "orden" && c.value === "categoria")) c.disabled = true;
            });
        });
    }

    /* Detalle en ventana emergente */
    const modal = document.getElementById("modal");
    const cuerpo = document.getElementById("modalCuerpo");

    const abrirLibro = (id) => {
        if (!modal || !modal.showModal) {
            window.location.href = "detalle.php?id=" + id;
            return;
        }
        cuerpo.innerHTML = '<div class="cargando">Cargando…</div>';
        if (!modal.open) modal.showModal();
        modal.scrollTop = 0;
        fetch("detalle.php?modal=1&id=" + encodeURIComponent(id))
            .then((r) => r.text())
            .then((html) => { cuerpo.innerHTML = html; })
            .catch(() => { window.location.href = "detalle.php?id=" + id; });
    };

    document.addEventListener("click", (e) => {
        const enlace = e.target.closest("[data-modal]");
        if (!enlace || !modal || e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        abrirLibro(enlace.dataset.modal);
    });

    const cerrarModal = document.getElementById("cerrarModal");
    cerrarModal && cerrarModal.addEventListener("click", () => modal.close());
    modal && modal.addEventListener("click", (e) => { if (e.target === modal) modal.close(); });
})();
