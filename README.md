
# Escudo360 PYME | V4.1

## Hackatón UMB 2026 — Segunda fase

### Logística Nova México

## Descripción del proyecto

Escudo360 PYME es un prototipo de gestión de ciberseguridad empresarial diseñado para identificar riesgos, administrar activos digitales, prevenir amenazas y controlar los accesos de los empleados.

Su objetivo es fortalecer la seguridad de la información y facilitar la toma de decisiones dentro de Logística Nova México mediante una plataforma centralizada.

## Funcionalidades

- Dashboard con indicadores dinámicos.
- Inventario de activos digitales.
- Diagnóstico de ciberseguridad.
- Identificación y gestión de riesgos.
- Recomendaciones de seguridad.
- Plan de medidas preventivas.
- Gestión de incidentes.
- Reportes empresariales en PDF.
- Administración de empleados.
- Códigos temporales de autorización.
- Bloqueo y desbloqueo de cuentas.
- Bitácora de seguridad.
- Configuración empresarial.
- Diseño adaptable a dispositivos móviles.

## Tecnologías utilizadas

- PHP 8
- MySQL / MariaDB
- HTML5
- CSS3
- JavaScript
- PDO
- XAMPP
- Visual Studio Code
- GitHub

## Medidas de seguridad

- Contraseñas almacenadas mediante hash.
- Consultas preparadas con PDO.
- Protección mediante tokens CSRF.
- Validación de sesiones.
- Control de acceso basado en roles.
- Códigos de autorización de un solo uso.
- Códigos con vigencia de 15 minutos.
- Registro de accesos exitosos, fallidos y bloqueados.
- Restricción de módulos administrativos.

## Requisitos de instalación

- XAMPP.
- PHP 8.0 o superior.
- MySQL o MariaDB.
- Navegador web.

## Instalación

1. Descargar los archivos del repositorio.
2. Crear una carpeta llamada escudo360 dentro de:

   C:\xampp\htdocs\

3. Copiar los archivos PHP, CSS, JavaScript y SVG.
4. Iniciar Apache y MySQL desde XAMPP.
5. Abrir phpMyAdmin:

   http://localhost/phpmyadmin/

6. Crear una base de datos nueva llamada escudo360.
7. Importar el archivo escudo360_instalacion.sql.
8. Revisar la configuración de conexion.php.
9. Abrir el sistema:

   http://localhost/escudo360/login.php

No importar el archivo sobre una base de datos
existente sin realizar previamente un respaldo.

## Cuentas de demostración

### Administrador

- Correo: admin@escudo360.example
- Contraseña: DemoEscudo360!2026

### Empleado

- Correo: empleado@escudo360.example
- Contraseña: DemoEmpleado360!2026

El empleado requiere un código de autorización
generado por el administrador.

Estas credenciales son exclusivamente para
demostraciones locales. Deben cambiarse antes
de cualquier implementación real.

## Base de datos

El sistema cuenta con nueve tablas relacionadas:

- activos
- codigos_acceso
- diagnosticos
- empresas
- historial_accesos
- incidentes
- recomendaciones
- riesgos
- usuarios

## Impacto empresarial

Escudo360 permite centralizar la información
de seguridad, identificar áreas de mejora,
supervisar incidentes y fortalecer el control
de accesos dentro de la organización.

## Estado del proyecto

Versión: V4.1

Prototipo funcional para evaluación académica.

Los indicadores de seguridad son orientativos
y no sustituyen una auditoría profesional
de ciberseguridad.

## Institución

Universidad Mexiquense del Bicentenario (UMB).

Hackatón 2026.

## Aviso

Proyecto académico desarrollado para atender
las necesidades de ciberseguridad empresarial
de Logística Nova México.

Escudo360 PYME — Identifica riesgos.
Protege tu empresa.
