<?php

namespace App\Exceptions;

use RuntimeException;

/** Recusa vinda de um `raise exception` do banco; a mensagem pode ser mostrada na tela. */
class RegraDoBanco extends RuntimeException {}
