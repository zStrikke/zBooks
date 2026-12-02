<?php

namespace App\Images;

use RuntimeException;

/**
 * El fichero pasó la validación (tipo y dimensiones de la cabecera), pero GD no
 * puede leerlo: datos rotos o un formato que no entiende, como un WebP animado.
 */
class UnreadableImage extends RuntimeException {}
