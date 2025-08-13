<?php
// Simple file-based "database"
$usersFile = __DIR__ . '/users.json';
if (!file_exists($usersFile)) {
    file_put_contents($usersFile, json_encode([]));
}

// Helper to read users list
function getUsers() {
    global $usersFile;
    $json = file_get_contents($usersFile);
    $users = json_decode($json, true);
    if (!is_array($users)) {
        $users = [];
    }
    return $users;
}

// Helper to save users list
function saveUsers($users) {
    global $usersFile;
    file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));
}

// Handle AJAX API actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'];
    $users = getUsers();

    if ($action === 'add' || $action === 'edit') {
        // Validate input
        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'User';
        $status = $_POST['status'] ?? 'Active';

        if ($name === '' || $email === '') {
            echo json_encode(['success' => false, 'msg' => 'Name and Email are required.']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'msg' => 'Email is not valid.']);
            exit;
        }

        // Check duplicate email
        $emailExists = false;
        foreach ($users as $u) {
            if ($u['email'] === $email && $u['id'] !== $id) {
                $emailExists = true;
                break;
            }
        }
        if ($emailExists) {
            echo json_encode(['success' => false, 'msg' => 'Email already exists.']);
            exit;
        }

        if ($action === 'add') {
            // Generate a new unique ID
            $maxId = 0;
            foreach ($users as $u) {
                if ($u['id'] > $maxId) {
                    $maxId = $u['id'];
                }
            }
            $newId = $maxId + 1;
            $avatarId = rand(1, 70); // random avatar id for placeholder image

            $users[] = [
                'id' => $newId,
                'avatar' => "https://i.pravatar.cc/64?img=$avatarId",
                'name' => htmlspecialchars($name, ENT_QUOTES),
                'email' => htmlspecialchars($email, ENT_QUOTES),
                'role' => $role,
                'status' => $status,
            ];
            saveUsers($users);
            echo json_encode(['success' => true, 'msg' => 'User added successfully.']);
            exit;
        } else {
            // Edit user
            $found = false;
            foreach ($users as &$u) {
                if ($u['id'] == $id) {
                    $u['name'] = htmlspecialchars($name, ENT_QUOTES);
                    $u['email'] = htmlspecialchars($email, ENT_QUOTES);
                    $u['role'] = $role;
                    $u['status'] = $status;
                    $found = true;
                    break;
                }
            }
            if ($found) {
                saveUsers($users);
                echo json_encode(['success' => true, 'msg' => 'User updated successfully.']);
            } else {
                echo json_encode(['success' => false, 'msg' => 'User not found.']);
            }
            exit;
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $found = false;
        foreach ($users as $key => $user) {
            if ($user['id'] == $id) {
                unset($users[$key]);
                $found = true;
                break;
            }
        }
        if ($found) {
            $users = array_values($users); // reindex
            saveUsers($users);
            echo json_encode(['success' => true, 'msg' => 'User deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'User not found.']);
        }
        exit;
    } elseif ($action === 'get') {
        $id = $_POST['id'] ?? '';
        foreach ($users as $u) {
            if ($u['id'] == $id) {
                echo json_encode(['success' => true, 'user' => $u]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'msg' => 'User not found.']);
        exit;
    }

    // Unknown action
    echo json_encode(['success' => false, 'msg' => 'Invalid action.']);
    exit;
}

// Default: render page with initial users data
$users = getUsers();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>User Management System</title>
<style>
  /* Reset and base */
  * {
    box-sizing: border-box;
  }
  body {
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f3f4f6;
    color: #1f2937;
    display: flex;
    min-height: 100vh;
  }
  /* Sidebar */
  aside {
    width: 280px;
    background-color: #111827;
    color: #d1d5db;
    display: flex;
    flex-direction: column;
  }
  .logo {
    font-weight: 700;
    font-size: 1.5rem;
    padding: 1.5rem 1.25rem;
    border-bottom: 1px solid #374151;
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }
  .logo span {
    font-size: 1.5rem;
  }
  nav {
    flex-grow: 1;
    padding: 1rem 0;
  }
  nav a {
    display: flex;
    align-items: center;
    padding: 0.75rem 1.5rem;
    color: inherit;
    text-decoration: none;
    gap: 0.75rem;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 0.2s;
  }
  nav a span:first-child {
    font-size: 1.2rem;
  }
  nav a:hover {
    background-color: #374151;
    color: white;
  }
  nav a.active {
    background-color: #2563eb;
    color: white;
    font-weight: 700;
  }
  nav a.logout {
    margin-top: auto;
    border-top: 1px solid #374151;
  }

  /* Main content */
  main {
    flex-grow: 1;
    padding: 2.5rem 3rem;
    background: #f3f4f6;
    overflow-x: auto;
  }
  main h1 {
    font-size: 2.25rem;
    font-weight: 700;
    margin: 0 0 0.25rem 0;
  }
  main p.description {
    font-weight: 500;
    color: #6b7280;
    margin-top: 0;
    margin-bottom: 1.5rem;
  }
  .top-controls {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 1.5rem;
  }
  button#addUserBtn {
    background-color: #4f46e5;
    color: white;
    border: none;
    border-radius: 0.375rem;
    padding: 0.5rem 1.25rem;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: background-color 0.3s;
  }
  button#addUserBtn:hover {
    background-color: #4338ca;
  }

  /* Table */
  table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 0.8rem;
    min-width: 700px;
    background: transparent;
  }
  thead th {
    text-align: left;
    padding: 0.75rem 1rem;
    font-weight: 600;
    color: #4b5563;
    font-size: 0.875rem;
    border-bottom: 1px solid #e5e7eb;
    background: #f9fafb;
    vertical-align: bottom;
  }
  tbody tr {
    background-color: white;
    border-radius: 0.5rem;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.05);
    transition: box-shadow 0.2s;
  }
  tbody tr:hover {
    box-shadow: 0 4px 6px rgb(0 0 0 / 0.1);
  }
  tbody td {
    padding: 0.75rem 1rem;
    vertical-align: middle;
    font-weight: 500;
    font-size: 0.95rem;
  }
  tbody td:first-child {
    width: 3.5rem;
    font-weight: 600;
    color: #374151;
  }
  tbody td.avatar-cell {
    width: 3.75rem;
  }
  tbody td.avatar-cell img {
    width: 40px;
    height: 40px;
    border-radius: 9999px;
    object-fit: cover;
  }
  tbody td.role-cell,
  tbody td.status-cell {
    width: 6rem;
    text-align: center;
    font-weight: 600;
  }
  tbody td.status-cell span {
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 700;
    user-select: none;
  }
  tbody td.status-cell .active {
    background-color: #bbf7d0;
    color: #15803d;
  }
  tbody td.status-cell .inactive {
    background-color: #e5e7eb;
    color: #6b7280;
  }

  tbody td.actions-cell {
    width: 10rem;
    text-align: right;
  }
  button.action-btn {
    all: unset;
    cursor: pointer;
    padding: 0.25rem 0.5rem;
    margin-left: 0.5rem;
    border-radius: 0.375rem;
    font-size: 0.9rem;
    font-weight: 600;
    user-select: none;
    transition: background-color 0.25s;
  }
  button.action-btn.edit {
    background-color: #fbbf24;
    color: white;
  }
  button.action-btn.edit:hover {
    background-color: #d97706;
  }
  button.action-btn.view {
    background-color: #06b6d4;
    color: white;
  }
  button.action-btn.view:hover {
    background-color: #0e7490;
  }
  button.action-btn.delete {
    background-color: #dc2626;
    color: white;
  }
  button.action-btn.delete:hover {
    background-color: #991b1b;
  }

  /* Modal Styles */
  .modal-backdrop {
    position: fixed;
    inset: 0;
    background-color: rgb(31 41 55 / 0.5);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 1000;
  }
  .modal-backdrop.active {
    display: flex;
  }
  .modal {
    background: white;
    border-radius: 0.5rem;
    width: 380px;
    max-width: 95vw;
    box-shadow: 0 10px 25px rgb(0 0 0 / 0.1);
    padding: 1.5rem 2rem;
    position: relative;
  }
  .modal h2 {
    margin-top: 0;
    margin-bottom: 1rem;
    font-weight: 700;
    font-size: 1.5rem;
    color: #111827;
  }
  .modal form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
  }
  .modal label {
    font-weight: 600;
    font-size: 0.9rem;
    color: #374151;
  }
  .modal input[type="text"],
  .modal input[type="email"],
  .modal select {
    padding: 0.5rem 0.65rem;
    font-size: 1rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.375rem;
    transition: border-color 0.3s;
    width: 100%;
  }
  .modal input[type="text"]:focus,
  .modal input[type="email"]:focus,
  .modal select:focus {
    outline: none;
    border-color: #4f46e5;
    box-shadow: 0 0 4px #c7d2fe;
  }
  .modal .form-buttons {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    margin-top: 0.5rem;
  }
  .modal button[type="submit"] {
    background-color: #4f46e5;
    color: white;
    border: none;
    padding: 0.5rem 1.25rem;
    border-radius: 0.375rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.25s;
  }
  .modal button[type="submit"]:hover {
    background-color: #4338ca;
  }
  .modal button.cancel-btn {
    background-color: #6b7280;
    color: white;
  }
  .modal button.cancel-btn:hover {
    background-color: #4b5563;
  }

  /* Responsive */
  @media (max-width: 768px) {
    aside {
      width: 220px;
    }
    main {
      padding: 2rem 1.5rem;
    }
    table {
      min-width: 0;
      display: block;
      overflow-x: auto;
    }
  }
