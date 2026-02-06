<?php
$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('DB_DATABASE') ?: '';
$user = getenv('DB_USERNAME') ?: '';
$pass = getenv('DB_PASSWORD') ?: '';

$stats = [
    'connected' => false,
    'error' => '',
    'tables' => [],
    'total_rows' => 0,
    'users' => [],
    'users_total' => 0,
];
$pdo = null;
$cohorts = [];
$projects = [];
$incidents = [];
$deployments = [];
$kpis = [];

function table_exists(PDO $pdo, string $db, string $table): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?");
    $stmt->execute([$db, $table]);
    return (int) $stmt->fetchColumn() > 0;
}

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $stats['connected'] = true;

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        $stats['tables'][] = ['name' => $t, 'rows' => $count];
        $stats['total_rows'] += $count;
    }

    if (table_exists($pdo, $db, 'users')) {
        $stats['users_total'] = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $stmt = $pdo->query("SELECT id, name, email, created_at FROM users ORDER BY id DESC LIMIT 6");
        $stats['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    if (table_exists($pdo, $db, 'kpis')) {
        $kpis = $pdo->query("SELECT metric, value, trend, updated_at FROM kpis ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    }
    if (table_exists($pdo, $db, 'cohorts')) {
        $cohorts = $pdo->query("SELECT name, start_date, end_date, students, status FROM cohorts ORDER BY start_date DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    if (table_exists($pdo, $db, 'projects')) {
        $projects = $pdo->query("SELECT name, owner, stage, health, updated_at FROM projects ORDER BY updated_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    if (table_exists($pdo, $db, 'incidents')) {
        $incidents = $pdo->query("SELECT service, severity, status, opened_at FROM incidents ORDER BY opened_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    }
    if (table_exists($pdo, $db, 'deployments')) {
        $deployments = $pdo->query("SELECT service, version, status, deployed_at FROM deployments ORDER BY deployed_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $stats['error'] = $e->getMessage();
}

$now = date('Y-m-d H:i:s');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Helm Weekly · Laravel Dashboard</title>
  <style>
    :root {
      --bg:#faf6f1;
      --ink:#1f2937;
      --muted:#6b7280;
      --brand:#0f766e;
      --accent:#c2410c;
      --card:#ffffff;
      --stroke:#e5e7eb;
      --ok:#16a34a;
      --fail:#dc2626;
    }
    * { box-sizing: border-box; }
    body {
      margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial;
      color: var(--ink);
      background: radial-gradient(1200px 800px at 10% 10%, #fde6d3, var(--bg));
    }
    .wrap { max-width: 1100px; margin: 0 auto; padding: 24px; }
    header {
      display:flex; align-items:center; justify-content:space-between; gap:16px;
      padding: 18px 0 10px;
    }
    .brand { display:flex; align-items:center; gap:14px; }
    .brand img { height: 42px; filter: drop-shadow(0 6px 12px rgba(14,165,233,.35)); }
    .brand-title { line-height: 1.1; }
    .brand-title strong { font-size: 20px; display:block; }
    .brand-title span { color: var(--muted); font-size: 12px; }

    .hero {
      margin-top: 10px; padding: 24px; border-radius: 16px; border:1px solid var(--stroke);
      background: linear-gradient(120deg, rgba(15,118,110,.10), rgba(194,65,12,.08));
      display:grid; grid-template-columns: 1.2fr .8fr; gap:16px;
    }
    .hero h1 { margin:0 0 8px; font-size: 28px; }
    .hero p { margin:0; color: var(--muted); }
    .cta {
      background: #fff7ed; border:1px solid #f5d0b3; border-radius: 14px; padding: 16px;
      display:flex; flex-direction:column; justify-content:center; gap:8px;
    }
    .cta .badge {
      align-self:flex-start; padding:6px 10px; border-radius:999px; font-size:12px;
      background: rgba(15,118,110,.12); color: var(--brand); border:1px solid rgba(15,118,110,.3);
    }
    .cta b { font-size: 16px; }
    .cta small { color: var(--muted); }

    .grid { display:grid; gap:16px; margin-top: 18px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .card { background: var(--card); border:1px solid var(--stroke); border-radius:12px; padding:16px; box-shadow: 0 6px 18px rgba(15,23,42,.06); }
    .label { color: var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.08em; }
    .value { font-size:20px; margin-top:6px; }
    .ok { color: var(--ok); }
    .fail { color: var(--fail); }
    .chip { display:inline-flex; align-items:center; padding:3px 8px; border-radius:999px; font-size:12px; border:1px solid var(--stroke); background:#f9fafb; }
    .chip.ok { border-color: rgba(22,163,74,.35); background: rgba(22,163,74,.12); color: var(--ok); }
    .chip.warn { border-color: rgba(194,65,12,.35); background: rgba(194,65,12,.12); color: var(--accent); }
    .chip.bad { border-color: rgba(220,38,38,.35); background: rgba(220,38,38,.12); color: var(--fail); }

    table { width:100%; border-collapse: collapse; margin-top: 10px; }
    th, td { text-align:left; padding:8px 10px; border-bottom:1px solid var(--stroke); }
    th { color: var(--muted); font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.06em; }

    .footer { color: var(--muted); font-size:12px; padding: 16px 0 8px; }
    a { color: var(--brand); text-decoration: none; }

    @media (max-width: 900px) { .hero { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="wrap">
    <header>
      <div class="brand">
        <img src="/assets/stemdo-logo.png" alt="Stemdo" />
        <div class="brand-title">
          <strong>Helm Weekly · Stemdo</strong>
          <span>Proyecto de despliegue con Helm</span>
        </div>
      </div>
      <div class="label">Proyecto Helm Weekly</div>
    </header>

    <section class="hero">
      <div>
        <h1>Helm Weekly · Estado del stack</h1>
        <p>Demo del chart Helm Weekly con Laravel + MySQL. Conexión directa a <b><?php echo htmlspecialchars($db); ?></b>.</p>
      </div>
      <div class="cta">
        <span class="badge">Helm Chart</span>
        <b>Laravel · MySQL · phpMyAdmin</b>
        <small>Repositorio Helm Weekly · Stemdo Huelva</small>
      </div>
    </section>

    <section class="grid">
      <div class="card">
        <div class="label">DB Status</div>
        <div class="value <?php echo $stats['connected'] ? 'ok' : 'fail'; ?>">
          <?php echo $stats['connected'] ? 'Connected' : 'Error'; ?>
        </div>
      </div>
      <div class="card">
        <div class="label">Tablas</div>
        <div class="value"><?php echo count($stats['tables']); ?></div>
      </div>
      <div class="card">
        <div class="label">Total filas</div>
        <div class="value"><?php echo $stats['total_rows']; ?></div>
      </div>
      <div class="card">
        <div class="label">Usuarios</div>
        <div class="value"><?php echo $stats['users_total']; ?></div>
      </div>
    </section>

    <section class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">KPIs Bootcamp DTO</div>
        <?php if ($stats['connected'] && count($kpis) > 0): ?>
          <table>
            <thead>
              <tr><th>Métrica</th><th>Valor</th><th>Tendencia</th><th>Actualizado</th></tr>
            </thead>
            <tbody>
              <?php foreach ($kpis as $k): ?>
                <tr>
                  <td><?php echo htmlspecialchars($k['metric']); ?></td>
                  <td><?php echo htmlspecialchars($k['value']); ?></td>
                  <td><?php echo htmlspecialchars($k['trend']); ?></td>
                  <td><?php echo htmlspecialchars($k['updated_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value">KPIs no disponibles.</div>
        <?php endif; ?>
      </div>
    </section>

    <section class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">Ultimos usuarios</div>
        <?php if ($stats['connected']): ?>
          <table>
            <thead>
              <tr><th>ID</th><th>Nombre</th><th>Email</th><th>Creado</th></tr>
            </thead>
            <tbody>
              <?php foreach ($stats['users'] as $u): ?>
                <tr>
                  <td><?php echo (int) $u['id']; ?></td>
                  <td><?php echo htmlspecialchars($u['name']); ?></td>
                  <td><?php echo htmlspecialchars($u['email']); ?></td>
                  <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value fail">Error: <?php echo htmlspecialchars($stats['error']); ?></div>
        <?php endif; ?>
      </div>
    </section>

    <section class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">Cohortes activas</div>
        <?php if ($stats['connected'] && count($cohorts) > 0): ?>
          <table>
            <thead>
              <tr><th>Cohorte</th><th>Inicio</th><th>Fin</th><th>Alumnos</th><th>Estado</th></tr>
            </thead>
            <tbody>
              <?php foreach ($cohorts as $c): ?>
                <tr>
                  <td><?php echo htmlspecialchars($c['name']); ?></td>
                  <td><?php echo htmlspecialchars($c['start_date']); ?></td>
                  <td><?php echo htmlspecialchars($c['end_date']); ?></td>
                  <td><?php echo (int) $c['students']; ?></td>
                  <td>
                    <?php
                      $status = strtolower((string) $c['status']);
                      $cls = $status === 'activo' ? 'ok' : ($status === 'finalizado' ? 'chip' : 'warn');
                    ?>
                    <span class="chip <?php echo $status === 'activo' ? 'ok' : ($status === 'riesgo' ? 'bad' : 'warn'); ?>">
                      <?php echo htmlspecialchars($c['status']); ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value">Cohortes no disponibles.</div>
        <?php endif; ?>
      </div>
    </section>

    <section class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">Proyectos en curso</div>
        <?php if ($stats['connected'] && count($projects) > 0): ?>
          <table>
            <thead>
              <tr><th>Proyecto</th><th>Owner</th><th>Fase</th><th>Salud</th><th>Actualizado</th></tr>
            </thead>
            <tbody>
              <?php foreach ($projects as $p): ?>
                <tr>
                  <td><?php echo htmlspecialchars($p['name']); ?></td>
                  <td><?php echo htmlspecialchars($p['owner']); ?></td>
                  <td><?php echo htmlspecialchars($p['stage']); ?></td>
                  <td>
                    <?php $h = strtolower((string) $p['health']); ?>
                    <span class="chip <?php echo $h === 'ok' ? 'ok' : ($h === 'riesgo' ? 'bad' : 'warn'); ?>">
                      <?php echo htmlspecialchars($p['health']); ?>
                    </span>
                  </td>
                  <td><?php echo htmlspecialchars($p['updated_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value">Proyectos no disponibles.</div>
        <?php endif; ?>
      </div>
    </section>

    <section class="grid">
      <div class="card">
        <div class="label">Incidencias recientes</div>
        <?php if ($stats['connected'] && count($incidents) > 0): ?>
          <table>
            <thead>
              <tr><th>Servicio</th><th>Sev</th><th>Estado</th><th>Inicio</th></tr>
            </thead>
            <tbody>
              <?php foreach ($incidents as $i): ?>
                <tr>
                  <td><?php echo htmlspecialchars($i['service']); ?></td>
                  <td><?php echo htmlspecialchars($i['severity']); ?></td>
                  <td><?php echo htmlspecialchars($i['status']); ?></td>
                  <td><?php echo htmlspecialchars($i['opened_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value">Sin incidencias.</div>
        <?php endif; ?>
      </div>
      <div class="card">
        <div class="label">Ultimos despliegues</div>
        <?php if ($stats['connected'] && count($deployments) > 0): ?>
          <table>
            <thead>
              <tr><th>Servicio</th><th>Versión</th><th>Estado</th><th>Fecha</th></tr>
            </thead>
            <tbody>
              <?php foreach ($deployments as $d): ?>
                <tr>
                  <td><?php echo htmlspecialchars($d['service']); ?></td>
                  <td><?php echo htmlspecialchars($d['version']); ?></td>
                  <td><?php echo htmlspecialchars($d['status']); ?></td>
                  <td><?php echo htmlspecialchars($d['deployed_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value">Sin despliegues.</div>
        <?php endif; ?>
      </div>
    </section>

    <section class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">Detalle de tablas</div>
        <?php if ($stats['connected']): ?>
          <table>
            <thead>
              <tr><th>Tabla</th><th>Filas</th></tr>
            </thead>
            <tbody>
              <?php foreach ($stats['tables'] as $t): ?>
                <tr>
                  <td><?php echo htmlspecialchars($t['name']); ?></td>
                  <td><?php echo (int) $t['rows']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value fail">Error: <?php echo htmlspecialchars($stats['error']); ?></div>
        <?php endif; ?>
      </div>
    </section>

    <div class="footer">Actualizado: <?php echo $now; ?></div>
  </div>
</body>
</html>
