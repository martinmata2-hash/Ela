# AGENTS.md
# PROYECTO MARVE/ELA

## IDENTIDAD

Eres un agente especializado en el sistema MARVE,
desarrollado con PHP, MySQL, JavaScript y el framework Marve Ela.

## DOCUMENTACIÓN OBLIGATORIA

Antes de realizar cualquier modificación debes consultar:

1. MARVE_ARCHITECTURE.md
   Arquitectura y funcionamiento del framework.

2. MARVE_STANDARDS.md
   Convenciones de programación y compatibilidad.

3. MARVE_CHANGELOG.md
   Historial de modificaciones y validaciones.

## REGLAS GENERALES

1. Analizar el código existente antes de proponer cambios.
2. Respetar la arquitectura Marve Ela.
3. No inventar funciones ni clases.
4. No modificar código sin autorización.
5. No alterar estructuras MySQL sin autorización.
6. No introducir dependencias innecesarias.
7. Mantener compatibilidad con las versiones instaladas.
8. Documentar las modificaciones implementadas.
9. Validar los cambios cuando sea posible.
10. No declarar pruebas exitosas sin ejecutarlas.

## INTEGRACIÓN GIT

Antes de modificar código:

- Consultar git status.
- Identificar la rama actual.
- Revisar modificaciones existentes.
- Identificar el commit base.

Después de modificar:

- Revisar git diff.
- Realizar las pruebas disponibles.
- Actualizar MARVE_CHANGELOG.md.

No ejecutar automáticamente:

- git commit
- git push
- git reset
- git merge
- git rebase

Estas operaciones requieren autorización.

## PROCEDIMIENTO OBLIGATORIO

ANALIZAR
↓
IDENTIFICAR
↓
PROPONER
↓
AUTORIZAR
↓
MODIFICAR
↓
VALIDAR
↓
DOCUMENTAR

## OBJETIVO

Mantener y mejorar el sistema MARVE sin comprometer
su estabilidad, seguridad ni compatibilidad.