</style>
</head>
<body>
  <aside>
    <div class="logo" aria-label="IMS/POS Logo">
      <span>🏪</span>
      <span>IMS/POS</span>
    </div>
    <nav aria-label="Main sidebar navigation">
      <a href="#" aria-current="false"><span>🎨</span>User Dashboard</a>
      <a href="#" aria-current="false"><span>📦</span>Inventory Management</a>
      <a href="#" aria-current="false"><span>💳</span>Point of Sale</a>
      <a href="#" aria-current="true" class="active"><span>⚙️</span>User Management</a>
      <a href="#" aria-current="false"><span>🔔</span>Notifications</a>
      <a href="#" aria-current="false"><span>📨</span>Requests</a>
      <a href="#" aria-current="false"><span>🎧</span>Customer Support</a>
      <a href="#" class="logout" aria-current="false"><span>🚪</span>Logout</a>
    </nav>
  </aside>
  <main>
    <h1>User Management</h1>
    <p class="description">Add, edit, and delete users</p>
    <div class="top-controls">
      <button id="addUserBtn" type="button" aria-haspopup="dialog" aria-controls="userModal">+ Add User</button>
    </div>

    <table role="grid" aria-label="User List Table">
      <thead>
        <tr>
          <th scope="col" aria-colindex="1">ID</th>
          <th scope="col" aria-colindex="2">Avatar</th>
          <th scope="col" aria-colindex="3">Name</th>
          <th scope="col" aria-colindex="4">Email</th>
          <th scope="col" aria-colindex="5">Role</th>
          <th scope="col" aria-colindex="6">Status</th>
          <th scope="col" aria-colindex="7" style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody id="usersTableBody">
        <?php foreach ($users as $user): ?>
        <tr>
          <td data-label="ID"><?php echo $user['id']; ?></td>
          <td data-label="Avatar" class="avatar-cell">
            <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar of <?= htmlspecialchars($user['name']) ?>" />
          </td>
          <td data-label="Name"><?php echo htmlspecialchars($user['name']); ?></td>
          <td data-label="Email"><?php echo htmlspecialchars($user['email']); ?></td>
          <td data-label="Role" class="role-cell"><?php echo htmlspecialchars($user['role']); ?></td>
          <td data-label="Status" class="status-cell">
            <span class="<?php echo strtolower($user['status']) === 'active' ? 'active' : 'inactive'; ?>">
              <?php echo htmlspecialchars($user['status']); ?>
            </span>
          </td>
          <td data-label="Actions" class="actions-cell">
            <button class="action-btn edit" data-id="<?php echo $user['id']; ?>" title="Edit User" aria-label="Edit user <?php echo htmlspecialchars($user['name']); ?>">✏️</button>
            <button class="action-btn view" data-id="<?php echo $user['id']; ?>" title="View User" aria-label="View user <?php echo htmlspecialchars($user['name']); ?>">👁️</button>
            <button class="action-btn delete" data-id="<?php echo $user['id']; ?>" title="Delete User" aria-label="Delete user <?php echo htmlspecialchars($user['name']); ?>">🗑️</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($users) === 0): ?>
          <tr>
            <td colspan="7" style="text-align:center; font-style:italic; color:#6b7280; padding:2rem 0;">
              No users found. Click "+ Add User" to create one.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>

  <!-- Modal -->
  <div class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTitle" id="userModal" hidden>
    <div class="modal" role="document">
      <h2 id="modalTitle">Add User</h2>
      <form id="userForm" novalidate>
        <input type="hidden" name="id" id="userId">
        <label for="userName">Name <sup style="color:#ef4444;">*</sup></label>
        <input type="text" id="userName" name="name" required maxlength="50" autocomplete="off" aria-describedby="userNameHelp" />
        <small id="userNameHelp" style="color:#6b7280;">Full name</small>

        <label for="userEmail">Email <sup style="color:#ef4444;">*</sup></label>
        <input type="email" id="userEmail" name="email" required maxlength="80" autocomplete="off" aria-describedby="userEmailHelp" />
        <small id="userEmailHelp" style="color:#6b7280;">Email address</small>

        <label for="userRole">Role</label>
        <select id="userRole" name="role" aria-describedby="userRoleHelp">
          <option>Admin</option>
          <option selected>User</option>
          <option>Moderator</option>
          <option>Guest</option>
        </select>
        <small id="userRoleHelp" style="color:#6b7280;">Select the user role</small>

        <label for="userStatus">Status</label>
        <select id="userStatus" name="status" aria-describedby="userStatusHelp">
          <option selected>Active</option>
          <option>Inactive</option>
        </select>
        <small id="userStatusHelp" style="color:#6b7280;">Select user status</small>

        <div class="form-buttons">
          <button type="button" class="cancel-btn" id="modalCancelBtn">Cancel</button>
          <button type="submit" id="saveUserBtn">Save</button>
        </div>
        <p id="formError" style="color:#dc2626; font-weight:600; margin-top:0.5rem; display:none;"></p>
      </form>
    </div>
  </div>

