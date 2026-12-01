<?php
session_start();
if (!isset($_SESSION['id_persona'], $_SESSION['rol']) || $_SESSION['rol'] !== 'user'){
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>hola usuario</h1>
    <h2><a href="logout.php">Cerrar Sesion</a></h2>
</body>
</html>