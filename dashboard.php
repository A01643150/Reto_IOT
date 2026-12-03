<?php
require_once "conexion.php";

$dispositivos = [];
if ($resDisp = $conn->query("SELECT id, codigo, nombre, origen FROM dispositivo ORDER BY id ASC")) {
    while ($row = $resDisp->fetch_assoc()) $dispositivos[] = $row;
}

// Dispositivo seleccionado (por defecto ID 1 donde están los datos iniciales)
$disp_id = isset($_GET['disp']) ? intval($_GET['disp']) : 1;

// Indicadores 1 y 2: SpO2 y Frecuencia Cardíaca actuales
$pulso = ($r = $conn->query("SELECT pulso_bpm, spo2_pct, medido_en FROM sensor_pulso_spo2 WHERE dispositivo_id = $disp_id ORDER BY medido_en DESC LIMIT 1")) ? $r->fetch_assoc() : null;

// Indicador 3: Temperatura actual
$temp = ($r = $conn->query("SELECT temperatura_c, medido_en FROM sensor_temperatura WHERE dispositivo_id = $disp_id ORDER BY medido_en DESC LIMIT 1")) ? $r->fetch_assoc() : null;

// Indicador 4: Actividad e Inactividad (MPU6050)
$mov = ($r = $conn->query("SELECT actividad_g, inactividad_s, medido_en FROM sensor_movimiento WHERE dispositivo_id = $disp_id ORDER BY medido_en DESC LIMIT 1")) ? $r->fetch_assoc() : null;

// Indicador 5: Mínimo y Máximo de temperatura
$minMax = ($r = $conn->query("SELECT MIN(temperatura_c) AS t_min, MAX(temperatura_c) AS t_max FROM sensor_temperatura WHERE dispositivo_id = $disp_id")) ? $r->fetch_assoc() : null;

// Indicador 6: Contador de alarmas y listado de alarmas abiertas
$totalAlarmas = ($r = $conn->query("SELECT COUNT(*) AS total FROM alarma WHERE dispositivo_id = $disp_id")) ? ($r->fetch_assoc()['total'] ?? 0) : 0;
$alarmas = $conn->query("SELECT id, tipo, valor, activada_en FROM alarma WHERE dispositivo_id = $disp_id AND cerrada_en IS NULL ORDER BY activada_en DESC");

