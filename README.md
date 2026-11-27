# helppets-web
Aplicativo web de veterinaria.

## Inicio de sesión y registro

1. Importa `base_datos/veterinaria.sql` en MySQL. **Este script elimina y vuelve a crear la base `veterinaria`; respalda tus datos antes de importarlo.**
2. Configura las credenciales de la base de datos en `Comandos_php/conexion_bd.php`.
3. Sirve la carpeta del proyecto con PHP y la extensión `mysqli` habilitada; abre la raíz del proyecto (redirige a `visual_html/index.html`).
4. El acceso se valida por documento contra `usuario`. Las cuentas con rol `Cliente` llegan a `panel_cliente.php`; si el documento no existe, el acceso ofrece ir al registro.
5. El registro crea la cuenta y su perfil de cliente en una transacción. Las nuevas contraseñas se guardan con hash.
6. El inicio de sesión, registro de mascotas e historial clínico usan el perfil de cliente vinculado a la sesión iniciada.
