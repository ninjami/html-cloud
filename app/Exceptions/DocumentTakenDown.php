<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\GoneHttpException;

/**
 * Thrown by route binding for a document removed for abuse: a 410, rendered as
 * the "removed" page or JSON in bootstrap/app.php.
 */
class DocumentTakenDown extends GoneHttpException
{
    public function __construct()
    {
        parent::__construct('Removed for abuse');
    }
}
