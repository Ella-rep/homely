<?php

namespace App\Exception;

final class LastAdminException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Impossible : c\'est le dernier compte administrateur.');
    }
}
