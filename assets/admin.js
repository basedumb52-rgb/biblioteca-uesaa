/* Panel de administración */
(function () {
    /* Confirmar acciones: <form data-confirmar="¿Seguro?"> */
    /* Ventana de confirmación propia (en vez del cuadro del navegador) */
    var modal = null;
    function confirmar(msg, peligro, ok, info) {
        if (modal) modal.remove();
        modal = document.createElement("div");
        modal.className = "conf-velo";
        modal.innerHTML = '<div class="conf-caja" role="dialog" aria-modal="true"><p></p><div class="conf-bot">' +
            '<button type="button" class="btn sec" data-n>' + (info ? "Entendido" : "Cancelar") + '</button>' +
            (info ? "" : '<button type="button" class="btn' + (peligro ? " peligro" : "") + '" data-s>Sí, continuar</button>') + '</div></div>';
        if (info) modal.querySelector(".conf-caja").classList.add("info");
        modal.querySelector("p").textContent = msg;
        document.body.appendChild(modal);
        var cerrar = function () { modal.remove(); modal = null; document.removeEventListener("keydown", tecla); };
        var tecla = function (ev) { if (ev.key === "Escape") cerrar(); };
        document.addEventListener("keydown", tecla);
        modal.addEventListener("click", function (ev) { if (ev.target === modal) cerrar(); });
        modal.querySelector("[data-n]").onclick = cerrar;
        if (!info) modal.querySelector("[data-s]").onclick = function () { cerrar(); ok(); };
        modal.querySelector("[data-n]").focus();
    }
    document.addEventListener("submit", function (e) {
        var f = e.target, msg = f.getAttribute && f.getAttribute("data-confirmar");
        var bloq = f.getAttribute && f.getAttribute("data-bloqueado");
        if (bloq) {
            e.preventDefault();
            confirmar(bloq, false, null, true);
            return;
        }
        if (!msg && f.getAttribute && f.getAttribute("data-actualizar") && !f.dataset.confirmado) {
            e.preventDefault();
            confirmar("¿Guardar los cambios? Se actualizará la información de este registro.", false, function () {
                f.dataset.confirmado = "1"; f.dataset.limpio = "1";
                var b = f.querySelector('button[type="submit"]'); if (b) { b.disabled = true; b.classList.add("cargando"); }
                f.submit();
            });
            return;
        }
        if (msg) {
            e.preventDefault();
            confirmar(msg, !!f.querySelector(".peligro"), function () { f.removeAttribute("data-confirmar"); f.submit(); });
            return;
        }
        /* Evita enviar dos veces el mismo formulario */
        if (f.classList.contains("form-adm")) {
            f.dataset.limpio = "1";
            var b = f.querySelector('button[type="submit"]');
            if (b) setTimeout(function () { b.disabled = true; b.classList.add("cargando"); }, 0);
        }
    });

    /* Mensajes: botón de cerrar y desaparición automática si fue éxito */
    document.querySelectorAll("[data-flash]").forEach(function (m) {
        var x = document.createElement("button");
        x.type = "button"; x.className = "flash-x"; x.setAttribute("aria-label", "Cerrar mensaje"); x.textContent = "✕";
        x.onclick = function () { m.remove(); };
        m.appendChild(x);
        if (m.classList.contains("ok") && m.textContent.indexOf("no se vuelve a mostrar") === -1) setTimeout(function () { m.classList.add("sale"); setTimeout(function () { m.remove(); }, 400); }, 6000);
    });

    /* Botones con ícono: texto de ayuda al pasar el cursor */
    document.querySelectorAll(".btn, .btn-salir").forEach(function (b) {
        if (!b.title && !b.getAttribute("aria-label")) b.title = b.textContent.replace(/\s+/g, " ").trim();
    });

    /* Filas de las tablas: clic en la fila abre "Editar" */
    document.querySelectorAll(".tabla tbody tr").forEach(function (tr) {
        var ed = Array.prototype.find.call(tr.querySelectorAll(".acciones a.btn"), function (a) { return /_form\.php/.test(a.getAttribute("href") || ""); });
        if (!ed) return;
        tr.classList.add("fila-link");
        tr.title = "Clic para editar";
        tr.addEventListener("click", function (ev) {
            if (ev.target.closest("a,button,input,select,label,form")) return;
            window.location = ed.href;
        });
    });

    /* Listas vacías: mensaje amable con la acción que sigue */
    document.querySelectorAll(".panel-adm > p.tenue").forEach(function (p) {
        var nuevo = document.querySelector(".acciones-cab a.btn");
        var filtrando = document.querySelector(".barra .limpiar");
        var caja = document.createElement("div");
        caja.className = "vacio-lista";
        var h = document.createElement("b");
        h.textContent = filtrando ? "No encontramos resultados" : "Aún no hay registros";
        var t = document.createElement("span");
        t.textContent = filtrando ? "Prueba con otras palabras o quita los filtros." : "Cuando agregues el primero aparecerá aquí.";
        caja.appendChild(h); caja.appendChild(t);
        if (filtrando) { var l = filtrando.cloneNode(true); l.className = "btn sec"; l.textContent = "Quitar filtros"; caja.appendChild(l); }
        else if (nuevo) { var n = nuevo.cloneNode(true); n.removeAttribute("title"); caja.appendChild(n); }
        p.replaceWith(caja);
    });

    /* Fechas escritas como DD-MM-AAAA (el campo nativo usa el formato del navegador) */
    document.querySelectorAll('input[type="date"]').forEach(function (d) {
        var min = d.getAttribute("min") || "";
        var fmt = function (iso) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || ""); return m ? m[3] + "-" + m[2] + "-" + m[1] : ""; };
        var wrap = document.createElement("div"); wrap.className = "fecha-wrap";
        var t = document.createElement("input");
        t.type = "text"; t.inputMode = "numeric"; t.placeholder = "DD-MM-AAAA"; t.maxLength = 10; t.autocomplete = "off";
        t.required = d.required; t.className = d.className; t.value = fmt(d.value);
        t.title = "Escribe la fecha como día-mes-año, por ejemplo 25-12-2026";
        var h = document.createElement("input"); h.type = "hidden"; h.name = d.name; h.value = d.value;
        var p = document.createElement("input"); p.type = "date"; p.className = "fecha-nativa"; p.tabIndex = -1; p.value = d.value; p.setAttribute("aria-hidden", "true");
        if (min) p.min = min;
        var b = document.createElement("button"); b.type = "button"; b.className = "fecha-cal"; b.title = "Elegir en el calendario"; b.setAttribute("aria-label", "Elegir en el calendario");
        b.innerHTML = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg>';
        wrap.appendChild(t); wrap.appendChild(b); wrap.appendChild(p); wrap.appendChild(h);
        d.parentNode.replaceChild(wrap, d);

        function revisar() {
            var v = t.value, iso = "", msg = "";
            if (v !== "") {
                var m = /^(\d{2})-(\d{2})-(\d{4})$/.exec(v);
                if (!m) msg = "Escribe la fecha completa como DD-MM-AAAA, por ejemplo 25-12-2026.";
                else {
                    var dt = new Date(+m[3], +m[2] - 1, +m[1]);
                    if (dt.getFullYear() !== +m[3] || dt.getMonth() !== +m[2] - 1 || dt.getDate() !== +m[1]) msg = "Esa fecha no existe. Usa DD-MM-AAAA.";
                    else {
                        iso = m[3] + "-" + m[2] + "-" + m[1];
                        if (min && iso < min) msg = "La fecha no puede ser anterior a " + fmt(min) + ".";
                    }
                }
            }
            t.setCustomValidity(msg);
            h.value = msg ? "" : iso;
            if (!msg) p.value = iso;
        }
        t.addEventListener("input", function () {
            var dig = t.value.replace(/\D/g, "").slice(0, 8), o = dig;
            if (dig.length > 4) o = dig.slice(0, 2) + "-" + dig.slice(2, 4) + "-" + dig.slice(4);
            else if (dig.length > 2) o = dig.slice(0, 2) + "-" + dig.slice(2);
            t.value = o; revisar();
        });
        t.addEventListener("blur", function () { t.classList.toggle("mal", !t.checkValidity()); });
        b.addEventListener("click", function () { if (p.showPicker) { try { p.showPicker(); return; } catch (e) {} } p.focus(); p.click(); });
        p.addEventListener("change", function () { t.value = fmt(p.value); revisar(); t.classList.remove("mal"); t.dispatchEvent(new Event("change", { bubbles: true })); });
        revisar();
    });

    /* Campos que solo aceptan números y guiones (ISBN): limpia al teclear y al pegar */
    document.querySelectorAll('[data-solo="numguion"]').forEach(function (c) {
        c.addEventListener("input", function () {
            var l = c.value.replace(/[^0-9-]/g, "");
            if (l !== c.value) { c.value = l; c.classList.add("mal"); setTimeout(function () { c.classList.remove("mal"); }, 700); }
        });
    });

    /* Sin autocompletado del navegador en los formularios (evita avisos de "formas de pago") */
    document.querySelectorAll("form.form-adm input:not([type=hidden]):not([type=checkbox]):not([type=password]), form.form-adm textarea").forEach(function (c) {
        c.setAttribute("autocomplete", "off");
    });

    /* Botones de los listados: el principal a la vista; si hay 3 o más, el resto va en el menú "Más" (lo peligroso al final) */
    (function () {
        var abierto = null;
        function cerrar() {
            if (abierto) { abierto.lista.classList.remove("abierto"); abierto.boton.setAttribute("aria-expanded", "false"); abierto = null; }
        }
        document.addEventListener("click", function (ev) { if (abierto && !ev.target.closest(".acc-menu")) { cerrar(); } });
        document.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && abierto) { var b = abierto.boton; cerrar(); b.focus(); } });
        window.addEventListener("scroll", cerrar, true);
        window.addEventListener("resize", cerrar);

        document.querySelectorAll(".acciones").forEach(function (caja) {
            var celda = caja.closest("td");
            if (celda) { celda.classList.add("td-acc"); }
            if (caja.querySelector('input[type="text"]')) { caja.classList.add("acc-apilado"); return; }
            var items = Array.prototype.filter.call(caja.children, function (e) { return e.matches("a.btn,form,button.btn"); });
            if (items.length === 2) { caja.classList.add("acc-par"); }
            if (items.length < 3) { return; }

            var esPeligro = function (e) { return !!e.querySelector(".btn.peligro") || e.classList.contains("peligro"); };
            var principal = items.filter(function (e) { return !esPeligro(e); })[0] || items[0];
            var resto = items.filter(function (e) { return e !== principal; });
            var seguros = resto.filter(function (e) { return !esPeligro(e); });
            var peligros = resto.filter(esPeligro);

            var menu = document.createElement("div"); menu.className = "acc-menu";
            var boton = document.createElement("button");
            boton.type = "button"; boton.className = "btn peq sec acc-mas";
            boton.setAttribute("aria-haspopup", "true"); boton.setAttribute("aria-expanded", "false");
            boton.setAttribute("aria-label", "Más acciones"); boton.title = "Más acciones";
            boton.innerHTML = '<svg class="ico" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>';
            var lista = document.createElement("div"); lista.className = "acc-lista"; lista.setAttribute("role", "menu");
            seguros.forEach(function (e) { lista.appendChild(e); });
            if (seguros.length && peligros.length) { var sep = document.createElement("div"); sep.className = "acc-sep"; lista.appendChild(sep); }
            peligros.forEach(function (e) { lista.appendChild(e); });
            menu.appendChild(boton); menu.appendChild(lista); caja.appendChild(menu);

            lista.addEventListener("click", function (ev) { if (ev.target.closest(".btn")) { setTimeout(cerrar, 0); } });
            boton.addEventListener("click", function (ev) {
                ev.stopPropagation();
                if (abierto && abierto.lista === lista) { cerrar(); return; }
                cerrar();
                lista.classList.add("abierto");
                var r = boton.getBoundingClientRect(), h = lista.offsetHeight, w = lista.offsetWidth;
                var arriba = r.bottom + h + 8 > window.innerHeight && r.top > h + 8;
                lista.style.top = (arriba ? r.top - h - 6 : r.bottom + 6) + "px";
                lista.style.left = Math.max(8, r.right - w) + "px";
                boton.setAttribute("aria-expanded", "true");
                abierto = { lista: lista, boton: boton };
                var primero = lista.querySelector(".btn"); if (primero) { primero.focus(); }
            });
        });
    })();

    /* Confirmación de contraseña: avisa si no coincide */
    document.querySelectorAll("input[data-igual]").forEach(function (c) {
        var o = c.form && c.form.querySelector('[name="' + c.getAttribute("data-igual") + '"]');
        if (!o) { return; }
        var rev = function () {
            c.setCustomValidity(c.value !== "" && c.value !== o.value ? "Las contraseñas no coinciden." : "");
            if (o.value === "" && c.value !== "") { c.setCustomValidity(c.value !== o.value ? "Las contraseñas no coinciden." : ""); }
        };
        c.addEventListener("input", rev); o.addEventListener("input", rev);
    });

    /* Campos que solo aceptan números (teléfono): limpia al teclear y al pegar */
    document.querySelectorAll('[data-solo="numeros"]').forEach(function (c) {
        c.addEventListener("input", function () {
            var l = c.value.replace(/\D/g, "").slice(0, c.maxLength > 0 ? c.maxLength : 99);
            if (l !== c.value) { c.value = l; c.classList.add("mal"); setTimeout(function () { c.classList.remove("mal"); }, 700); }
        });
    });

    /* Atajos: "/" enfoca el buscador */
    document.addEventListener("keydown", function (ev) {
        if (ev.key === "/" && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
            var s = document.querySelector('.barra input[type="search"]');
            if (s) { ev.preventDefault(); s.focus(); s.select(); }
        }
    });

    /* Formularios: aviso de obligatorios, validación al salir del campo, cambios sin guardar y Ctrl+S */
    document.querySelectorAll("form.form-adm").forEach(function (f) {
        if (f.querySelector("[required]") && !f.querySelector(".aviso-oblig")) {
            var n = document.createElement("p");
            n.className = "aviso-oblig"; n.textContent = "Los campos marcados con * son obligatorios.";
            f.insertBefore(n, f.firstChild);
        }
        f.querySelectorAll("input,select,textarea").forEach(function (c) {
            c.addEventListener("blur", function () { if (c.willValidate) c.classList.toggle("mal", !c.checkValidity()); });
            c.addEventListener("input", function () { if (c.classList.contains("mal") && c.checkValidity()) c.classList.remove("mal"); });
        });
        var primero = f.querySelector('input:not([type=hidden]):not([type=checkbox]):not([readonly]),select,textarea');
        if (primero && !document.querySelector(".alerta")) primero.focus({ preventScroll: true });
        var cambiado = false;
        f.addEventListener("input", function () { cambiado = true; });
        f.addEventListener("change", function () { cambiado = true; });
        window.addEventListener("beforeunload", function (ev) {
            if (cambiado && !f.dataset.limpio) { ev.preventDefault(); ev.returnValue = ""; }
        });
        document.addEventListener("keydown", function (ev) {
            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === "s") { ev.preventDefault(); if (f.reportValidity()) f.requestSubmit(); }
        });
    });

    /* Filtro de texto para listas largas: <input data-filtrar="idDelSelect"> */
    document.querySelectorAll("[data-filtrar]").forEach(function (input) {
        var sel = document.getElementById(input.getAttribute("data-filtrar"));
        if (!sel) return;
        var todas = Array.prototype.slice.call(sel.options).map(function (o) {
            return { value: o.value, text: o.textContent, selected: o.selected };
        });
        input.addEventListener("input", function () {
            var q = input.value.toLowerCase().trim();
            var actual = sel.value;
            sel.innerHTML = "";
            todas.forEach(function (o) {
                if (o.value === "" || o.value === actual || !q || o.text.toLowerCase().indexOf(q) !== -1) {
                    var op = document.createElement("option");
                    op.value = o.value;
                    op.textContent = o.text;
                    if (o.value === actual) op.selected = true;
                    sel.appendChild(op);
                }
            });
        });
    });

    /* Ayuda de pantalla: se cierra al tocar fuera o con Esc. */
    document.addEventListener("click", function (ev) {
        document.querySelectorAll("details.guia[open]").forEach(function (d) { if (!d.contains(ev.target)) d.removeAttribute("open"); });
    });
    document.addEventListener("keydown", function (ev) {
        if (ev.key === "Escape") document.querySelectorAll("details.guia[open]").forEach(function (d) { d.removeAttribute("open"); });
    });
})();
