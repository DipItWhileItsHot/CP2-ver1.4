<?php
// File: customer_service.php

$csFile = __DIR__ . '/customerservice.json';
if (!file_exists($csFile)) {
    file_put_contents($csFile, json_encode([]));
}

function getCustomerRequests() {
    global $csFile;
    $json = file_get_contents($csFile);
    $data = json_decode($json, true);
    if (!is_array($data)) $data = [];
    return $data;
}

function saveCustomerRequests($data) {
    global $csFile;
    file_put_contents($csFile, json_encode($data, JSON_PRETTY_PRINT));
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $data = getCustomerRequests();

    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? '';
        $customer_name = trim($_POST['customer_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $status = $_POST['status'] ?? 'Open';

        if ($customer_name === '' || $email === '' || $subject === '') {
            echo json_encode(['success' => false, 'msg' => 'Customer Name, Email and Subject are required.']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'msg' => 'Email is not valid.']);
            exit;
        }

        if ($action === 'add') {
            $maxId = 0;
            foreach ($data as $entry) {
                if ($entry['id'] > $maxId) $maxId = $entry['id'];
            }
            $newId = $maxId + 1;
            $data[] = [
                'id' => $newId,
                'customer_name' => htmlspecialchars($customer_name, ENT_QUOTES),
                'email' => htmlspecialchars($email, ENT_QUOTES),
                'subject' => htmlspecialchars($subject, ENT_QUOTES),
                'status' => $status,
            ];
            saveCustomerRequests($data);
            echo json_encode(['success' => true, 'msg' => 'Request added successfully.']);
            exit;
        } else {
            $found = false;
            foreach ($data as &$entry) {
                if ($entry['id'] == $id) {
                    $entry['customer_name'] = htmlspecialchars($customer_name, ENT_QUOTES);
                    $entry['email'] = htmlspecialchars($email, ENT_QUOTES);
                    $entry['subject'] = htmlspecialchars($subject, ENT_QUOTES);
                    $entry['status'] = $status;
                    $found = true;
                    break;
                }
            }
            if ($found) {
                saveCustomerRequests($data);
                echo json_encode(['success' => true, 'msg' => 'Request updated successfully.']);
            } else {
                echo json_encode(['success' => false, 'msg' => 'Request not found.']);
            }
            exit;
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $found = false;
        foreach ($data as $key => $entry) {
            if ($entry['id'] == $id) {
                unset($data[$key]);
                $found = true;
                break;
            }
        }
        if ($found) {
            $data = array_values($data);
            saveCustomerRequests($data);
            echo json_encode(['success' => true, 'msg' => 'Request deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Request not found.']);
        }
        exit;
    } elseif ($action === 'get') {
        $id = $_POST['id'] ?? '';
        foreach ($data as $entry) {
            if ($entry['id'] == $id) {
                echo json_encode(['success' => true, 'request' => $entry]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'msg' => 'Request not found.']);
        exit;
    }
    echo json_encode(['success' => false, 'msg' => 'Invalid action.']);
    exit;
}

$customerRequests = getCustomerRequests();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Customer Service Management</title>
<style>
  /* Reset and base styles */
  * { box-sizing: border-box; }
  body {
    margin: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f3f4f6; color: #1f2937;
    display: flex; min-height: 100vh;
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
    font-weight: 700; font-size: 1.5rem;
    padding: 1.5rem 1.25rem;
    border-bottom: 1px solid #374151;
    display: flex; align-items: center; gap: 0.5rem;
  }
  .logo span { font-size: 1.5rem; }
  nav {
    flex-grow: 1; padding: 1rem 0;
  }
  nav a {
    display: flex; align-items: center; padding: 0.75rem 1.5rem;
    color: inherit; text-decoration: none; gap: 0.75rem;
    font-weight: 500; cursor: pointer; transition: background-color 0.2s;
  }
  nav a span:first-child { font-size: 1.2rem; }
  nav a:hover { background-color: #374151; color: white; }
  nav a.active { background-color: #2563eb; color: white; font-weight: 700; }
  nav a.logout {
    margin-top: auto; border-top: 1px solid #374151;
  }
  /* Main Content */
  main {
    flex-grow: 1; padding: 2.5rem 3rem; background: #f3f4f6;
    overflow-x: auto;
  }
  main h1 {
    font-size: 2.25rem; font-weight: 700; margin: 0 0 0.25rem 0;
  }
  main p.description {
    font-weight: 500; color: #6b7280;
    margin-top: 0; margin-bottom: 1.5rem;
  }
  .top-controls {
    display: flex; justify-content: flex-end; margin-bottom: 1.5rem;
  }
  button#addRequestBtn {
    background-color: #4f46e5; color: white;
    border: none; border-radius: 0.375rem; padding: 0.5rem 1.25rem;
    font-weight: 600; font-size: 1rem; cursor: pointer;
    transition: background-color 0.3s;
  }
  button#addRequestBtn:hover { background-color: #4338ca; }

  /* Table */
  table {
    width: 100%; border-collapse: separate;
    border-spacing: 0 0.8rem; min-width: 700px; background: transparent;
  }
  thead th {
    text-align: left; padding: 0.75rem 1rem; font-weight: 600;
    color: #4b5563; font-size: 0.875rem; border-bottom: 1px solid #e5e7eb;
    background: #f9fafb; vertical-align: bottom;
  }
  tbody tr {
    background-color: white; border-radius: 0.5rem; box-shadow: 0 1px 2px rgb(0 0 0 / 0.05);
    transition: box-shadow 0.2s;
  }
  tbody tr:hover { box-shadow: 0 4px 6px rgb(0 0 0 / 0.1); }
  tbody td {
    padding: 0.75rem 1rem; vertical-align: middle; font-weight: 500;
    font-size: 0.95rem;
  }
  tbody td:first-child { width: 3.5rem; font-weight: 600; color: #374151; }
  tbody td.status-cell {
    width: 6rem; text-align: center; font-weight: 600;
  }
  tbody td.status-cell span {
    padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem;
    font-weight: 700; user-select: none;
  }
  tbody td.status-cell .open {
    background-color: #bbf7d0; color: #15803d;
  }
  tbody td.status-cell .closed {
    background-color: #e5e7eb; color: #6b7280;
  }
  tbody td.actions-cell {
    width: 10rem; text-align: right;
  }
  button.action-btn {
    all: unset; cursor: pointer; padding: 0.25rem 0.5rem;
    margin-left: 0.5rem; border-radius: 0.375rem; font-size: 0.9rem;
    font-weight: 600; user-select: none; transition: background-color 0.25s;
  }
  button.action-btn.view {
    background-color: #06b6d4; color: white;
  }
  button.action-btn.view:hover {
    background-color: #0e7490;
  }
  button.action-btn.edit {
    background-color: #fbbf24; color: white;
  }
  button.action-btn.edit:hover {
    background-color: #d97706;
  }
  button.action-btn.delete {
    background-color: #dc2626; color: white;
  }
  button.action-btn.delete:hover {
    background-color: #991b1b;
  }

  /* Modal Styles */
  .modal-backdrop {
    position: fixed; inset: 0; background-color: rgb(31 41 55 / 0.5);
    display: none; justify-content: center; align-items: center;
    z-index: 1000;
  }
  .modal-backdrop.active {
    display: flex;
  }
  .modal {
    background: white; border-radius: 0.5rem; width: 400px;
    max-width: 95vw; box-shadow: 0 10px 25px rgb(0 0 0 / 0.1);
    padding: 1.5rem 2rem; position: relative;
  }
  .modal h2 {
    margin-top: 0; margin-bottom: 1rem; font-weight: 700;
    font-size: 1.5rem; color: #111827;
  }
  .modal form {
    display: flex; flex-direction: column; gap: 1rem;
  }
  .modal label {
    font-weight: 600; font-size: 0.9rem; color: #374151;
  }
  .modal input[type="text"],
  .modal input[type="email"],
  .modal select,
  .modal textarea {
    padding: 0.5rem 0.65rem; font-size: 1rem;
    border: 1.5px solid #d1d5db; border-radius: 0.375rem;
    transition: border-color 0.3s; width: 100%;
    font-family: inherit;
  }
  .modal textarea {
    resize: vertical; min-height: 80px;
  }
  .form-buttons {
    display: flex; justify-content: flex-end; gap: 1rem;
    margin-top: 0.5rem;
  }
  button[type="submit"] {
    background-color: #4f46e5; color: white;
    border: none; padding: 0.5rem 1.25rem; border-radius: 0.375rem;
    font-weight: 600; cursor: pointer; transition: background-color 0.25s;
  }
  button[type="submit"]:hover {
    background-color: #4338ca;
  }
  button.cancel-btn {
    background-color: #6b7280; color: white;
  }
  button.cancel-btn:hover {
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
      <a href="#" aria-current="true" class="active"><span>🎧</span>Customer Service</a>
      <a href="#" aria-current="false"><span>🔔</span>Notifications</a>
      <a href="#" aria-current="false"><span>📨</span>Requests</a>
      <a href="#" aria-current="false"><span>⚙️</span>User Management</a>
      <a href="#" class="logout" aria-current="false"><span>🚪</span>Logout</a>
    </nav>
  </aside>

  <main>
    <h1>Customer Service</h1>
    <p class="description">Manage customer service requests</p>
    <div class="top-controls">
      <button id="addRequestBtn" type="button" aria-haspopup="dialog" aria-controls="requestModal">+ Add Request</button>
    </div>

    <table role="grid" aria-label="Customer Service Requests Table">
      <thead>
        <tr>
          <th scope="col" aria-colindex="1">ID</th>
          <th scope="col" aria-colindex="2">Customer Name</th>
          <th scope="col" aria-colindex="3">Email</th>
          <th scope="col" aria-colindex="4">Subject</th>
          <th scope="col" aria-colindex="5">Status</th>
          <th scope="col" aria-colindex="6" style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody id="requestsTable">
        <?php if(count($customerRequests) === 0): ?>
          <tr>
            <td colspan="6" style="text-align:center; font-style:italic; color:#6b7280; padding:2rem 0;">
              No requests found. Click "+ Add Request" to create one.
            </td>
          </tr>
        <?php else: foreach($customerRequests as $request): ?>
        <tr>
          <td data-label="ID"><?= $request['id'] ?></td>
          <td data-label="Customer Name"><?= htmlspecialchars($request['customer_name']) ?></td>
          <td data-label="Email"><?= htmlspecialchars($request['email']) ?></td>
          <td data-label="Subject"><?= htmlspecialchars($request['subject']) ?></td>
          <td data-label="Status" class="status-cell">
            <span class="<?= strtolower($request['status']) === 'open' ? 'open' : 'closed' ?>">
              <?= htmlspecialchars($request['status']) ?>
            </span>
          </td>
          <td data-label="Actions" class="actions-cell">
            <button class="action-btn view" data-id="<?= $request['id'] ?>" title="View Request" aria-label="View request from <?= htmlspecialchars($request['customer_name']) ?>">👁️</button>
            <button class="action-btn edit" data-id="<?= $request['id'] ?>" title="Edit Request" aria-label="Edit request from <?= htmlspecialchars($request['customer_name']) ?>">✏️</button>
            <button class="action-btn delete" data-id="<?= $request['id'] ?>" title="Delete Request" aria-label="Delete request from <?= htmlspecialchars($request['customer_name']) ?>">🗑️</button>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </main>

  <!-- Modal -->
  <div class="modal-backdrop" id="requestModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle" hidden>
    <div class="modal" role="document">
      <h2 id="modalTitle">Add Request</h2>
      <form id="requestForm" novalidate>
        <input type="hidden" name="id" id="requestId" />

        <label for="customerName">Customer Name <sup style="color:#ef4444;">*</sup></label>
        <input type="text" id="customerName" name="customer_name" required maxlength="80" autocomplete="off" aria-describedby="customerNameHelp" />
        <small id="customerNameHelp" style="color:#6b7280;">Full name of the customer</small>

        <label for="email">Email <sup style="color:#ef4444;">*</sup></label>
        <input type="email" id="email" name="email" required maxlength="80" autocomplete="off" aria-describedby="emailHelp" />
        <small id="emailHelp" style="color:#6b7280;">Customer email address</small>

        <label for="subject">Issue Subject <sup style="color:#ef4444;">*</sup></label>
        <textarea id="subject" name="subject" required maxlength="255" aria-describedby="subjectHelp"></textarea>
        <small id="subjectHelp" style="color:#6b7280;">Brief description of the issue</small>

        <label for="status">Status</label>
        <select id="status" name="status" aria-describedby="statusHelp">
          <option selected>Open</option>
          <option>Closed</option>
        </select>
        <small id="statusHelp" style="color:#6b7280;">Current status of the request</small>

        <div class="form-buttons">
          <button type="button" class="cancel-btn" id="cancelBtn">Cancel</button>
          <button type="submit" id="saveBtn">Save</button>
        </div>
        <p id="formError" style="color:#dc2626; font-weight:600; margin-top:0.5rem; display:none;"></p>
      </form>
    </div>
  </div>

<script>
(() => {
  const modal = document.getElementById('requestModal');
  const modalTitle = document.getElementById('modalTitle');
  const form = document.getElementById('requestForm');
  const formError = document.getElementById('formError');
  const addBtn = document.getElementById('addRequestBtn');
  const cancelBtn = document.getElementById('cancelBtn');
  const saveBtn = document.getElementById('saveBtn');

  // Form inputs
  const idInput = document.getElementById('requestId');
  const nameInput = document.getElementById('customerName');
  const emailInput = document.getElementById('email');
  const subjectInput = document.getElementById('subject');
  const statusInput = document.getElementById('status');
  const tableBody = document.getElementById('requestsTable');

  function openModal(editMode = false) {
    modal.hidden = false;
    modal.classList.add('active');
    formError.style.display = 'none';
    formError.textContent = '';
    if (!editMode) {
      form.reset();
      idInput.value = '';
      modalTitle.textContent = 'Add Request';
      saveBtn.textContent = 'Save';
    }
    nameInput.focus();
  }

  function closeModal() {
    modal.classList.remove('active');
    modal.hidden = true;
  }

  addBtn.addEventListener('click', () => openModal(false));
  cancelBtn.addEventListener('click', (e) => {
    e.preventDefault();
    closeModal();
  });
  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
  window.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !modal.hidden) closeModal();
  });

  async function postData(data) {
    const formData = new FormData();
    for (let key in data) formData.append(key, data[key]);
    const res = await fetch('customer_service.php', {
      method: 'POST',
      body: formData
    });
    return res.json();
  }

  form.addEventListener('submit', async e => {
    e.preventDefault();
    formError.style.display = 'none';
    formError.textContent = '';

    const customer_name = nameInput.value.trim();
    const email = emailInput.value.trim();
    const subject = subjectInput.value.trim();
    const status = statusInput.value;
    const id = idInput.value;

    if (!customer_name) {
      formError.textContent = 'Customer Name is required.';
      formError.style.display = 'block';
      nameInput.focus();
      return;
    }
    if (!email) {
      formError.textContent = 'Email is required.';
      formError.style.display = 'block';
      emailInput.focus();
      return;
    }
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRe.test(email)) {
      formError.textContent = 'Please enter a valid email.';
      formError.style.display = 'block';
      emailInput.focus();
      return;
    }
    if (!subject) {
      formError.textContent = 'Issue Subject is required.';
      formError.style.display = 'block';
      subjectInput.focus();
      return;
    }

    saveBtn.disabled = true;
    saveBtn.textContent = id ? 'Updating...' : 'Saving...';

    try {
      const response = await postData({
        action: id ? 'edit' : 'add',
        id,
        customer_name,
        email,
        subject,
        status
      });
      if (response.success) {
        closeModal();
        // Refresh page to update list quickly (can be improved with JS)
        location.reload();
      } else {
        formError.textContent = response.msg || 'An error occurred.';
        formError.style.display = 'block';
      }
    } catch {
      formError.textContent = 'Server or network error.';
      formError.style.display = 'block';
    } finally {
      saveBtn.disabled = false;
      saveBtn.textContent = id ? 'Update' : 'Save';
    }
  });

  // View, Edit, Delete handlers
  tableBody.addEventListener('click', async e => {
    const btn = e.target.closest('button');
    if(!btn) return;
    const id = btn.dataset.id;
    if (!id) return;

    if(btn.classList.contains('view')) {
      e.preventDefault();
      try {
        const response = await postData({action: 'get', id});
        if (response.success) {
          const r = response.request;
          alert(`Request Details:\n\nID: ${r.id}\nCustomer Name: ${r.customer_name}\nEmail: ${r.email}\nSubject: ${r.subject}\nStatus: ${r.status}`);
        } else {
          alert(response.msg || 'Request not found');
        }
      } catch {
        alert('Server or network error.');
      }
    } else if(btn.classList.contains('edit')) {
      e.preventDefault();
      try {
        const response = await postData({action: 'get', id});
        if (response.success) {
          const r = response.request;
          idInput.value = r.id;
          nameInput.value = r.customer_name;
          emailInput.value = r.email;
          subjectInput.value = r.subject;
          statusInput.value = r.status || 'Open';
          modalTitle.textContent = 'Edit Request';
          saveBtn.textContent = 'Update';
          formError.style.display = 'none';
          openModal(true);
        } else {
          alert(response.msg || 'Request not found');
        }
      } catch {
        alert('Server or network error.');
      }
    } else if(btn.classList.contains('delete')) {
      e.preventDefault();
      if (confirm('Delete this request? This action cannot be undone.')) {
        try {
          const response = await postData({action: 'delete', id});
          if (response.success) {
            location.reload(); // Refresh page to update list
          } else {
            alert(response.msg || 'Deletion failed');
          }
        } catch {
          alert('Server or network error.');
        }
      }
    }
  });

})();
</script>
</body>
</html>