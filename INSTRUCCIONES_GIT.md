# Instrucciones para Subir el Repositorio a GitHub

## ✅ Estado Actual

El repositorio Git local ya está creado y tiene el commit inicial. Ahora necesitas crear el repositorio remoto en GitHub y conectarlo.

## 📋 Pasos para Subir a GitHub

### 1. Crear el Repositorio en GitHub

1. Ve a [GitHub.com](https://github.com) e inicia sesión
2. Haz clic en el botón **"+"** (arriba a la derecha) → **"New repository"**
3. Completa el formulario:
   - **Repository name:** `cudibot` (o el nombre que prefieras)
   - **Description:** "Sistema automatizado de atención por correo electrónico para CUDI"
   - **Visibility:** Elige Público o Privado
   - ⚠️ **NO marques** "Initialize this repository with a README" (ya tenemos uno)
   - ⚠️ **NO agregues** .gitignore ni licencia (ya están incluidos)
4. Haz clic en **"Create repository"**

### 2. Conectar el Repositorio Local con GitHub

Después de crear el repositorio, GitHub te mostrará comandos. Usa estos comandos en tu terminal:

```bash
# Agregar el repositorio remoto (reemplaza TU_USUARIO con tu usuario de GitHub)
git remote add origin https://github.com/TU_USUARIO/cudibot.git

# Cambiar el nombre de la rama principal a 'main' (si es necesario)
git branch -M main

# Subir el código
git push -u origin main
```

### 3. Alternativa: Si ya tienes el repositorio creado

Si ya creaste el repositorio en GitHub, simplemente ejecuta:

```bash
git remote add origin https://github.com/TU_USUARIO/cudibot.git
git branch -M main
git push -u origin main
```

## 🔐 Autenticación

GitHub ya no acepta contraseñas para HTTPS. Tienes dos opciones:

### Opción A: Personal Access Token (Recomendado)

1. Ve a GitHub → Settings → Developer settings → Personal access tokens → Tokens (classic)
2. Haz clic en "Generate new token (classic)"
3. Dale un nombre y selecciona los permisos: `repo` (todos los permisos de repositorio)
4. Copia el token generado
5. Cuando Git te pida contraseña, usa el token en lugar de tu contraseña

### Opción B: SSH (Más seguro a largo plazo)

1. Genera una clave SSH:
```bash
ssh-keygen -t ed25519 -C "tu-email@ejemplo.com"
```

2. Copia la clave pública:
```bash
cat ~/.ssh/id_ed25519.pub
```

3. En GitHub, ve a Settings → SSH and GPG keys → New SSH key
4. Pega la clave y guarda

5. Usa la URL SSH para el remoto:
```bash
git remote add origin git@github.com:TU_USUARIO/cudibot.git
```

## 📝 Comandos Útiles

### Ver el estado del repositorio
```bash
git status
```

### Ver commits
```bash
git log --oneline
```

### Ver remotos configurados
```bash
git remote -v
```

### Cambiar la URL del remoto (si es necesario)
```bash
git remote set-url origin https://github.com/TU_USUARIO/cudibot.git
```

### Subir cambios futuros
```bash
git add .
git commit -m "Descripción de los cambios"
git push
```

## ⚠️ Importante

- **NUNCA** subas archivos con credenciales reales
- Los archivos `config.php` y `conexion.php` están en `.gitignore` y NO se subirán
- Usa los archivos `.example` como plantilla
- Si accidentalmente subiste credenciales, cámbialas inmediatamente

## 🎉 ¡Listo!

Una vez que completes estos pasos, tu código estará en GitHub y podrás:
- Compartir el proyecto
- Colaborar con otros
- Hacer seguimiento de cambios
- Usar GitHub para deployment

---

**¿Problemas?** Revisa la documentación oficial de GitHub o contacta al equipo de desarrollo.




