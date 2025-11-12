<?php
require_once(__DIR__ . '/../includes/auth_check.php');
include '../includes/connection.php';

// Helpers tables optionnelles
function table_exists($db, $table_name) {
  $sql = "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?";
  if ($stmt = $db->prepare($sql)) {
    $stmt->bind_param("s", $table_name);
    if ($stmt->execute()) {
      $stmt->bind_result($cnt);
      $stmt->fetch();
      $stmt->close();
      return ((int)$cnt) > 0;
    }
    $stmt->close();
  }
  return false;
}
function count_rows_or_zero($db, $table_name) {
  try {
    if (!table_exists($db, $table_name)) { return 0; }
    $q = "SELECT COUNT(*) c FROM `".$table_name."`";
    $r = mysqli_query($db, $q);
    if ($r) { 
      $row = mysqli_fetch_assoc($r); 
      return isset($row['c']) ? (int)$row['c'] : 0; 
    }
  } catch (Throwable $e) {
    return 0;
  }
  return 0;
}

// Récupération du nom utilisateur (adapté à la base existante)
$userName = "Utilisateur";
if (isset($_SESSION['MEMBER_ID'])) {
    $id = $_SESSION['MEMBER_ID'];
    $qUser = mysqli_query($db, "SELECT USERNAME FROM users WHERE ID='" . mysqli_real_escape_string($db, $id) . "'");
    if ($qUser && ($row = mysqli_fetch_assoc($qUser))) {
        $userName = $row['USERNAME'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>MyPharma app - Tableau de bord</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body { background-color:#f8f9fc; font-family: 'Segoe UI', sans-serif; }
    .sidebar { background: linear-gradient(180deg,#4e2a84,#6f42c1); min-height:100vh; color:white; }
    .sidebar a { color:white; text-decoration:none; display:block; padding:10px; border-radius:8px; transition: transform .15s ease, background .15s ease; }
    .sidebar a:hover { background:rgba(255,255,255,0.18); transform: translateX(2px); }
    .card { border:none; border-radius:15px; box-shadow:0 4px 6px rgba(0,0,0,0.08); }
    .header { background:#fff; padding:15px 25px; margin-bottom:20px; border-radius:12px; box-shadow:0 2px 4px rgba(0,0,0,0.05); }
    .kpi-card { position: relative; overflow: hidden; }
    .kpi-card .icon-bg { position:absolute; right:-8px; top:-8px; opacity:0.15; font-size:72px; }
    .kpi-value { font-size:20px; }
    .quick-actions .btn { border-radius:10px; padding:.6rem .9rem; }
  </style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <nav class="col-md-2 sidebar p-3">
      <h3 class="text-center mb-4"><i class="fa fa-heartbeat me-2"></i>MyPharma</h3>
      <a href="index.php"><i class="fa fa-home me-2"></i> Tableau de bord</a>
      <a href="customer.php"><i class="fa fa-user me-2"></i> Patients</a>
      <a href="employee.php"><i class="fa fa-user-nurse me-2"></i> Employés</a>
      <a href="product.php"><i class="fa fa-capsules me-2"></i> Fournitures</a>
      <a href="list_exams.php"><i class="fa fa-x-ray me-2"></i> Imagerie</a>
      <a href="list_kine_sessions.php"><i class="fa fa-dumbbell me-2"></i> Kiné</a>
      <a href="list_lab_tests.php"><i class="fa fa-vials me-2"></i> Labo</a>
      <a href="supplier.php"><i class="fa fa-truck me-2"></i> Fournisseurs</a>
      <a href="user.php"><i class="fa fa-users me-2"></i> Comptes</a>
      <a href="logout.php" class="mt-3"><i class="fa fa-sign-out-alt me-2"></i> Déconnexion</a>
    </nav>

    <!-- Content -->
    <main class="col-md-10 p-4">
      <div class="header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h4 class="mb-0">Bonjour, <?php echo htmlspecialchars($userName); ?> 👋</h4>
        <div class="d-flex align-items-center gap-2">
          <div class="input-group input-group-sm" style="max-width:280px;">
            <span class="input-group-text bg-white"><i class="fa fa-search"></i></span>
            <input type="text" class="form-control" placeholder="Rechercher...">
          </div>
          <span class="text-muted small"><?php echo date("d/m/Y"); ?></span>
        </div>
      </div>

      <!-- Quick actions -->
      <div class="quick-actions mb-4">
        <div class="row g-2">
          <div class="col-auto"><a href="pos.php" class="btn btn-primary"><i class="fa fa-cash-register me-1"></i> Ouvrir POS</a></div>
          <div class="col-auto"><a href="add_patient.php" class="btn btn-outline-primary"><i class="fa fa-user-plus me-1"></i> Nouveau patient</a></div>
          <div class="col-auto"><a href="pro_add.php" class="btn btn-outline-secondary"><i class="fa fa-plus me-1"></i> Nouvelle fourniture</a></div>
        </div>
      </div>

      <div class="row g-4">
        <!-- Patients -->
        <div class="col-md-3">
          <div class="card text-white kpi-card" style="background: linear-gradient(135deg,#4e73df,#224abe);">
            <div class="card-body">
              <i class="fa fa-users icon-bg"></i>
              <div class="small opacity-75">Patients</div>
              <div class="kpi-value fw-bold">
                <?php $r=mysqli_query($db,"SELECT COUNT(*) c FROM customer"); $n=$r?mysqli_fetch_assoc($r):['c'=>0]; echo (int)$n['c']; ?>
              </div>
            </div>
          </div>
        </div>
        <!-- Employés -->
        <div class="col-md-3">
          <div class="card text-white kpi-card" style="background: linear-gradient(135deg,#1cc88a,#0f9d68);">
            <div class="card-body">
              <i class="fa fa-user-nurse icon-bg"></i>
              <div class="small opacity-75">Employés</div>
              <div class="kpi-value fw-bold">
                <?php $r=mysqli_query($db,"SELECT COUNT(*) c FROM employee"); $n=$r?mysqli_fetch_assoc($r):['c'=>0]; echo (int)$n['c']; ?>
              </div>
            </div>
          </div>
        </div>
        <!-- Fournisseurs -->
        <div class="col-md-3">
          <div class="card text-dark kpi-card" style="background: linear-gradient(135deg,#f6c23e,#e0a800);">
            <div class="card-body">
              <i class="fa fa-truck icon-bg"></i>
              <div class="small opacity-75">Fournisseurs</div>
              <div class="kpi-value fw-bold">
                <?php $r=mysqli_query($db,"SELECT COUNT(*) c FROM supplier"); $n=$r?mysqli_fetch_assoc($r):['c'=>0]; echo (int)$n['c']; ?>
              </div>
            </div>
          </div>
        </div>
        <!-- Comptes -->
        <div class="col-md-3">
          <div class="card text-white kpi-card" style="background: linear-gradient(135deg,#e74a3b,#be2617);">
            <div class="card-body">
              <i class="fa fa-user icon-bg"></i>
              <div class="small opacity-75">Comptes</div>
              <div class="kpi-value fw-bold">
                <?php $r=mysqli_query($db,"SELECT COUNT(*) c FROM users WHERE TYPE_ID=2"); $n=$r?mysqli_fetch_assoc($r):['c'=>0]; echo (int)$n['c']; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Grilles -->
      <div class="row mt-4 g-4">
        <!-- Imagerie -->
        <div class="col-md-4">
          <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="mb-0"><i class="fa fa-x-ray me-2 text-primary"></i> Imagerie Médicale</h6>
              <a href="list_exams.php" class="btn btn-sm btn-primary">Voir</a>
            </div>
            <p class="text-muted small mb-2"><?php echo count_rows_or_zero($db,'imaging_exams'); ?> examens</p>
          </div>
        </div>
        <!-- Kiné -->
        <div class="col-md-4">
          <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="mb-0"><i class="fa fa-dumbbell me-2 text-success"></i> Kinésithérapie</h6>
              <a href="list_kine_sessions.php" class="btn btn-sm btn-success">Voir</a>
            </div>
            <p class="text-muted small mb-2"><?php echo count_rows_or_zero($db,'kine_sessions'); ?> séances</p>
          </div>
        </div>
        <!-- Labo -->
        <div class="col-md-4">
          <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="mb-0"><i class="fa fa-vials me-2 text-warning"></i> Labo</h6>
              <a href="list_lab_tests.php" class="btn btn-sm btn-warning">Voir</a>
            </div>
            <p class="text-muted small mb-2"><?php echo count_rows_or_zero($db,'lab_tests'); ?> examens</p>
          </div>
        </div>
      </div>

      <!-- Fournitures récentes -->
      <div class="row mt-4 g-4">
        <div class="col-md-6">
          <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="mb-0"><i class="fa fa-list me-2"></i> Fournitures récentes</h6>
              <a href="product.php" class="btn btn-sm btn-outline-secondary">Voir toutes</a>
            </div>
            <ul class="list-group list-group-flush">
              <?php
                $q = mysqli_query($db, "SELECT NAME FROM product ORDER BY PRODUCT_ID DESC LIMIT 5");
                if ($q) {
                  while ($row = mysqli_fetch_assoc($q)) {
                    echo "<li class='list-group-item'>" . htmlspecialchars($row['NAME']) . "</li>";
                  }
                }
              ?>
            </ul>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card p-3">
            <h6 class="mb-3"><i class="fa fa-calendar-alt me-2"></i> Calendrier</h6>
            <div class="text-muted small">À intégrer: calendrier (FullCalendar) si nécessaire.</div>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
