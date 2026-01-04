<?php
/**
 * Dashboard de Informações da Instalação - Docker LAMP Stack
 */

header('Content-Type: text/html; charset=utf-8');

$phpVersion = phpversion();
$extensions = get_loaded_extensions();
natcasesort($extensions);

// Função para testar conexão com MariaDB
function checkMariaDB() {
    try {
        $host = 'localhost';
        $user = 'root';
        $pass = getenv('MYSQL_ROOT_PASSWORD') ?: 'root';
        $conn = new PDO("mysql:host=$host", $user, $pass);
        return [true, $conn->getAttribute(PDO::ATTR_SERVER_VERSION)];
    } catch (PDOException $e) {
        return [false, $e->getMessage()];
    }
}

// Função para testar conexão com Redis
function checkRedis() {
    if (!extension_loaded('redis')) return [false, 'Extensão Redis não carregada'];
    try {
        if (!class_exists('Redis')) return [false, 'Classe Redis não encontrada'];
        $redisClass = 'Redis';
        $redis = new $redisClass();
        if (@$redis->connect('127.0.0.1', 6379)) {
            $info = $redis->info();
            return [true, $info['redis_version'] ?? 'Desconhecida'];
        }
        return [false, 'Não foi possível conectar ao Redis em 127.0.0.1:6379'];
    } catch (\Throwable $e) {
        return [false, $e->getMessage()];
    }
}

// Função para obter versão via CLI
function getCliVersion($command) {
    $output = @shell_exec($command . ' --version 2>&1');
    return $output ? trim($output) : 'Não encontrado';
}

list($dbStatus, $dbVersion) = checkMariaDB();
list($redisStatus, $redisVersion) = checkRedis();
$nodeVersion = getCliVersion('node');
$composerVersion = getCliVersion('composer');
$pythonVersion = getCliVersion('python3');

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status da Instalação - Docker LAMP</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #f4f7f6; color: #333; line-height: 1.6; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 30px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .card { padding: 20px; border: 1px solid #eee; border-radius: 8px; background: #fafafa; }
        .card h2 { margin-top: 0; font-size: 1.2em; color: #34495e; display: flex; align-items: center; justify-content: space-between; }
        .status { padding: 4px 8px; border-radius: 4px; font-size: 0.7em; text-transform: uppercase; font-weight: bold; }
        .status.ok { background: #d4edda; color: #155724; }
        .status.err { background: #f8d7da; color: #721c24; }
        .info-list { list-style: none; padding: 0; margin: 10px 0; }
        .info-list li { margin-bottom: 5px; font-size: 0.9em; }
        .info-list b { color: #555; }
        .ext-list { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 10px; }
        .ext-badge { background: #e9ecef; padding: 2px 8px; border-radius: 12px; font-size: 0.75em; color: #495057; border: 1px solid #dee2e6; }
        .footer { margin-top: 40px; text-align: center; font-size: 0.8em; color: #999; }
        a { color: #3498db; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="container">
    <h1>🚀 Docker LAMP Stack Status</h1>

    <div class="grid">
        <!-- PHP Card -->
        <div class="card">
            <h2>PHP <span class="status ok">Ativo</span></h2>
            <ul class="info-list">
                <li><b>Versão:</b> <?php echo $phpVersion; ?></li>
                <li><b>Interface:</b> <?php echo php_sapi_name(); ?></li>
                <li><b>Timezone:</b> <?php echo date_default_timezone_get(); ?></li>
                <li><b>Memory Limit:</b> <?php echo ini_get('memory_limit'); ?></li>
            </ul>
            <div class="ext-list">
                <?php foreach ($extensions as $ext): ?>
                    <span class="ext-badge"><?php echo $ext; ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Database Card -->
        <div class="card">
            <h2>MariaDB <span class="status <?php echo $dbStatus ? 'ok' : 'err'; ?>"><?php echo $dbStatus ? 'Conectado' : 'Erro'; ?></span></h2>
            <ul class="info-list">
                <li><b>Versão:</b> <?php echo $dbStatus ? $dbVersion : '---'; ?></li>
                <li><b>Usuário:</b> root</li>
                <li><b>Host:</b> localhost</li>
                <?php if (!$dbStatus): ?>
                    <li style="color:red; font-size:0.8em;"><?php echo $dbVersion; ?></li>
                <?php endif; ?>
            </ul>
            <p><a href="/phpmyadmin/" target="_blank">Acessar phpMyAdmin &rarr;</a></p>
        </div>

        <!-- Redis Card -->
        <div class="card">
            <h2>Redis <span class="status <?php echo $redisStatus ? 'ok' : 'err'; ?>"><?php echo $redisStatus ? 'Conectado' : 'Erro'; ?></span></h2>
            <ul class="info-list">
                <li><b>Versão:</b> <?php echo $redisStatus ? $redisVersion : '---'; ?></li>
                <li><b>Host:</b> 127.0.0.1:6379</li>
            </ul>
        </div>

        <!-- Extras Card -->
        <div class="card">
            <h2>Ferramentas CLI <span class="status ok">Pronto</span></h2>
            <ul class="info-list">
                <li><b>Node.js:</b> <?php echo $nodeVersion; ?></li>
                <li><b>Composer:</b> <?php echo $composerVersion; ?></li>
                <li><b>Python:</b> <?php echo $pythonVersion; ?></li>
            </ul>
        </div>
    </div>

    <div class="footer">
        Gerado automaticamente pelo sistema em <?php echo date('d/m/Y H:i:s'); ?>.
        <br>
        <a href="https://github.com/syspanel/docker-lampp-stack" target="_blank">Documentação do Projeto (GitHub)</a>
    </div>
</div>

</body>
</html>
