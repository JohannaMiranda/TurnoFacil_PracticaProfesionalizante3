# Registro de problemas técnicos

Registro de incidentes técnicos relevantes ocurridos durante el desarrollo del
proyecto, con su evidencia, para dejar constancia ante el docente conforme al canal
oficial de comunicación (categoría *Problemas técnicos* de las Discussions del
repositorio, punto 5.1 del Acta Acuerdo).

## 13/09/2026 — Falla al iniciar la transmisión en vivo por YouTube (desde las 19:30 hs)

- **Horario afectado**: sesión de trabajo declarada en la discusión de horario
  semanal, a partir de las 19:30 hs.
- **Momento de la captura**: 19:43:54 hs.

### Síntomas observados (YouTube Studio → Emisión en directo)

- El indicador de conexión de video figura en estado **"Mala"** tanto en la pista
  principal como en la de recorte automático.
- La emisión queda indefinidamente en **"Preparando emisión"**, sin llegar a pasar a
  estado en vivo.
- YouTube Studio muestra el mensaje de error: *"YouTube no recibe suficiente vídeo
  para garantizar una emisión fluida. Se producirá almacenamiento en..."*.

![Captura de YouTube Studio mostrando el error de conexión "Mala" y el mensaje "YouTube no recibe suficiente vídeo para garantizar una emisión fluida"](./evidencias/2026-09-13-1943-error-transmision-youtube.png)

### Diagnóstico preliminar

El mensaje de YouTube indica que el codificador (OBS) no está enviando el bitrate de
video mínimo necesario de forma sostenida, lo que apunta a un problema de ancho de
banda de subida o de configuración del stream del lado de quien transmite, y no a una
falla del servicio de YouTube.

### Estado

En investigación al momento de este registro. Este archivo se actualiza cuando se
confirme la causa y la resolución.
