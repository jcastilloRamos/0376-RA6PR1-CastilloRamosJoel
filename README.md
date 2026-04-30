# 🕒 YONE - Control de Horario Empresarial

<p align="center">
  <img alt="PHP Version" src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="MySQL Version" src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img alt="Bootstrap" src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white">
  <img alt="Estado Proyecto" src="https://img.shields.io/badge/ESTADO-FINALIZADO-00e676?style=for-the-badge">
</p>

<p align="center">
  Sistema completo profesional de gestión y control de horario de empleados, con seguimiento de proyectos, sistema de incidencias, validaciones de fichajes y alertas automáticas inteligentes.
</p>

---

## ✨ **CARACTERÍSTICAS PRINCIPALES**

### 👤 **PANEL DE EMPLEADO**
✅ Dashboard en tiempo real  
✅ Control de entrada y salida  
✅ Historial completo de horas trabajadas  
✅ Botón para reportar registros incorrectos  
✅ Mis Proyectos con progreso individual  
✅ Gráficos de horas semanales  
✅ Reportar incidencias con adjunto  
✅ Ver respuestas del administrador  
✅ Mi perfil

### 🔐 **PANEL DE ADMINISTRADOR**
✅ CRUD completo de Empleados y Proyectos  
✅ **Validación de fichajes pendientes**  
✅ Gestión integral de incidencias reportadas  
✅ 🚨 **Alertas automáticas inteligentes**  
✅ Comparativa **Horas Reales vs Horas Esperadas** por proyecto  
✅ Gráficos estadísticos por proyecto  
✅ Exportación CSV

---

## ⚡ **ALERTAS AUTOMÁTICAS INTELIGENTES**
El sistema detecta y notifica automáticamente:

| Tipo Alerta | Umbral |
|---|---|
| 🟥 **Horas insuficientes** | Empleados con menos del 85% de horas mensuales |
| 🟧 **Llegadas tarde** | Más de 2 llegadas tarde a la semana |
| 🟧 **Salidas tempranas** | Más de 2 salidas antes de hora |
| 🟧 **Proyecto casi agotado** | Más del 90% del presupuesto consumido |
| 🟥 **Proyecto sobrepasado** | 100% + del presupuesto consumido |
| 🟥 **Sin fichaje salida** | Empleados que no han registrado salida |

---

## 📸 **PREVISUALIZACIÓN**

| Dashboard Empleado | Panel Administrador |
|---|---|
| ✅ Vidrio efecto glass | ✅ Validaciones pendientes |
| ✅ Animaciones suaves | ✅ Gestión de incidencias |
| ✅ Gráficos en tiempo real | ✅ Alertas automáticas |
| ✅ Diseño responsivo | ✅ Reportes comparativos |

---

## 🚀 **INSTALACIÓN PASO A PASO**

### 1. **Clonar repositorio**
```bash
git clone https://github.com/jcastilloRamos/0376-RA6PR1-CastilloRamosJoel.git
cd 0376-RA6PR1-CastilloRamosJoel
```

### 2. **Base de datos MySQL**
```bash
mysql -u root -p -e "CREATE DATABASE time_tracker;"
mysql -u root -p time_tracker < database/time_tracker.sql
mysql -u root -p time_tracker < database/migration_v2.sql
```

### 3. **Configurar conexión**
Edita el archivo `config/db.php` con tus credenciales MySQL:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'time_tracker');
define('DB_USER', 'root');
define('DB_PASS', 'tu_contraseña');
```

### 4. **Iniciar servidor web**
```bash
php -S localhost:8000
```

✅ **Accede a**: `http://localhost:8000`

---

## 🔑 **ACCESOS DE PRUEBA**

| Usuario | Contraseña | Rol |
|---|---|---|
| `admin` | `admin123` | 🔐 Administrador |
| `empleado1` | `empleado123` | 👤 Empleado |

---

## 📂 **ESTRUCTURA DEL PROYECTO**
```
📦 YONE
├── 📁 assets/             # CSS, JS, librerías
├── 📁 config/             # Configuración base de datos
├── 📁 controllers/        # Endpoints API PHP
├── 📁 database/           # Scripts SQL y migraciones
├── 📁 models/             # Modelos de datos
├── 📁 views/              # Vistas del sistema
│   ├── 📁 admin/          # Vistas exclusivas administrador
│   ├── dashboard.php
│   ├── clock.php
│   ├── myhours.php
│   ├── myprojects.php
│   ├── myreports.php
│   ├── incidents.php
│   └── profile.php
├── index.php
├── logout.php
└── README.md
```

---

## ✅ **ESTADO ACTUAL 30/04/2026**

✅ **TODOS LOS BUGS CORREGIDOS**  
✅ **TODAS LAS FUNCIONALIDADES OPERATIVAS**  
✅ **SIN ERRORES EN NINGUNA PÁGINA**  
✅ **100% DE LA APLICACIÓN FUNCIONANDO**  
✅ **TODAS LAS RUTAS CORREGIDAS**  

---

## 👨‍💻 **AUTOR**
**Joel Castillo Ramos**  
*Módulo: Desarrollo Web en Entorno Servidor*  
*Proyecto RA6 PR1 - Ciclo Formativo Grado Superior Desarrollo de Aplicaciones Web*

---

<p align="center">
  <sub>💻 Proyecto desarrollado con PHP, MySQL y Bootstrap 5</sub>
</p>
