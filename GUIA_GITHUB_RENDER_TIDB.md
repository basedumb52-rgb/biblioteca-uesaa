# Publicar con GitHub + Render (página) + TiDB Cloud (base de datos)

Necesitas: cuenta de GitHub, cuenta en tidbcloud.com, cuenta en render.com (puedes entrar con GitHub) y los archivos `base_datos.sql` y `admin_inicial.sql` que ya tienes.

## 1. Base de datos en TiDB Cloud
1. Crea un cluster **Starter** (gratuito), región cercana a ti.
2. Pulsa **Connect**. Anota: **Host**, **Port** (4000), **User** (lleva un prefijo, p. ej. `abc123.root`) y genera la **contraseña**.
3. En **SQL Editor** (o Import) crea la base: `CREATE DATABASE biblioteca;` y selecciónala.
4. Importa `base_datos.sql` (Import → subir archivo, o pégalo en el editor por partes si es grande).
5. Edita el correo de `admin_inicial.sql` y ejecútalo.

## 2. Código en GitHub (repositorio PRIVADO)
1. github.com → New repository → nombre `biblioteca-uesaa` → **Private**.
2. Sube **todo el contenido** de esta carpeta (incluido `Dockerfile` y los archivos con punto). Opción fácil: *uploading an existing file* y arrastra los archivos.
   Opción con terminal dentro de la carpeta:
   ```
   git init && git add . && git commit -m "Biblioteca UESAA"
   git branch -M main
   git remote add origin https://github.com/TU_USUARIO/biblioteca-uesaa.git
   git push -u origin main
   ```

## 3. Página en Render
1. render.com → New → **Web Service** → conecta tu repositorio. Render detecta el `Dockerfile` (tipo Docker, plan Free).
2. En **Environment** agrega:
   - `DB_HOST` = host de TiDB
   - `DB_PORT` = 4000
   - `DB_USER` = usuario de TiDB (con prefijo)
   - `DB_PASS` = contraseña de TiDB
   - `DB_NAME` = biblioteca
   - `DB_SSL` = 1
3. Deploy. Al terminar abre la URL `https://....onrender.com/login.php`.

## 4. Tu dominio
Render → tu servicio → **Settings → Custom Domains** → agrega tu dominio y crea en tu registrador el registro DNS que te indique (CNAME o A). El HTTPS se activa solo.

## Notas
- Plan gratuito: el servicio se duerme tras un rato sin visitas; la primera visita tarda unos segundos. Al dormir se cierran las sesiones.
- Si ves «No se pudo conectar a la base de datos», agrega la variable `APP_DEBUG` = 1 para ver el detalle, corrige y quítala.
- Nunca subas contraseñas al repositorio: van solo en las variables de Render.
