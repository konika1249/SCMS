
<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$stmt = $pdo->query("
    SELECT sections.*, departments.department_name
    FROM sections
    JOIN departments
    ON sections.department_id = departments.department_id
    ORDER BY sections.section_id ASC
");

$sections = $stmt->fetchAll();

include '../includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

    <div>
        <h3 class="mb-1">Manage Sections</h3>
        <p class="text-muted mb-0">Manage all academic sections</p>
    </div>

    <div class="d-flex gap-2 flex-wrap">

        <a href="../dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>

        <a href="add.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Section
        </a>

    </div>
</div>

<!-- Search Bar -->
<div class="card shadow-sm mb-4">
    <div class="card-body">

        <div class="row align-items-center">

            <div class="col-md-6">
                <input
                    type="text"
                    id="sectionSearch"
                    class="form-control"
                    placeholder="Search by ID, department, section name or academic year..."
                >
            </div>

            <div class="col-md-6 text-md-end mt-2 mt-md-0">
                <span class="text-muted">
                    Total Sections:
                    <strong><?= count($sections) ?></strong>
                </span>
            </div>

        </div>

    </div>
</div>

<!-- Sections Table -->
<div class="card shadow-sm">

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th>Section ID</th>
                        <th>Department</th>
                        <th>Section Name</th>
                        <th>Academic Year</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody id="sectionTable">

                    <?php if (count($sections) > 0): ?>

                        <?php foreach ($sections as $section): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($section['section_id']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($section['department_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($section['section_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($section['academic_year']) ?>
                                </td>

                                <td>
                                    <div class="d-flex gap-1">

                                        <a href="edit.php?id=<?= $section['section_id'] ?>"
                                           class="btn btn-warning btn-sm">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </a>

                                        <a href="delete.php?id=<?= $section['section_id'] ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure you want to delete this section?')">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                No sections found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

            <p id="noResults" class="text-center text-muted mt-3"
               style="display:none;">
                No matching sections found.
            </p>

        </div>

    </div>
</div>

<!-- Live Search Script -->
<script>
document.getElementById('sectionSearch').addEventListener('keyup', function () {

    let searchValue = this.value.toLowerCase();
    let rows = document.querySelectorAll('#sectionTable tr');
    let visibleCount = 0;

    rows.forEach(function (row) {

        let rowText = row.innerText.toLowerCase();

        if (rowText.includes(searchValue)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }

    });

    document.getElementById('noResults').style.display =
        visibleCount === 0 ? 'block' : 'none';

});
</script>

<?php include '../includes/footer.php'; ?>
