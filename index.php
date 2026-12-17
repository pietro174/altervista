<?php
// Richiede il login prima di accedere alla pagina
require_once "auth.php";
requireLogin();
require_once "config.php";

// Impostazioni paginazione: quanti record mostrare per pagina
$perPage = 20;

// Legge il termine di ricerca (nome o parte del nome)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Legge e valida il numero di pagina corrente
$page = isset($_GET['page']) && ctype_digit($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $perPage;

// Parametri comuni per costruire gli URL di paginazione mantenendo il filtro di ricerca
$urlParams = [];
if ($search !== '') {
    $urlParams['search'] = $search;
}

function pageUrl(int $page, array $urlParams): string {
    $params = array_merge($urlParams, ['page' => $page]);
    return 'index.php?' . http_build_query($params);
}

// 1. Conta il totale dei record (rispettando l'eventuale filtro di ricerca)
$countSql = "SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "employees`";
$countParams = [];
$countTypes = '';

if ($search !== '') {
    $countSql .= " WHERE name LIKE ?";
    $countParams[] = "%" . $search . "%";
    $countTypes .= 's';
}

$total = 0;
if ($stmt = mysqli_prepare($link, $countSql)) {
    if (!empty($countParams)) {
        mysqli_stmt_bind_param($stmt, $countTypes, ...$countParams);
    }
    if (mysqli_stmt_execute($stmt)) {
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_array($res, MYSQLI_ASSOC);
        $total = (int) ($row['total'] ?? 0);
    }
    mysqli_stmt_close($stmt);
}

// Calcola il totale delle pagine
$totalPages = (int) ceil($total / $perPage);
if ($totalPages < 1) {
    $totalPages = 1;
}
// Se la pagina richiesta è oltre l'ultima, riporta all'ultima valida
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// 2. Recupera i record della pagina corrente (con filtro di ricerca)
$sql = "SELECT * FROM `" . DB_PREFIX . "employees`";
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " WHERE name LIKE ?";
    $params[] = "%" . $search . "%";
    $types .= 's';
}

$sql .= " ORDER BY id ASC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$types .= 'ii';

$employees = [];
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $employees[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

// Intervallo dei record visualizzati (per il testo "da X a Y di Z")
$from = $total > 0 ? ($offset + 1) : 0;
$to = $total > 0 ? min($offset + count($employees), $total) : 0;
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Dipendenti</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <style>
        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            padding: 60px 0;
            color: #1e293b;
        }

        .wrapper {
            width: 1000px;
            max-width: 95%;
            margin: 0 auto;
        }

        .navbar-brand {
            font-weight: 800;
            letter-spacing: 1px;
        }

        .container-fluid {
            background: #ffffff;
            padding: 30px 35px;
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        header.d-flex {
            margin-bottom: 25px;
        }

        h2 {
            color: #0f172a;
            font-weight: 800;
            font-size: 26px;
            margin: 0;
        }

        .subtitle {
            color: #64748b;
            font-size: 14px;
            margin-top: 4px;
        }

        /* Barra di ricerca */
        .search-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
        }

        .search-field {
            display: flex;
            flex-direction: column;
            min-width: 260px;
            max-width: 100%;
        }

        .search-label {
            font-weight: 700;
            font-size: 14px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .input-search {
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            padding: 10px 16px;
            font-size: 15px;
            width: 100%;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .input-search:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
            outline: none;
        }

        .btn-search {
            background: #2563eb;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 700;
            color: white;
            font-size: 15px;
            transition: background 0.2s, transform 0.1s;
            margin-top: 8px;
            align-self: flex-start;
        }

        .btn-search:hover {
            background: #1d4ed8;
            color: white;
        }

        .btn-search:active {
            transform: translateY(1px);
        }

        .btn-reset {
            background: transparent;
            border: 1px solid #94a3b8;
            border-radius: 10px;
            padding: 10px 18px;
            color: #475569;
            font-weight: 600;
            font-size: 14px;
            margin-left: 8px;
            margin-top: 8px;
            align-self: flex-start;
        }

        .btn-reset:hover {
            background: #f1f5f9;
            border-color: #64748b;
            color: #0f172a;
        }


        /* Info risultati */
        .results-info {
            font-size: 14px;
            color: #475569;
            margin-bottom: 16px;
            font-weight: 600;
        }

        .results-info em {
            color: #2563eb;
            font-style: normal;
            font-weight: 700;
        }

        /* Tabella */
        .table {
            margin-top: 10px;
            border-radius: 12px;
            overflow: hidden;
            background: white;
        }

        .table thead {
            background: #0f172a;
            color: #ffffff;
        }

        .table th {
            padding: 16px;
            border: none;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #e2e8f0;
        }

        .table td {
            padding: 14px 16px;
            vertical-align: middle;
            color: #334155;
            font-size: 14px;
            border-color: #f1f5f9;
        }

        .table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .table tbody tr:hover {
            background: #eff6ff;
            transition: 0.2s;
        }

        table tr td:last-child {
            width: 150px;
            text-align: center;
        }

        .col-immagine {
            width: 90px;
            text-align: center;
        }

        .col-immagine img {
            max-width: 60px;
            max-height: 60px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            display: inline-block;
        }

        .badge-total {
            display: inline-block;
            background: #e0e7ff;
            color: #2563eb;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 800;
            margin-left: 10px;
        }

        /* Azioni */
        td a {
            color: #2563eb;
            font-size: 18px;
            text-decoration: none;
            transition: 0.2s;
            margin: 0 4px;
        }

        td a:hover {
            color: #111827;
            transform: translateY(-1px);
        }

        .btn-success {
            background: #2563eb;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 700;
            color: white;
            transition: 0.2s;
        }

        .btn-success:hover {
            background: #1d4ed8;
            color: white;
            transform: translateY(-2px);
        }

        .alert {
            border-radius: 12px;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #64748b;
        }

        .empty-state i {
            font-size: 60px;
            color: #cbd5e1;
            margin-bottom: 16px;
            display: block;
        }

        /* Paginazione */
        .pagination-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .pagination {
            margin: 0;
        }

        .pagination .page-link {
            color: #2563eb;
            border: 1px solid #e2e8f0;
            background: #fff;
            padding: 7px 14px;
            border-radius: 8px;
            margin: 0 3px;
            font-weight: 700;
            font-size: 14px;
        }

        .pagination .page-link:hover {
            background: #f1f5f9;
            border-color: #2563eb;
            color: #1d4ed8;
        }

        .pagination .page-item.active .page-link {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .pagination .page-item.disabled .page-link {
            color: #94a3b8;
            border-color: #e2e8f0;
            background: #fff;
            cursor: not-allowed;
        }

        .pagination-text {
            font-size: 14px;
            color: #475569;
            font-weight: 600;
        }

        /* Sessione utente e logout */
        .user-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .user-info {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .search-card {
                padding: 14px;
            }
            .input-search {
                width: 100%;
                margin-bottom: 10px;
            }
            .btn-search, .btn-reset {
                margin-left: 0;
                width: 100%;
            }
            .user-bar {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            .pagination-box {
                flex-direction: column;
                align-items: stretch;
            }
            .pagination {
                justify-content: center;
            }
        }
    </style>
</head>

<body>

    <div class="wrapper">
        <div class="container-fluid">

            <!-- Barra superiore con titolo e utente -->
            <header class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fa fa-users mr-2"></i>Gestione Dipendenti</h2>
                    <div class="subtitle">Database aziendale &bull; Cerca, visualizza e gestisci il personale</div>
                </div>
                <div class="user-bar">
                    <span class="user-info"><i class="fa fa-user-circle mr-2"></i>Utente: <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-danger btn-sm"><i class="fa fa-sign-out mr-1"></i> Esci</a>
                </div>
            </header>

            <!-- Messaggi di alert (import/cancella) -->
            <?php
            $importMsg = '';
            $importType = 'success';
            if (!empty($_GET['imported'])) {
                $importMsg = 'Importazione completata! Sono stati inseriti <strong>' . (int) $_GET['imported'] . '</strong> nuovi dipendenti da Mockaroo.';
            } elseif (!empty($_GET['import_error'])) {
                $importType = 'danger';
                $importMsg = !empty($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'Errore durante l\'importazione da Mockaroo.';
            } elseif (!empty($_GET['deleted'])) {
                $importMsg = 'Eliminati <strong>' . (int) $_GET['deleted'] . '</strong> dipendenti dal database.';
            } elseif (!empty($_GET['delete_error'])) {
                $importType = 'danger';
                $importMsg = 'Errore durante l\'eliminazione dei dipendenti.';
            }
            ?>
            <?php if ($importMsg !== ''): ?>
            <div class="alert alert-<?php echo $importType; ?> alert-dismissible fade show" role="alert">
                <?php echo $importMsg; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Chiudi"><span aria-hidden="true">&times;</span></button>
            </div>
            <?php endif; ?>

            <!-- Barra di ricerca -->
            <div class="search-card">
                <form action="index.php" method="get" class="flex-wrap">
                    <div class="search-field mb-3">
                        <label class="search-label d-block mb-2"><i class="fa fa-search mr-2"></i>Cerca per nome:</label>
                        <input type="text" name="search" class="input-search" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <button type="submit" class="btn-search"><i class="fa fa-search mr-2"></i>Cerca</button>
                    <?php if ($search !== ''): ?>
                        <a href="index.php" class="btn-reset ml-3"><i class="fa fa-times mr-2"></i>Annulla ricerca</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Bottone importazione da Mockaroo (POST come nell'approccio di riferimento) -->
            <div class="mb-3">
                <form action="import_mockaroo.php" method="post" style="display:inline;">
                    <input type="hidden" name="count" value="1000">
                    <button type="submit" class="btn btn-warning btn-lg" onclick="return confirm('Importare 1000 record da Mockaroo nella tabella dipendenti? I nuovi record verranno aggiunti a quelli esistenti.');">
                        <i class="fa fa-cloud-download mr-2"></i>Importa 1000 elementi da Mockaroo
                    </button>
                </form>
                <a href="create.php" class="btn btn-primary btn-lg ml-3">
                    <i class="fa fa-plus mr-2"></i>Aggiungi dipendente
                </a>
            </div>

            <!-- Contenuto principale -->
            <div class="row">
                <div class="col-md-12">

                    <?php if ($total > 0): ?>
                    <div class="results-info">
                        Mostrando <em><?php echo htmlspecialchars($from); ?></em> a <em><?php echo htmlspecialchars($to); ?></em>
                        di <em><?php echo htmlspecialchars($total); ?></em> dipendenti
                        <span class="badge-total"><?php echo htmlspecialchars($totalPages); ?> pagine</span>
                        <?php if ($search !== ''): ?>
                            <span class="badge-total" style="background:#dcfce7;color:#15803d;">Filtro attivo</span>
                        <?php endif; ?>
                    </div>

                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nome</th>
                                <th>Indirizzo</th>
                                <th>Stipendio</th>
                                <th>Immagine</th>
                                <th>Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id']); ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['address']); ?></td>
                                <td><?php echo htmlspecialchars($row['salary']); ?></td>
                                <td>
                                    <?php if (!empty($row['image'])): ?>
                                        <img src="<?php echo htmlspecialchars($row['image']); ?>" alt="Foto" style="max-height:50px; max-width:50px; border-radius:4px;">
                                    <?php else: ?>
                                        <span class="text-muted">Nessuna immagine</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="read.php?id=<?php echo $row['id']; ?>" class="mr-2" title="Visualizza" data-toggle="tooltip"><span class="fa fa-eye text-info"></span></a>
                                    <a href="update.php?id=<?php echo $row['id']; ?>" class="mr-2" title="Modifica" data-toggle="tooltip"><span class="fa fa-pencil text-primary"></span></a>
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" title="Elimina" data-toggle="tooltip"><span class="fa fa-trash text-danger"></span></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <!-- Stato vuoto -->
                    <?php if ($total === 0): ?>
                        <div class="empty-state">
                            <i class="fa fa-search"></i>
                            <h4><?php echo $search !== '' ? 'Nessun dipendente trovato.' : 'Nessun record presente nel database.'; ?></h4>
                            <?php if ($search !== ''): ?>
                                <p>Prova con un altro nome o <a href="index.php">annulla la ricerca</a>.</p>
                            <?php else: ?>
                                <p>Inizia aggiungendo un nuovo dipendente.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($total > 0): ?>
                    <!-- Paginazione -->
                    <div class="pagination-box">
                        <div class="pagination-text">
                            Pagina <strong><?php echo htmlspecialchars($page); ?></strong> di <strong><?php echo htmlspecialchars($totalPages); ?></strong>
                        </div>
                        <nav>
                            <ul class="pagination">
                                <!-- Indietro -->
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo $page <= 1 ? '#' : pageUrl($page - 1, $urlParams); ?>" aria-label="Indietro">
                                        <span aria-hidden="true">&laquo;</span> Indietro
                                    </a>
                                </li>

                                <!-- Numeri di pagina (range attorno alla corrente) -->
                                <?php
                                $range = 2;
                                $startPage = max(1, $page - $range);
                                $endPage   = min($totalPages, $page + $range);

                                // Prima pagina e puntini iniziali
                                if ($startPage > 1):
                                ?>
                                <li class="page-item"><a class="page-link" href="<?php echo pageUrl(1, $urlParams); ?>">1</a></li>
                                <?php if ($startPage > 2): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <?php endif; ?>

                                <!-- Pagine centrali -->
                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo pageUrl($i, $urlParams); ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>

                                <!-- Ultima pagina e puntini finali -->
                                <?php if ($endPage < $totalPages): ?>
                                <?php if ($endPage < $totalPages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item"><a class="page-link" href="<?php echo pageUrl($totalPages, $urlParams); ?>"><?php echo $totalPages; ?></a></li>
                                <?php endif; ?>

                                <!-- Avanti -->
                                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo $page >= $totalPages ? '#' : pageUrl($page + 1, $urlParams); ?>" aria-label="Avanti">
                                        Avanti <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>

                    <?php mysqli_close($link); ?>

                </div>
            </div>

        </div>
    </div>

</body>
</html>