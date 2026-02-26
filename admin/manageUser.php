<?php
require_once("../conn.php");
require_once("../model/user.php");        
require_once("../middleware/authMiddleware.php");
require_once("./header.php");
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_role') {
    header('Content-Type: application/json');
    $userId = intval($_POST['user_id'] ?? 0);
    $newRole = trim($_POST['role'] ?? '');
    $allowedRoles = ['admin', 'user']; 

    if ($userId && in_array($newRole, $allowedRoles)) {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        $stmt->bind_param("si", $newRole, $userId);
        echo $stmt->execute()
            ? json_encode(['success' => true])
            : json_encode(['success' => false, 'message' => 'DB error']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
    }
    exit;
}
?>

<head>
    <link rel="stylesheet" href="./css/managebookings.css">
    <style>
        /* ── Page Layout ── */
        .manage-users-section {
            min-height: 100vh;
            padding: 1.5rem;
            background-color: #f9fafb;
        }

        /* ── Header ── */
        .manage-users-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        .manage-users-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }

        /* ── Search Bar ── */
        .search-bar-wrapper {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .search-input-container {
            position: relative;
            flex: 1;
            max-width: 24rem;
        }
        .search-input-container .search-icon {
            position: absolute;
            top: 50%;
            left: 0.75rem;
            transform: translateY(-50%);
            color: #9ca3af;
            pointer-events: none;
            font-size: 0.875rem;
        }
        .search-input-container input {
            width: 100%;
            padding: 0.5rem 1rem 0.5rem 2.25rem;
            font-size: 0.875rem;
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            box-sizing: border-box;
            outline: none;
        }
        .search-input-container input:focus {
            border-color: transparent;
            box-shadow: 0 0 0 2px #3b82f6;
        }
        #searchCount {
            font-size: 0.875rem;
            color: #9ca3af;
        }

        /* ── Table Container ── */
        .table-container {
            overflow-x: auto;
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            border-radius: 0.75rem;
        }
        .users-table {
            width: 100%;
            text-align: left;
            border-collapse: collapse;
        }

        /* ── Table Head ── */
        .users-table thead {
            background-color: #f3f4f6;
            border-bottom: 1px solid #e5e7eb;
        }
        .users-table thead th {
            padding: 0.75rem 1rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b5563;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .users-table thead th.center {
            text-align: center;
        }

        /* ── Table Body ── */
        .users-table tbody {
            /* divide-y effect */
        }
        .users-table tbody tr {
            border-top: 1px solid #f3f4f6;
            transition: background-color 0.15s;
        }
        .users-table tbody tr:hover {
            background-color: #f9fafb;
        }
        .users-table tbody td {
            padding: 1rem;
            font-size: 0.875rem;
            color: #374151;
        }
        .users-table tbody td.text-medium {
            font-weight: 500;
            color: #111827;
        }
        .users-table tbody td.text-muted {
            color: #4b5563;
        }
        .users-table tbody td.text-center {
            text-align: center;
        }

        /* ── Role Select ── */
        .role-select {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            cursor: pointer;
            outline: none;
        }
        .role-select:focus {
            box-shadow: 0 0 0 2px #60a5fa;
        }

        /* ── Action Buttons ── */
        .actions-cell {
            display: flex;
            justify-content: center;
            gap: 0.75rem;
            align-items: center;
        }
        .save-role-btn {
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            color: #ffffff;
            background-color: #2563eb;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .save-role-btn:hover {
            background-color: #1d4ed8;
        }
        .save-role-btn.hidden {
            display: none;
        }
        .delete-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: #ef4444;
            transition: color 0.15s;
            font-size: 1rem;
            padding: 0;
        }
        .delete-btn:hover {
            color: #b91c1c;
        }

        /* ── Toast Container ── */
        #toastContainer {
            position: fixed;
            bottom: 1.5rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            pointer-events: none;
        }

        /* ── Toast Animation ── */
        @keyframes toastIn {
            from { opacity: 0; transform: translateY(10px) scale(.95); }
            to   { opacity: 1; transform: translateY(0)    scale(1);   }
        }
    </style>
</head>

