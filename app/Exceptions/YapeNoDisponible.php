<?php

namespace App\Exceptions;

/** El Yape elegido ya se usó en otro cobro o su monto no coincide: deshace la venta. */
class YapeNoDisponible extends \RuntimeException
{
}
