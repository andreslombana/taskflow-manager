# TaskFlow Manager — Full-Stack Task & Project Management System

Aplicación web full-stack para la gestión de proyectos, asignación de tareas mediante tablero Kanban interactivo (Drag & Drop), control de acceso basado en roles (`admin` / `member`) y analítica en tiempo real.

## Stack Tecnológico

* **Backend:** PHP 8.2, Laravel 12, API REST, Autenticación JWT (`php-open-source-saver/jwt-auth`), Policies & FormRequests, Eloquent ORM (MySQL), PHPUnit Feature Tests.
* **Frontend:** Vue 3 (Composition API + `<script setup>`), TypeScript estricto, Pinia, Vue Router, Axios (interceptores JWT), Tailwind CSS, Chart.js y Lucide Icons.

## Requisitos Previos

* PHP >= 8.2 y Composer
* Node.js >= 18 y npm
* Servidor MySQL / MariaDB (XAMPP, Laragon o Docker)

## Guía de Instalación y Ejecución Local

### 1. Clonar el repositorio
```bash
git clone [https://github.com/andreslombana/taskflow-manager.git](https://github.com/andreslombana/taskflow-manager.git)
cd taskflow-manager
```

### 2. Configurar y levantar el Backend (Laravel API)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Crea una base de datos vacía llamada `taskflow` en tu gestor MySQL (verifica usuario y contraseña en `backend/.env`) y ejecuta las migraciones junto con los usuarios de prueba:
```bash
php artisan migrate --seed
php artisan serve
```
La API quedará corriendo en `http://127.0.0.1:8000`.

### 3. Configurar y levantar el Frontend (Vue 3 + Vite)
Abre una segunda terminal en la carpeta raíz:
```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```
Abre en tu navegador la URL que indique Vite (`http://localhost:5173`).

## Usuarios de Prueba (Seeders)

El comando `php artisan migrate --seed` carga automáticamente estos usuarios para probar los distintos niveles de permisos:

| Rol | Correo Electrónico | Contraseña | Permisos |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin@taskflow.com.co` | `Password123!` | Crear/editar/eliminar proyectos, asignar tareas y gestionar usuarios |
| **Miembro** | `carlos@taskflow.com.co` | `Password123!` | Consultar proyectos y actualizar el estado de sus tareas asignadas |
| **Miembro** | `laura@taskflow.com.co` | `Password123!` | Consultar proyectos y actualizar el estado de sus tareas asignadas |

## Pruebas Automatizadas

Para ejecutar la suite de pruebas de integración y seguridad de roles en el backend:
```bash
cd backend
php artisan test
```