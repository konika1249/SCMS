
<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$stmt = $pdo->query("SELECT * FROM departments ORDER BY department_id ASC");
$departments = $stmt->fetchAll();

include '../includes/header.php';
?>

<style>
.department-page {
    padding: 20px 0;
}

.department-back {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 16px;
    background: #172554;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 20px;
    transition: 0.2s;
}

.department-back:hover {
    background: #2563eb;
    color: white;
}

.department-search {
    max-width: 350px;
    width: 100%;
}

.department-search input {
    border-radius: 8px;
    padding: 10px 14px;
    border: 1px solid #dbe2ea;
}

.department-search input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}

.department-card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
}

.department-card .card-body {
    padding: 22px;
}

.department-table th,
.department-table td {
    vertical-align: middle;
    padding: 13px 15px;
}

.department-table thead th {
    white-space: nowrap;
}

.department-actions {
    display: flex;
    gap: 7px;
}

@media (max-width: 576px) {
    .department-heading {
        align-items: flex-start !important;
        flex-direction: column;
        gap: 12px;
    }

    .department-search {
        max-width: 100%;
    }

    .department-card .card-body {
        padding: 12px;
    }
}
</style>

<div class="container-fluid department-page">

    <!-- BACK TO DASHBOARD -->
    <a href="../dashboard.php" class="department-back">
        ← Back to Dashboard
    </a>

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4 department-heading">

        <div>
            <h3 class="mb-1">Manage Departments</h3>
            <p class="text-muted mb-0">
                View and manage all departments.
            </p>
        </div>

        <a href="add.php" class="btn btn-primary">
            + Add Department
        </a>

    </div>

    <!-- DEPARTMENT TABLE -->
    <div class="card shadow-sm department-card">

        <div class="card-body">

            <!-- SEARCH BAR -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">

                <h5 class="mb-0">Department List</h5>

                <div class="department-search">
                    <input
                        type="text"
                        id="departmentSearch"
                        class="form-control"
                        placeholder="🔍 Search by ID or department name..."
                    >
                </div>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-hover department-table">

                    <thead class="table-dark">
                        <tr>
                            <th>Department ID</th>
                            <th>Department Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody id="departmentTableBody">

                        <?php if (count($departments) > 0): ?>

                            <?php foreach ($departments as $department): ?>

                                <tr class="department-row">

                                    <td>
                                        <?= htmlspecialchars($department['department_id']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($department['department_name']) ?>
                                    </td>

                                    <td>
                                        <div class="department-actions">

                                            <a href="edit.php?id=<?= urlencode($department['department_id']) ?>"
                                               class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <a href="delete.php?id=<?= urlencode($department['department_id']) ?>"
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete this department?')">
                                                Delete
                                            </a>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="3" class="text-center text-muted">
                                    No departments found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        <tr id="noSearchResult" style="display:none;">
                            <td colspan="3" class="text-center text-muted">
                                No matching departments found.
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- LIVE SEARCH -->
<script>
document.getElementById('departmentSearch').addEventListener('input', function () {

    const searchValue = this.value.toLowerCase().trim();

    const rows = document.querySelectorAll('.department-row');

    let visibleCount = 0;

    rows.forEach(function (row) {

        const rowText = row.textContent.toLowerCase();

        if (rowText.includes(searchValue)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }

    });

    const noResult = document.getElementById('noSearchResult');

    if (visibleCount === 0 && rows.length > 0) {
        noResult.style.display = '';
    } else {
        noResult.style.display = 'none';
    }

});
</script>

<?php include '../includes/footer.php'; ?>
