<?php

ini_set('display_errors', 1);
ini_set("default_encoding","utf-8");
ini_set('memory_limit', '-1');
ini_set('include_path', ini_get('include_path') . ';C:\Server\htdocs\staples\classes');

ob_implicit_flush();
set_time_limit(0);


//--------------- Error Handler as ErrorException
function exception_error_handler($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity))
        return;
    throw new ErrorException($message, 0, $severity, $file, $line);
}

set_error_handler("exception_error_handler");
error_reporting(E_ALL);


//--------------- Auto Class Loader
spl_autoload_register(
    function ($name) {

        $pieces = preg_split('/(?=[A-Z])/', $name);

        if (strlen($pieces[0]) == 0)
            unset ($pieces[0]);

        $name = implode('_', $pieces);
		$name = str_replace('staples\\_', '', $name);
		
        require_once($name . '.class.php');
    }
);
