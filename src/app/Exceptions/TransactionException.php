<?php

namespace App\Exceptions;

use Exception;

class TransactionException extends Exception
{
    protected $message = 'Transaction processing failed';
}