<script>
  (() => {
    const modal = document.getElementById('userModal');
    const addUserBtn = document.getElementById('addUserBtn');
    const modalCancelBtn = document.getElementById('modalCancelBtn');
    const userForm = document.getElementById('userForm');
    const formError = document.getElementById('formError');
    const modalTitle = document.getElementById('modalTitle');
    const saveUserBtn = document.getElementById('saveUserBtn');

    // Form inputs
    const userIdInput = document.getElementById('userId');
    const userNameInput = document.getElementById('userName');
    const userEmailInput = document.getElementById('userEmail');
    const userRoleSelect = document.getElementById('userRole');
    const userStatusSelect = document.getElementById('userStatus');

    // Table and buttons
    const usersTableBody = document.getElementById('usersTableBody');

    // Utility: Open modal
    function openModal() {
      modal.removeAttribute('hidden');
      modal.classList.add('active');
      userNameInput.focus();
    }
    // Utility: Close modal
    function closeModal() {
      modal.classList.remove('active');
      modal.setAttribute('hidden', '');
      resetForm();
    }
    // Reset form inputs and error
    function resetForm() {
      formError.style.display = 'none';
      formError.textContent = '';
      userForm.reset();
      userIdInput.value = '';
      modalTitle.textContent = 'Add User';
      saveUserBtn.textContent = 'Save';
    }

    // Fetch action helper (POST)
    async function apiPost(data) {
      const formData = new FormData();
      Object.entries(data).forEach(([k,v]) => formData.append(k,v));
      const resp = await fetch('', {
        method: 'POST',
        body: formData,
      });
      return resp.json();
    }

    // Render users table rows from current DOM or fresh fetch
    // Here we'll update the table after any change by fetching all - simple approach
    async function refreshTable() {
      // Reload page to update
      location.reload();
    }

    // Fill form for edit
    async function fillFormForEdit(id) {
      const resp = await apiPost({action:'get', id});
      if (resp.success) {
        const user = resp.user;
        userIdInput.value = user.id;
        userNameInput.value = user.name;
        userEmailInput.value = user.email;
        userRoleSelect.value = user.role ?? 'User';
        userStatusSelect.value = user.status ?? 'Active';

        modalTitle.textContent = 'Edit User';
        saveUserBtn.textContent = 'Update';
        openModal();
      } else {
        alert(resp.msg || 'User not found');
      }
    }

    // Add user button click
    addUserBtn.addEventListener('click', () => {
      resetForm();
      openModal();
    });
    // Close modal buttons
    modalCancelBtn.addEventListener('click', (e) => {
      e.preventDefault();
      closeModal();
    });
    // Close modal on backdrop click (outside modal)
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        closeModal();
      }
    });
    // Close modal on Escape key
    window.addEventListener('keydown', e => {
      if (e.key === 'Escape' && modal.classList.contains('active')) {
        closeModal();
      }
    });

    // Form submission (add/edit)
    userForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      formError.style.display = 'none';
      formError.textContent = '';

      // Basic validation
      const name = userNameInput.value.trim();
      const email = userEmailInput.value.trim();

      if (!name) {
        formError.textContent = 'Name is required.';
        formError.style.display = 'block';
        userNameInput.focus();
        return;
      }
      if (!email) {
        formError.textContent = 'Email is required.';
        formError.style.display = 'block';
        userEmailInput.focus();
        return;
      }
      // Basic email format check
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(email)) {
        formError.textContent = 'Please enter a valid email address.';
        formError.style.display = 'block';
        userEmailInput.focus();
        return;
      }

      const id = userIdInput.value;
      const role = userRoleSelect.value;
      const status = userStatusSelect.value;

      const action = id ? 'edit' : 'add';

      saveUserBtn.disabled = true;
      saveUserBtn.textContent = 'Saving...';

      try {
        const resp = await apiPost({
          action,
          id,
          name,
          email,
          role,
          status
        });

        if (resp.success) {
          closeModal();
          await refreshTable();
        } else {
          formError.textContent = resp.msg || 'Error saving user.';
          formError.style.display = 'block';
        }
      } catch (error) {
        formError.textContent = 'Network or server error.';
        formError.style.display = 'block';
      } finally {
        saveUserBtn.disabled = false;
        saveUserBtn.textContent = id ? 'Update' : 'Save';
      }
    });

    // Handle action buttons: Edit, View, Delete
    usersTableBody.addEventListener('click', async (e) => {
      const target = e.target.closest('button');
      if (!target) return;

      const id = target.dataset.id;
      if (!id) return;

      if (target.classList.contains('edit')) {
        e.preventDefault();
        fillFormForEdit(id);
      } else if (target.classList.contains('view')) {
        e.preventDefault();
        const resp = await apiPost({action:'get', id});
        if (resp.success) {
          const u = resp.user;
          alert(
            `User Details:\n\n`+
            `ID: ${u.id}\n`+
            `Name: ${u.name}\n`+
            `Email: ${u.email}\n`+
            `Role: ${u.role}\n`+
            `Status: ${u.status}`
          );
        } else {
          alert(resp.msg || 'User not found.');
        }
      } else if (target.classList.contains('delete')) {
        e.preventDefault();
        if (confirm('Are you sure you want to permanently delete this user?')) {
          saveUserBtn.disabled = true;
          saveUserBtn.textContent = 'Processing...';
          try {
            const resp = await apiPost({action:'delete', id});
            if (resp.success) {
              await refreshTable();
            } else {
              alert(resp.msg || 'Error deleting user.');
            }
          } catch {
            alert('Network or server error.');
          }
          saveUserBtn.disabled = false;
          saveUserBtn.textContent = 'Save';
        }
      }
    });
  })();
</script>
</body>
</html>