<section class="manage-users-section">

    <header class="manage-users-header">
        <h2>Manage Users</h2>
    </header>

    <!-- Search Bar -->
    <div class="search-bar-wrapper">
        <div class="search-input-container">
            <span class="search-icon">
                <i class="fas fa-search"></i>
            </span>
            <input
                type="text"
                id="userSearch"
                placeholder="Search by name or email…"
            />
        </div>
        <span id="searchCount"></span>
    </div>

    <!-- Table -->
    <div class="table-container">
        <table class="users-table">
            <thead>
                <tr>
                    <th>S.N.</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Date of Birth</th>
                    <th>Role</th>
                    <th class="center">Actions</th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
                <?php
                if (isLoggedIn()) {
                    $userObj = new User($conn);
                    $result = $userObj->getAllUser();

                    if ($result['success']) {
                        $userData = $result['data'];
                        foreach($userData as $i => $u){
                            $role = htmlspecialchars($u['role'] ?? 'user');
                            ?>
                            <tr class="user-row">
                                <form action="utility/updateRole.php" method="post">
                                <td><?= $i + 1 ?></td>
                                <td class="text-medium searchable">
                                    <?php echo htmlspecialchars($u['firstName']); ?>
                                </td>
                                <td class="text-muted searchable">
                                    <?php echo htmlspecialchars($u['email']); ?>
                                </td>
                                <td class="text-muted">
                                    <?php echo htmlspecialchars($u['dateOfBirth']); ?>
                                </td>
                                <input type="text" name="userID" hidden value="<?php echo $u['userID']; ?>">
                                <td>
                                    <select
                                        class="role-select"
                                        data-user-id="<?php echo $u['userID']; ?>"
                                        data-original="<?php echo $role; ?>"
                                        name="role"
                                    >
                                        <option value="user"  <?php echo $role === 'user'  ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </td>
                                <td class="text-center">
                                    <div class="actions-cell">
                                        <button
                                            type="submit"
                                            class="save-role-btn hidden"
                                            data-user-id="<?php echo $u['userID']; ?>"
                                        >Save</button>
                                        <button
                                            type="button"
                                            onclick="confirmDeleteUser('<?php echo $u['userID']; ?>')"
                                            class="delete-btn"
                                            title="Delete user"
                                        >
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                                </form>
                            </tr>
                            <?php
                        }
                    } else {
                        echo "<tr><td colspan='6' style='padding:1.5rem;font-size:0.875rem;text-align:center;color:#9ca3af;'>No users found.</td></tr>";
                    }
                }
                ?>
            </tbody>
        </table>
    </div>

</section>

<!-- Toast -->
<div id="toastContainer"></div>

<script>
// ── Role change ─────────────────────────────────────────────────────
document.querySelectorAll('.role-select').forEach(select => {
    select.addEventListener('change', function () {
        const userId = this.dataset.userId;
        const saveBtn = document.querySelector(`.save-role-btn[data-user-id="${userId}"]`);
        this.value !== this.dataset.original
            ? saveBtn.classList.remove('hidden')
            : saveBtn.classList.add('hidden');
    });
});

// ── Search ──────────────────────────────────────────────────────────
const searchInput = document.getElementById('userSearch');
const searchCount = document.getElementById('searchCount');
const rows        = document.querySelectorAll('.user-row');

searchInput.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    let visible = 0;

    rows.forEach(row => {
        const text = [...row.querySelectorAll('.searchable')]
            .map(el => el.textContent.toLowerCase())
            .join(' ');
        const match = !q || text.includes(q);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
    });

    searchCount.textContent = q ? `${visible} result${visible !== 1 ? 's' : ''}` : '';
});

// ── Delete ──────────────────────────────────────────────────────────
function confirmDeleteUser(id) {
    if (confirm('Are you sure you want to delete this user?')) {
        window.location.href = `utility/deleteUser.php?id=${id}`;
    }
}
</script>

<?php
require_once "../components/Notificaton.php";
$status = isset($_GET['status']) ? $_GET['status'] : "";

if (!empty($status)) {
    if ($status == 'success') {
        showToast("Action Completed Successfully", 'success');
    } else if ($status == 'fail') {
        showToast("Unable to perform current action", 'error');
    }
}
?>