<?php

    // start session if not already started and enforce auto-logout
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['expire_time'])) {
        // Exempt `tv` user from server-side auto-logout enforcement
        if (!(isset($_SESSION['username']) && strcasecmp($_SESSION['username'], 'tv') === 0)) {
            if (time() > $_SESSION['expire_time']) {
                session_unset();
                session_destroy();
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    header('HTTP/1.1 401 Unauthorized');
                    echo 'SESSION_EXPIRED';
                } else {
                    header('Location: login.php');
                }
                exit();
            }
        }
    }

    // Inject auto logout script into HTML pages for non-AJAX requests.
    // This appends a <script src="auto_logout.js"></script> before </body>
    // so every page that includes config.php will get the client auto-logout.
    $inject_script = '<script src="auto_logout.js"></script>';
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
             strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if (!$isAjax) {
        if (!headers_sent()) {
            ob_start(function ($buffer) use ($inject_script) {
                $pos = stripos($buffer, '</body>');
                if ($pos !== false) {
                    return substr_replace($buffer, $inject_script . '</body>', $pos, 7);
                }
                return $buffer . $inject_script;
            });
        }
    }

    $hostname = "localhost";
    $username = "root";
    $password = "pgadmin";
    $databaseName = "ktlprolinedb";
    // connect to mysql database
    $db = mysqli_connect($hostname, $username, $password, $databaseName) or die("Server Error"); 

?>