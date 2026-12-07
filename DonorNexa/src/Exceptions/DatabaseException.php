<?php
namespace App\Exceptions;

use Exception;

/** Thrown when MySQL cannot be reached or an SQL script fails. */
class DatabaseException extends Exception {}
