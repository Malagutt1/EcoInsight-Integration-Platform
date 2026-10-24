<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================
   VALIDA LOGIN
========================= */

if (
    !isset($_SESSION['idusuario']) ||
    !is_numeric($_SESSION['idusuario'])
) {
    session_unset();
    session_destroy();

    header('Location: ./');
    exit();
}