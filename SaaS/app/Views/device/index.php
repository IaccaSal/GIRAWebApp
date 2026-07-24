<?php
// ============================================================
//  GIRA · app/Views/device/index.php
// ============================================================

// Filtri attivi (struttura e stato disattivati)
$filtro_struttura = (int)($_GET['id_struttura'] ?? 0);
// Di default è 1 (nascosti), a meno che l'utente non scelga esplicitamente di mostrarli (?nascondi_off=0)
$nascondi_off     = isset($_GET['nascondi_off']) ? (int)$_GET['nascondi_off'] : 1;

// Filtro struttura
$device_filtrati  = $filtro_struttura
  ? array_filter($device, fn($d) => (int)$d['id_struttura'] === $filtro_struttura)
  : $device;

// Filtro dispositivi disattivati
if ($nascondi_off) {
  $device_filtrati = array_filter($device_filtrati, fn($d) => (int)$d['attivo'] === 1);
}

// Lista strutture uniche presenti nei device (per il dropdown filtro)
$strutture_uniche = [];
foreach ($device as $d) {
  $strutture_uniche[$d['id_struttura']] = $d['struttura_nome'];
}
asort($strutture_uniche);

$tot_disattivati = count(array_filter($device, fn($d) => (int)$d['attivo'] === 0));
?>

<div class="page-header">
  <div>
    <h1>Dispositivi</h1>
    <div class="page-header-sub"><?= count($device_filtrati) ?> sensori<?= $filtro_struttura ? ' · ' . htmlspecialchars($strutture_uniche[$filtro_struttura] ?? '') : '' ?></div>
  </div>
  <a href="<?= APP_URL ?>/device/crea<?= $filtro_struttura ? '?id_struttura=' . $filtro_struttura : '' ?>" class="btn btn--primary">+ Nuovo dispositivo</a>
</div>

<!-- Filtri (Struttura + On/Off Disattivati) -->
<div class="flex-center gap-sm" style="margin-bottom:var(--space-lg); flex-wrap:wrap;">
  <?php if (count($strutture_uniche) > 1): ?>
    <?php
    $tutte_params = [];
    if (!$nascondi_off) $tutte_params['nascondi_off'] = 0;
    $url_tutte = APP_URL . '/device' . (!empty($tutte_params) ? '?' . http_build_query($tutte_params) : '');
    ?>
    <a href="<?= $url_tutte ?>"
      class="btn btn--outline"
      <?= !$filtro_struttura ? 'style="color:var(--green); border-color:var(--green);"' : '' ?>>
      Tutte <span style="font-size:0.65rem; margin-left:4px; color:var(--muted);"><?= count($device) ?></span>
    </a>
    <?php foreach ($strutture_uniche as $sid => $snome): ?>
      <?php
      $tot = count(array_filter($device, fn($d) => (int)$d['id_struttura'] === (int)$sid));
      $s_params = ['id_struttura' => $sid];
      if (!$nascondi_off) $s_params['nascondi_off'] = 0;
      ?>
      <a href="<?= APP_URL ?>/device?<?= http_build_query($s_params) ?>"
        class="btn btn--outline"
        <?= $filtro_struttura === (int)$sid ? 'style="color:var(--green); border-color:var(--green);"' : '' ?>>
        <?= htmlspecialchars($snome) ?>
        <span style="font-size:0.65rem; margin-left:4px; color:var(--muted);"><?= $tot ?></span>
      </a>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php
  // Tasto On/Off per disattivati
  $toggle_params = [];
  if ($filtro_struttura) $toggle_params['id_struttura'] = $filtro_struttura;
  $toggle_params['nascondi_off'] = $nascondi_off ? 0 : 1;
  $url_toggle = APP_URL . '/device?' . http_build_query($toggle_params);
  ?>
  <a href="<?= $url_toggle ?>"
    class="btn btn--outline"
    <?= $nascondi_off ? 'style="color:var(--green); border-color:var(--green);"' : '' ?>
    title="Mostra o nascondi i dispositivi disattivati">
    <?= $nascondi_off ? 'disattivati -> on' : 'disattivati -> off' ?>
    <span style="font-size:0.65rem; margin-left:4px; color:var(--muted);"><?= $tot_disattivati ?></span>
  </a>
</div>

