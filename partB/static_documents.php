<?php
require_once '../db.php';
requireLogin();
$msg = '';

// Handle delete
if (isset($_GET['delete'])) {
    $row = $pdo->prepare("SELECT file_path FROM static_documents WHERE id=?");
    $row->execute([(int)$_GET['delete']]);
    $row = $row->fetch();
    if ($row && file_exists('../../' . $row['file_path'])) @unlink('../../' . $row['file_path']);
    $pdo->prepare("DELETE FROM static_documents WHERE id=?")->execute([(int)$_GET['delete']]);
    $msg = 'Document deleted.';
}

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    $category = $_POST['category'];
    $title = trim($_POST['document_title']);
    $file = $_FILES['pdf_file'];
    if ($file['error'] === 0 && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'pdf') {
        $fname = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
        $dest = 'uploads/' . $fname;
        if (!is_dir('uploads')) mkdir('uploads', 0755, true);
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $pdo->prepare("INSERT INTO static_documents (category, document_title, file_name, file_path) VALUES (?,?,?,?)")
                ->execute([$category, $title, $fname, 'partB/' . $dest]); // path relative to project root
            $msg = 'Document uploaded successfully.';
        } else {
            $msg_type = 'danger';
            $msg = 'Upload failed. Check folder permissions.';
        }
    } else {
        $msg = 'Only PDF files are accepted.';
    }
}

$docs = $pdo->query("SELECT * FROM static_documents ORDER BY category, uploaded_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$grouped = [];
foreach ($docs as $d) $grouped[$d['category']][] = $d;

$categories = [
    'Static Water Tank Location',
    'Fire Hydrant Location',
    'Standard Operating Fire Drill Procedure',
    'Fire Brigade Emergency Phone Numbers',
    'Fire Tender Vehicles',
    'Fire Precautions Dos and Donts',
    'HVF Fire Station Location',
    'Allied Fire Station Contacts'
];
$catIcons = [
    'Static Water Tank Location' => '🏊',
    'Fire Hydrant Location' => '🚒',
    'Standard Operating Fire Drill Procedure' => '📜',
    'Fire Brigade Emergency Phone Numbers' => '📞',
    'Fire Tender Vehicles' => '🚑',
    'Fire Precautions Dos and Donts' => '⚠️',
    'HVF Fire Station Location' => '📍',
    'Allied Fire Station Contacts' => '☎️',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Static Documents — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>📁 Part B — Static Reference Documents</h1><span class="date-badge"><?= date('d M Y') ?></span></div>
    <?php if (!empty($msg)): ?>
        <div class="alert alert-<?= isset($msg_type)?$msg_type:'success' ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="form-card">
        <h3>Upload New PDF Document</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group"><label>Category *</label>
                    <select name="category" required>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Document Title *</label>
                    <input type="text" name="document_title" required placeholder="e.g. Water Tank Map — 2024">
                </div>
                <div class="form-group"><label>PDF File *</label>
                    <input type="file" name="pdf_file" accept=".pdf" required>
                </div>
            </div>
            <button type="submit" class="btn-primary">⬆ Upload PDF</button>
        </form>
    </div>

    <?php foreach ($categories as $cat): ?>
    <div class="table-card" style="margin-bottom:18px;">
        <div class="table-header">
            <h3><?= ((isset($catIcons[$cat]) ? $catIcons[$cat] : '📄')) . ' ' . htmlspecialchars($cat) ?></h3>
        </div>
        <?php if (empty($grouped[$cat])): ?>
            <p class="empty-msg" style="padding:14px;">No documents uploaded yet for this category.</p>
        <?php else: ?>
        <div class="doc-grid" style="padding:0 4px 8px;">
            <?php foreach ($grouped[$cat] as $doc): ?>
            <div class="doc-card">
                <h4><?= htmlspecialchars($doc['document_title']) ?></h4>
                <p>Uploaded: <?= date('d M Y', strtotime($doc['uploaded_at'])) ?></p>
                <div class="doc-actions">
                    <a href="../../<?= htmlspecialchars($doc['file_path']) ?>" target="_blank">📄 View PDF</a>
                    <a href="../../<?= htmlspecialchars($doc['file_path']) ?>" download class="btn-sm" style="font-size:11px;padding:4px 10px;">⬇ Download</a>
                    <a href="?delete=<?= $doc['id'] ?>" class="btn-delete" onclick="return confirm('Delete this document?')">Delete</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
