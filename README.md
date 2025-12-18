# Sistema de Evaluación 360°

Sistema integral para evaluaciones 360 grados que permite evaluar competencias empresariales desde múltiples perspectivas: jefe, subordinados, compañeros y autoevaluación.

## 🚀 Características Principales

- **Multi-empresa**: Soporte para múltiples empresas con configuraciones independientes
- **Gestión de Empleados**: Base de datos de empleados con número de ficha único
- **Evaluaciones 360°**: 4 tipos de evaluadores (jefe, subordinados, compañeros, autoevaluación)
- **9 Competencias**: Evaluación integral de competencias empresariales
- **38 Preguntas**: Cuestionario completo basado en mejores prácticas
- **Códigos QR**: Generación automática de códigos QR para facilitar el acceso
- **Reportes Visuales**: Gráficas interactivas con Chart.js
- **Análisis Comparativo**: Comparación entre tipos de evaluadores
- **Modo Flexible**: Ingreso manual o desde base de datos según configuración

## 📋 Competencias Evaluadas

1. **Liderazgo** (3 preguntas)
2. **Comunicación** (5 preguntas)
3. **Trabajo en equipo** (4 preguntas)
4. **Resolución de problemas** (6 preguntas)
5. **Mejora continua** (5 preguntas)
6. **Organización y administración del tiempo** (3 preguntas)
7. **Enfoque en el cliente** (5 preguntas)
8. **Pensamiento estratégico** (4 preguntas)
9. **Enfoque a resultados** (3 preguntas)

## 🛠 Instalación

### Requisitos
- PHP 7.4 o superior
- MySQL 5.7 o superior
- Apache/Nginx
- Composer
- Extensiones PHP: PDO, PDO_MySQL, GD

### Pasos de Instalación

1. **Clonar/Descargar** el proyecto en tu servidor web:
   ```bash
   git clone [repositorio] /path/to/web/360
   ```

2. **Instalar dependencias** con Composer:
   ```bash
   cd /path/to/web/360
   composer install
   ```

3. **Crear base de datos**:
   ```sql
   CREATE DATABASE evaluacion_360;
   ```

4. **Importar estructura**:
   ```bash
   mysql -u root -p evaluacion_360 < database.sql
   ```

5. **Configurar conexión** en `config/database.php`:
   ```php
   private $host = 'localhost';
   private $db_name = 'evaluacion_360';
   private $username = 'tu_usuario';
   private $password = 'tu_password';
   ```

6. **Crear carpetas necesarias**:
   ```bash
   mkdir -p assets/qr
   chmod 755 assets/qr
   ```

7. **Acceder al sistema**:
   ```
   http://localhost/web/360/
   ```

## 📁 Estructura del Proyecto

```
360/
├── admin/                  # Panel administrativo
│   ├── empresas.php       # Gestión de empresas
│   ├── empleados.php      # Gestión de empleados
│   ├── crear_evaluacion.php # Crear evaluaciones
│   ├── resultados.php     # Ver reportes
│   └── ajax/              # Endpoints AJAX
├── assets/                # Recursos estáticos
│   ├── css/              # Estilos
│   ├── js/               # JavaScript
│   ├── img/              # Imágenes
│   └── qr/               # Códigos QR generados
├── classes/              # Clases PHP
│   ├── Database.php      # Conexión BD
│   ├── Empresa.php       # Gestión empresas
│   ├── Empleado.php      # Gestión empleados
│   └── Evaluacion.php    # Gestión evaluaciones
├── config/               # Configuración
│   └── database.php      # Config BD
├── includes/             # Archivos incluidos
│   ├── header.php        # Header común
│   └── footer.php        # Footer común
├── index.php             # Página principal
├── responder.php         # Interfaz de evaluación
├── database.sql          # Estructura BD
├── composer.json         # Dependencias
└── README.md            # Este archivo
```

## 🎯 Uso del Sistema

### 1. Configuración Inicial

1. **Crear Empresa**:
   - Ir a "Administración > Empresas"
   - Llenar datos de la empresa
   - Seleccionar modo: Base de Datos o Manual

2. **Registrar Empleados**:
   - Ir a "Administración > Empleados"
   - Agregar empleados con número de ficha único

### 2. Crear Evaluación

1. **Nueva Evaluación**:
   - Ir a "Crear Evaluación"
   - Seleccionar empresa y empleado
   - Configurar fechas
   - Se genera código y QR automáticamente

2. **Compartir Evaluación**:
   - Enviar código a evaluadores
   - Compartir QR o URL directa
   - Cada evaluador especifica su relación

### 3. Responder Evaluación

1. **Acceso**:
   - Usar código en `responder.php`
   - Escanear QR
   - Acceder por URL directa

2. **Proceso**:
   - Ingresar número de ficha
   - Seleccionar tipo de evaluador
   - Completar 38 preguntas (escala 1-5)
   - Confirmar envío

### 4. Ver Resultados

1. **Reportes Disponibles**:
   - Promedio por competencia
   - Comparación entre evaluadores
   - Gráficas interactivas
   - Análisis de fortalezas/áreas de mejora
   - Recomendaciones de desarrollo

## 📊 Tipos de Reportes

### Cuantitativos
- Puntajes por competencia
- Promedios por grupo evaluador
- Comparativa autoevaluación vs evaluación externa
- Ranking y percentiles

### Cualitativos
- Fortalezas identificadas
- Áreas de oportunidad
- Plan de desarrollo sugerido
- Tendencias generales

### Visuales
- Gráfica de barras por competencia
- Comparativo por evaluador
- Gráfica circular de promedios
- Tabla comparativa completa

## 🔧 Personalización

### Agregar Competencias
Editar `classes/Empresa.php` en el método `crearCompetenciasDefault()`:

```php
$competencias = [
    'Nueva Competencia',
    // ... otras competencias
];
```

### Modificar Preguntas
Editar `classes/Empresa.php` en el método `crearPreguntasDefault()`:

```php
$preguntas = [
    [competencia_index, 'Nueva pregunta', numero_pregunta],
    // ... otras preguntas
];
```

### Cambiar Escala
Modificar en `database.sql` y formularios:
- `escala_min` y `escala_max` en tabla `preguntas`
- Rangos en formularios de respuesta
- Validaciones en JavaScript

## 🚨 Solución de Problemas

### Error de Conexión BD
- Verificar credenciales en `config/database.php`
- Confirmar que MySQL esté ejecutándose
- Verificar permisos de usuario

### QR no se genera
- Verificar que Composer esté instalado
- Comprobar permisos en carpeta `assets/qr/`
- Instalar extensión GD de PHP

### Gráficas no cargan
- Verificar conexión a internet (Chart.js CDN)
- Revisar errores JavaScript en consola
- Confirmar datos en base de datos

## 🔒 Seguridad

- Validación de datos en servidor y cliente
- Sanitización de entradas SQL
- Códigos únicos para evaluaciones
- Control de acceso por empresa
- Prevención de evaluaciones duplicadas

## 📝 Licencia

Este proyecto está bajo Licencia MIT. Ver `LICENSE` para más detalles.

## 🤝 Contribuir

1. Fork del proyecto
2. Crear rama feature (`git checkout -b feature/AmazingFeature`)
3. Commit cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abrir Pull Request

## 📞 Soporte

Para soporte técnico o consultas:
- Email: soporte@evaluacion360.com
- GitHub Issues: [Crear issue](https://github.com/usuario/evaluacion360/issues)
- Documentación: Ver carpeta `docs/`

---

**Desarrollado con ❤️ para mejorar la gestión de talento empresarial**