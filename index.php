<?php
// Obtener versiones disponibles
$builds = [];
$data = @file_get_contents('https://facturascripts.com/DownloadBuild/');
if ($data) {
    $json = json_decode($data, true);
    if (!empty($json[0]['builds'])) {
        $builds = array_reverse(array_slice(array_column($json[0]['builds'], 'version'), -10));
    }
}

// Procesar formulario
if (!empty($_POST['nombre']) && !empty($_POST['version'])) {
    $nombre = $_POST['nombre'];
    $version = $_POST['version'];
    $destino = __DIR__ . "/$nombre";

    if (!is_dir($destino)) {
        $zip = __DIR__ . "/temporales/$version.zip";
        if (!file_exists($zip)) {
            if (!mkdir($concurrentDirectory = __DIR__ . '/temporales', 0777, true) && !is_dir($concurrentDirectory)) {
                throw new \RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
            }
            file_put_contents($zip, file_get_contents("https://facturascripts.com/DownloadBuild/1/$version"));
        }
        $tmp = __DIR__ . '/temporales/' . rand();
        if (!mkdir($tmp, 0777, true) && !is_dir($tmp)) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', $tmp));
        }
        $z = new ZipArchive();
        $z->open($zip);
        $z->extractTo($tmp);
        $z->close();
        rename("$tmp/facturascripts", $destino);
        rmdir($tmp);
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Listar carpetas existentes
$excluir = ['temporales', '.', '..'];
$carpetas = array_filter(scandir(__DIR__), fn($i) =>
        is_dir(__DIR__ . "/$i") && !in_array($i, $excluir) && $i[0] !== '.'
);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Instalador FS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-5">
<div class="row">
    <div class="col-9">
        <h4>Instalaciones</h4>
        <?php if (empty($carpetas)): ?>
            <p class="text-muted">No hay instalaciones todavía.</p>
        <?php else: ?>
            <div class="row row-cols-md-3 g-3">
                <?php foreach ($carpetas as $c): ?>
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <h5><?= htmlspecialchars($c) ?></h5>
                                <a href="<?= $c ?>" class="btn btn-sm btn-outline-primary" target="_blank">Abrir</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-3">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Nombre carpeta</label>
                <input type="text" class="form-control" name="nombre" value="prueba">
            </div>
            <div class="mb-3">
                <label class="form-label">Versión</label>
                <select class="form-select" name="version">
                    <?php foreach ($builds as $b): ?>
                        <option value="<?= htmlspecialchars($b['id'] ?? $b) ?>">
                            <?= htmlspecialchars($b['nombre'] ?? $b) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary">Crear</button>
        </form>
    </div>
</div>
</body>
</html>