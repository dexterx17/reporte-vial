<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Vial Tungurahua — HGPT</title>
    <meta name="description"
        content="Portal ciudadano del Honorable Gobierno Provincial de Tungurahua para el monitoreo y reporte de la red vial provincial.">
    <meta name="theme-color" content="#1a5c34">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 overflow-hidden">
    <div id="app"></div>
</body>

</html>