// Serie histórica (últimas 15 lecturas)
$labels = []; $dataBpm = []; $dataSpo2 = []; $filasTabla = [];
if ($resHist = $conn->query("SELECT medido_en, pulso_bpm, spo2_pct FROM sensor_pulso_spo2 WHERE dispositivo_id = $disp_id ORDER BY medido_en DESC LIMIT 15")) {
    while ($h = $resHist->fetch_assoc()) $filasTabla[] = $h;
    foreach (array_reverse($filasTabla) as $p) {
        $labels[]   = substr($p['medido_en'], 11, 8);
        $dataBpm[]  = $p['pulso_bpm'] !== null ? floatval($p['pulso_bpm']) : null;
        $dataSpo2[] = $p['spo2_pct'] !== null ? floatval($p['spo2_pct']) : null;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="refresh" content="5">
  <title>Dashboard IoT — reto_iot</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body { font-family: 'Segoe UI', Arial, sans-serif; background: #0f172a; color: #f8fafc; margin: 0; padding: 24px; }
    .topbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; }
    h1 { margin: 0; color: #38bdf8; font-size: 24px; }
    .sub { color: #94a3b8; font-size: 13px; margin-top: 4px; }
    select { background: #1e293b; color: #f8fafc; border: 1px solid #38bdf8; padding: 8px 12px; border-radius: 6px; font-size: 14px; cursor: pointer; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 28px; }
    .card { background: #1e293b; border-radius: 10px; padding: 18px; border-left: 4px solid #38bdf8; }
    .card.warn { border-left-color: #f59e0b; }
    .card.alert { border-left-color: #ef4444; }
    .card h3 { margin: 0 0 8px; font-size: 12px; color: #94a3b8; text-transform: uppercase; }
    .val { font-size: 26px; font-weight: bold; color: #ffffff; }
    .time { font-size: 12px; color: #64748b; margin-top: 8px; }
    .chart-box { background: #1e293b; border-radius: 10px; padding: 20px; margin-bottom: 28px; }
    h2 { font-size: 18px; color: #e2e8f0; margin: 0 0 12px; }
    table { width: 100%; border-collapse: collapse; background: #1e293b; border-radius: 8px; overflow: hidden; margin-bottom: 28px; }
    th, td { padding: 10px 14px; text-align: left; border-bottom: 1px solid #334155; font-size: 14px; }
    th { background: #334155; color: #e2e8f0; }
    .badge-alert { background: #ef4444; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
  </style>
</head>
<body>
  <div class="topbar">
    <div>
      <h1>Monitor Biométrico y Movimiento — Reto IoT</h1>
      <div class="sub">Base: <strong>reto_iot</strong> | 6 Indicadores activos | Refresco automático: 5 s</div>
    </div>
    <form method="GET">
      <select name="disp" onchange="this.form.submit()">
        <?php foreach ($dispositivos as $d): ?>
          <option value="<?= $d['id'] ?>" <?= ($d['id'] == $disp_id) ? 'selected' : '' ?>>
            ID <?= $d['id'] ?> — <?= htmlspecialchars($d['codigo']) ?> (<?= htmlspecialchars($d['origen']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="grid">
    <div class="card">
      <h3>1. SpO2 Actual</h3>
      <div class="val"><?= ($pulso && $pulso['spo2_pct'] !== null) ? $pulso['spo2_pct'] . ' %' : 'Sin dedo (NULL)' ?></div>
      <div class="time"><?= $pulso['medido_en'] ?? 'Sin registros' ?></div>
    </div>
    <div class="card">
      <h3>2. Frecuencia Cardíaca</h3>
      <div class="val"><?= ($pulso && $pulso['pulso_bpm'] !== null) ? $pulso['pulso_bpm'] . ' lpm' : 'Sin dedo (NULL)' ?></div>
      <div class="time"><?= $pulso['medido_en'] ?? 'Sin registros' ?></div>
    </div>
    <div class="card">
      <h3>3. Temperatura Actual</h3>
      <div class="val"><?= ($temp && $temp['temperatura_c'] !== null) ? $temp['temperatura_c'] . ' °C' : '--' ?></div>
      <div class="time"><?= $temp['medido_en'] ?? 'Sin registros' ?></div>
    </div>
    <div class="card">
      <h3>4. Actividad / Inactividad</h3>
      <div class="val"><?= ($mov && $mov['actividad_g'] !== null) ? $mov['actividad_g'] . ' g' : '--' ?></div>
      <div class="time">Inactivo: <?= $mov['inactividad_s'] ?? 0 ?> s | <?= $mov['medido_en'] ?? 'Sin registros' ?></div>
    </div>
    <div class="card warn">
      <h3>5. Mín / Máx Temperatura</h3>
      <div class="val"><?= ($minMax && $minMax['t_min'] !== null) ? $minMax['t_min'] . ' / ' . $minMax['t_max'] . ' °C' : '-- / --' ?></div>
      <div class="time">Rango histórico registrado</div>
    </div>
    <div class="card alert">
      <h3>6. Contador de Alarmas</h3>
      <div class="val"><?= $totalAlarmas ?> eventos</div>
      <div class="time">Total acumulado en BD</div>
    </div>
  </div>

  <div class="chart-box">
    <h2>Tendencia Histórica — Pulso (lpm) y SpO2 (%)</h2>
    <canvas id="graficaSignos" height="85"></canvas>
  </div>

  <h2>Alarmas Abiertas</h2>
  <table>
    <tr><th>ID</th><th>Tipo de Alarma</th><th>Valor</th><th>Activada en</th><th>Estado</th></tr>
    <?php if ($alarmas && $alarmas->num_rows > 0): ?>
      <?php while ($a = $alarmas->fetch_assoc()): ?>
        <tr>
          <td><?= $a['id'] ?></td>
          <td><?= htmlspecialchars($a['tipo']) ?></td>
          <td><?= $a['valor'] ?></td>
          <td><?= $a['activada_en'] ?></td>
          <td><span class="badge-alert">ABIERTA</span></td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="5">Sin alarmas abiertas en este momento.</td></tr>
    <?php endif; ?>
  </table>

  <h2>Últimas 15 Lecturas MAX30102</h2>
  <table>
    <tr><th>Fecha y Hora</th><th>Pulso (lpm)</th><th>SpO2 (%)</th></tr>
    <?php if (count($filasTabla) > 0): ?>
      <?php foreach ($filasTabla as $h): ?>
        <tr>
          <td><?= $h['medido_en'] ?></td>
          <td><?= $h['pulso_bpm'] ?? 'NULL' ?></td>
          <td><?= $h['spo2_pct'] ?? 'NULL' ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="3">Aún no hay lecturas registradas para este dispositivo.</td></tr>
    <?php endif; ?>
  </table>

  <script>
    const ctx = document.getElementById('graficaSignos');
    if (ctx && typeof Chart !== 'undefined') {
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: <?= json_encode($labels) ?>,
          datasets: [
            { label: 'Pulso (lpm)', data: <?= json_encode($dataBpm) ?>, borderColor: '#38bdf8', backgroundColor: 'rgba(56,189,248,0.15)', tension: 0.3, spanGaps: true },
            { label: 'SpO2 (%)', data: <?= json_encode($dataSpo2) ?>, borderColor: '#34d399', backgroundColor: 'rgba(52,211,153,0.15)', tension: 0.3, spanGaps: true }
          ]
        },
        options: { responsive: true, scales: { x: { ticks: { color: '#94a3b8' }, grid: { color: '#334155' } }, y: { ticks: { color: '#94a3b8' }, grid: { color: '#334155' } } }, plugins: { legend: { labels: { color: '#f8fafc' } } } }
      });
    }
  </script>
</body>
</html>