<!-- Lista device -->
<div class="table-stack">
  <?php if (empty($device_filtrati)): ?>
    <div class="table-row">
      <span class="table-row__label text-muted">Nessun device trovato.</span>
    </div>
  <?php else: ?>
    <?php foreach ($device_filtrati as $d): ?>
      <?php $offline = $d['ultimo_contatto'] === null || ($d['minuti_silenzio'] ?? 999) > 10; ?>
      <div class="table-row">

        <span class="status-dot <?= !$d['attivo'] ? 'status-dot--off' : ($offline ? 'status-dot--warn' : 'status-dot--ok') ?>"></span>

        <span class="table-row__label">
          <strong><?= htmlspecialchars($d['label'] ?? $d['mac']) ?></strong>
        </span>

        <span class="table-row__meta" style="min-width:140px;">
          <?= $d['area'] ? htmlspecialchars($d['area'] . ($d['subarea'] ? ' · ' . $d['subarea'] : '')) : '<span style="color:var(--muted);">—</span>' ?>
        </span>

        <?php if ((int)$d['tot_utenti_assegnati'] === 0 && $d['attivo']): ?>
          <span class="table-row__meta" style="color:var(--amber); font-size:0.72rem;" title="Nessun operatore assegnato">
            ⚠ Non assegnato
          </span>
        <?php else: ?>
          <span class="table-row__meta" style="color:var(--muted); font-size:0.72rem;">
            👤 <?= $d['tot_utenti_assegnati'] ?>
          </span>
        <?php endif; ?>

        <span class="table-row__meta" style="min-width:80px;">
          <?php if (!$d['attivo']): ?>
            <span style="color:var(--muted);">Disattivato</span>
          <?php elseif ($offline): ?>
            <span style="color:var(--amber);">Offline</span>
          <?php elseif ($d['posizione']): ?>
            <?php
            $is_validata = !empty($d['posizione_validata']) && $d['posizione'] === $d['posizione_validata'];
            $minuti_validati = (int)($d['minuti_validati'] ?? 0);
            $secondi_trascorsi = (int)($d['secondi_trascorsi_val'] ?? 0);
            $secondi_rimanenti = max(1, 180 - $secondi_trascorsi);
            ?>
            <span style="color:var(--text); <?= $is_validata ? 'font-weight:700;' : 'opacity:0.65;' ?>"
              <?= !$is_validata ? 'class="gira-countdown" data-seconds-left="' . $secondi_rimanenti . '"' : '' ?>>
              <?php if ($is_validata): ?>
                <?= htmlspecialchars($d['posizione']) ?> (<?= $minuti_validati ?>)
              <?php else: ?>
                <?= htmlspecialchars($d['posizione']) ?> (-<span class="timer-sec"><?= $secondi_rimanenti ?></span>s)
              <?php endif; ?>
            </span>
          <?php else: ?>
            <span style="color:var(--muted);">—</span>
          <?php endif; ?>
        </span>

        <?php if ($d['stato_batt'] !== null && $d['stato_batt'] > 0): ?>
          <span class="table-row__meta" style="color:<?= $d['stato_batt'] < 20 ? 'var(--amber)' : 'var(--muted)' ?>">
            🔋 <?= $d['stato_batt'] ?>%
          </span>
        <?php else: ?>
          <span class="table-row__meta" style="color:var(--muted);">🔋 —</span>
        <?php endif; ?>

        <div class="flex-center gap-sm">
          <a href="<?= APP_URL ?>/device/show/<?= $d['id'] ?>" class="btn btn--outline btn--icon" title="Dettaglio">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
              <circle cx="12" cy="12" r="3" />
            </svg>
          </a>
        </div>

      </div>
    <?php endforeach; ?>
  <?php endif; ?>
  <?php if (!empty($device_filtrati)): ?>
    <div style="margin-top:var(--space-md); padding-top:var(--space-sm); border-top:1px solid var(--border); font-size:0.68rem; color:var(--muted);">
      <strong>SUPINO (26)</strong> = posizione validata (minuti) &nbsp;·&nbsp; <span style="opacity:0.65;">SUPINO (-180s)</span> = in aggiornamento
    </div>
  <?php endif; ?>
</div>
<script>
  document.addEventListener('DOMContentLoaded', function() {

    // 1. Ticker per il countdown locale (ogni secondo)
    setInterval(() => {
      document.querySelectorAll('.gira-countdown').forEach(el => {
        let sec = parseInt(el.getAttribute('data-seconds-left'), 10);
        if (sec > 0) {
          sec--;
          el.setAttribute('data-seconds-left', sec);
          const timerSpan = el.querySelector('.timer-sec');
          if (timerSpan) timerSpan.textContent = sec;
        }
      });
    }, 1000);

    // 2. Polling silente (HTML-over-the-wire) per aggiornare lo stato reale dal server
    const intervalloPolling = 10000; // 10 secondi
    let timerPolling = null;

    function aggiornaTabella() {
      fetch(window.location.href)
        .then(response => response.text())
        .then(html => {
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, 'text/html');
          const nuovaTabella = doc.querySelector('.table-stack');

          if (nuovaTabella) {
            document.querySelector('.table-stack').innerHTML = nuovaTabella.innerHTML;
          }
        })
        .catch(err => console.error('Errore durante l\'aggiornamento dei device:', err));
    }

    function avviaPolling() {
      fermaPolling();
      timerPolling = setInterval(aggiornaTabella, intervalloPolling);
    }

    function fermaPolling() {
      if (timerPolling) clearInterval(timerPolling);
      timerPolling = null;
    }

    avviaPolling();

    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        fermaPolling();
      } else {
        aggiornaTabella();
        avviaPolling();
      }
    });

  });
</script>