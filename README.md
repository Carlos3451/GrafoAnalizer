# Guía de instalación — Analizador de Grafos

Esta guía explica qué necesitas instalar y cómo dejar el proyecto funcionando desde cero.


## 1. Requisitos

| Programa | Versión | Para qué sirve | Obligatorio |
|---|---|---|---|
| **PHP** | 8.3 o superior | Ejecuta Laravel y la lógica del analizador | Sí |
| **Composer** | 2.x | Instala las dependencias de PHP | Sí |
| **Git** | Cualquiera | Clonar el repositorio | Recomendado |


### Extensiones de PHP necesarias

Las que Laravel pide normalmente: `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`.

Para comprobar tu versión y extensiones:

```bash
php -v
php -m
composer -V
```

---

## 2. Instalar los requisitos

### Windows (opción fácil)

Instala **Laragon** (https://laragon.org) o **XAMPP**. Laragon ya incluye PHP, Composer y Git, y es la forma más sencilla.

- Con **XAMPP**: instala también Composer desde https://getcomposer.org/download/ y asegúrate de que PHP sea 8.1 o superior.
- Reinicia la terminal después de instalar para que `php` y `composer` se reconozcan.


## 3. Obtener el proyecto

```
cd <carpeta-del-proyecto>
```

Si no usas Git, descomprime la carpeta del proyecto y abre la terminal dentro de ella.

---

## 4. Instalar dependencias y configurar

```bash
composer install
cp .env.example .env
php artisan key:generate
```

En Windows (CMD) usa `copy .env.example .env` en lugar de `cp`.

---

## 5. Configurar la sesión (importante)

La aplicación **no usa base de datos** para los grafos: los guarda en la sesión. Pero en versiones nuevas de Laravel el `.env` viene con la sesión en base de datos, lo que da error si no tienes una.

Abre el archivo `.env` y asegúrate de tener:

```env
SESSION_DRIVER=file
```

Con eso no necesitas instalar ni configurar ninguna base de datos.

---


## 6. Ejecutar la aplicación

```bash
php artisan serve
```

Abre en el navegador la dirección que aparece, normalmente `http://127.0.0.1:8000`.

Si usas Laragon, también puedes abrir el proyecto desde su dominio automático (por ejemplo `http://nombre-del-proyecto.test`).

---

## 8. Resumen rápido

```bash
git clone <url-del-repositorio>
cd <carpeta-del-proyecto>
composer install
cp .env.example .env
php artisan key:generate
# editar .env y poner SESSION_DRIVER=file
php artisan serve
```
