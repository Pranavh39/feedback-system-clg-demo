<?php
session_start();

/* Clear session */
$_SESSION = [];
session_destroy();

/* Redirect to animated page */
header("Location: logout.html");
exit;
