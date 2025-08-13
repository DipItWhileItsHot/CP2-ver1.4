<?php
// File: ticket_system.php

$ticketsFile = __DIR__ . '/tickets.json';
if (!file_exists($ticketsFile)) {
    file_put_contents($ticketsFile, json_encode([]));
}

function getTickets() {
    global $ticketsFile;
    $json = file_get_contents($ticketsFile);
    $data = json_decode($json, true);
    if (!is_array($data)) $data = [];
    return $data;
}
function saveTickets($data) {
    global $ticketsFile;
    file_put_contents($ticketsFile, json_encode($data, JSON_PRETTY_PRINT));
}

// API Endpoint for AJAX Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $tickets = getTickets();

    if ($action === 'create_ticket') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $email === '' || $subject === '' || $description === '') {
            echo json_encode(['success' => false, 'msg' => 'All fields are required.']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'msg' => 'Email is invalid.']);
            exit;
        }

        $maxId = 0;
        foreach ($tickets as $t) {
            if ($t['id'] > $maxId) $maxId = $t['id'];
        }
        $newId = $maxId + 1;

        $tickets[] = [
            'id' => $newId,
            'name' => htmlspecialchars($name, ENT_QUOTES),
            'email' => htmlspecialchars($email, ENT_QUOTES),
            'subject' => htmlspecialchars($subject, ENT_QUOTES),
            'description' => htmlspecialchars($description, ENT_QUOTES),
            'status' => 'Open',
            'admin_notes' => '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null,
        ];
        saveTickets($tickets);
        echo json_encode(['success' => true, 'msg' => 'Ticket created successfully.']);
        exit;
    }
    elseif ($action === 'get_ticket') {
        $id = $_POST['id'] ?? '';
        foreach ($tickets as $t) {
            if ($t['id'] == $id) {
                echo json_encode(['success' => true, 'ticket' => $t]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'msg' => 'Ticket not found.']);
        exit;
    }
    elseif ($action === 'admin_update') {
        $id = $_POST['id'] ?? '';
        $status = $_POST['status'] ?? '';
        $admin_notes = trim($_POST['admin_notes'] ?? '');

        $found = false;
        foreach ($tickets as &$t) {
            if ($t['id'] == $id) {
                if ($status === 'Open' || $status === 'Closed') {
                    $t['status'] = $status;
                }
                $t['admin_notes'] = htmlspecialchars($admin_notes, ENT_QUOTES);
                $t['updated_at'] = date('Y-m-d H:i:s');
                $found = true;
                break;
            }
        }
        if ($found) {
            saveTickets($tickets);
            echo json_encode(['success' => true, 'msg' => 'Ticket updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Ticket not found.']);
        }
        exit;
    } elseif ($action === 'admin_delete') {
        $id = $_POST['id'] ?? '';
        $found = false;
        foreach ($tickets as $key => $t) {
            if ($t['id'] == $id) {
                unset($tickets[$key]);
                $found = true;
                break;
            }
        }
        if ($found) {
            $tickets = array_values($tickets);
            saveTickets($tickets);
            echo json_encode(['success' => true, 'msg' => 'Ticket deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Ticket not found.']);
        }
        exit;
    }
    echo json_encode(['success' => false, 'msg' => 'Invalid action']);
    exit;
}

$tickets = getTickets();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Ticket System - Customer & Admin</title>
<style>
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin:0;
    background:#f9fafb;
    color:#1f2937;
  }
  header {
    background:#4f46e5; color:#fff; padding:1rem 2rem;
    display:flex; justify-content:space-between; align-items:center;
  }
  header h1 {
    margin:0;
    font-size:1.5rem;
  }
  header button {
    background:#6366f1; border:none; padding:0.5rem 1rem;
    border-radius:0.375rem; color:#fff; font-weight:600;
    cursor:pointer;
    transition:background-color 0.3s;
  }
  header button:hover {
    background:#4338ca;
  }
  main {
    max-width: 900px;
    margin: 2rem auto;
    background:#fff;
    padding:1.5rem 2rem;
    border-radius:0.5rem;
    box-shadow:0 2px 10px rgb(0 0 0 / 0.1);
  }
  .hidden {
    display:none;
  }
  form label {
    display:block;
    margin-top:1rem;
    font-weight:600;
  }
  form input[type=text],
  form input[type=email],
  form textarea,
  form select {
    width:100%;
    padding:0.5rem;
    margin-top:0.3rem;
    font-size:1rem;
    border:1.5px solid #d1d5db;
    border-radius:0.375rem;
    font-family:inherit;
  }
  form textarea {
    resize: vertical;
    min-height: 80px;
  }
  form button {
    margin-top:1.5rem;
    background:#4f46e5;
    color:#fff;
    border:none;
    padding:0.6rem 1.3rem;
    font-weight:700;
    font-size:1rem;
    border-radius:0.375rem;
    cursor:pointer;
    transition: background-color 0.3s;
  }
  form button:hover {
    background:#4338ca;
  }
  .error-msg {
    color:#dc2626;
    font-weight:700;
    margin-top:0.5rem;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
  }
  th, td {
    border-bottom: 1px solid #e5e7eb;
    padding: 0.75rem 0.8rem;
    text-align: left;
  }
  th {
    background: #f9fafb;
    font-weight: 700;
    font-size: 0.9rem;
  }
  td.status {
    font-weight: 700;
    padding-left: 0.5rem;
  }
  td.status.open {
    color: #15803d; /* green */
  }
  td.status.closed {
    color: #b91c1c; /* red */
  }
  .actions button {
    margin-right: 0.3rem;
    background:#2563eb;
    border:none;
    color:#fff;
    padding:0.3rem 0.6rem;
    border-radius:0.3rem;
    cursor:pointer;
    font-size: 0.9rem;
    transition: background-color 0.3s;
  }
  .actions button.delete {
    background:#dc2626;
  }
  .actions button:hover {
    filter: brightness(85%);
  }
  /* Scroll on small */
  @media (max-width: 600px) {
    main { padding: 1rem;}
    table {font-size: 0.9rem;}
    thead { display: none; }
    tr {
      display: block;
      margin-bottom: 1rem;
      border-bottom: 2px solid #e5e7eb;
      padding-bottom: 1rem;
    }
    td {
      display: flex;
      justify-content: space-between;
      padding: 0.5rem 0;
      border: none;
    }
    td.status {
      font-weight: 600;
    }
    td::before {
      content: attr(data-label);
      font-weight: 700;
      flex-basis: 45%;
      white-space: nowrap;
    }
    .actions {
      text-align: right;
    }
  }
</style>
</head>
<body>

<header>
  <h1>Ticketing System</h1>
  <button id="toggleViewBtn" aria-pressed="false" aria-label="Toggle between user and admin view">Switch to Admin View</button>
</header>

<main>
  <!-- USER View: create ticket -->
  <section id="userView">
    <h2>Create a Support Ticket</h2>
    <form id="ticketForm" novalidate>
      <label for="name">Full Name *</label>
      <input type="text" id="name" name="name" required maxlength="80" autocomplete="name" />
      <label for="email">Email *</label>
      <input type="email" id="email" name="email" required maxlength="120" autocomplete="email" />
      <label for="subject">Subject *</label>
      <input type="text" id="subject" name="subject" required maxlength="150" />
      <label for="description">Description *</label>
      <textarea id="description" name="description" required maxlength="2000"></textarea>
      <button type="submit">Submit Ticket</button>
      <p class="error-msg" id="formError" role="alert" aria-live="polite" style="display:none;"></p>
    </form>
    <p style="margin-top:1rem;color:#666;">Tickets created here will be handled by the admin.</p>
  </section>

  <!-- ADMIN View: list and manage tickets -->
  <section id="adminView" class="hidden" aria-label="Admin Ticket Management Section">
    <h2>Manage Tickets</h2>
    <?php if (count($tickets) === 0): ?>
      <p>No tickets found yet.</p>
    <?php else: ?>
    <table aria-describedby="adminDescription">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Subject</th>
          <th>Status</th>
          <th>Updated At</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="ticketsTableBody">
        <?php foreach ($tickets as $t): ?>
          <tr>
            <td data-label="ID"><?= $t['id'] ?></td>
            <td data-label="Name"><?= htmlspecialchars($t['name']) ?></td>
            <td data-label="Email"><?= htmlspecialchars($t['email']) ?></td>
            <td data-label="Subject"><?= htmlspecialchars($t['subject']) ?></td>
            <td data-label="Status" class="status <?= strtolower($t['status']) ?>"><?= htmlspecialchars($t['status']) ?></td>
            <td data-label="Updated At"><?= $t['updated_at'] ? htmlspecialchars($t['updated_at']) : '-' ?></td>
            <td data-label="Actions" class="actions">
              <button class="viewBtn" data-id="<?= $t['id'] ?>" aria-label="View Ticket <?= $t['id'] ?>">👁️</button>
              <button class="editBtn" data-id="<?= $t['id'] ?>" aria-label="Edit Ticket <?= $t['id'] ?>">✏️</button>
              <button class="deleteBtn" data-id="<?= $t['id'] ?>" aria-label="Delete Ticket <?= $t['id'] ?>" style="background:#dc2626;">🗑️</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
</main>

<!-- ADMIN Modal -->
<div id="adminModal" class="hidden" role="dialog" aria-modal="true" aria-labelledby="adminModalTitle" style="
    position: fixed;
    inset: 0;
    background: rgba(31,41,55,0.6);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 10000;
">
  <div style="background: white; border-radius: 0.5rem; width: 480px; max-width: 95vw; padding: 1.5rem 2rem; max-height: 90vh; overflow-y: auto;">
    <h3 id="adminModalTitle" style="margin-top:0;"></h3>
    <form id="adminForm" novalidate>
      <input type="hidden" id="modalId" name="id" />
      <p><strong>Customer Name:</strong> <span id="modalCustomerName"></span></p>
      <p><strong>Email:</strong> <span id="modalEmail"></span></p>
      <p><strong>Subject:</strong> <span id="modalSubject"></span></p>
      <p><strong>Description:</strong></p>
      <p id="modalDescription" style="white-space: pre-wrap; background:#f3f4f6; padding:0.5rem; border-radius:0.25rem;"></p>
      <label for="modalStatus">Status:</label><br />
      <select id="modalStatus" name="status" style="width:100%; margin-bottom:1rem; padding:0.5rem;">
        <option value="Open">Open</option>
        <option value="Closed">Closed</option>
      </select>
      <label for="modalNotes">Admin Notes:</label><br />
      <textarea id="modalNotes" name="admin_notes" rows="6" style="width:100%; padding:0.5rem;"></textarea>
      <div style="margin-top:1rem; text-align:right;">
        <button type="button" id="modalCloseBtn" style="background:#6b7280; color:#fff; border:none; padding:0.5rem 1rem; border-radius:0.375rem; margin-right:0.5rem; cursor:pointer;">Close</button>
        <button type="submit" style="background:#4f46e5; color:#fff; border:none; padding:0.5rem 1.25rem; border-radius:0.375rem; font-weight:700; cursor:pointer;">Save</button>
      </div>
      <p id="modalError" style="color:#dc2626; font-weight:600; margin-top:0.5rem; display:none;"></p>
    </form>
  </div>
</div>

<script>
(() => {
  const toggleBtn = document.getElementById('toggleViewBtn');
  const userView = document.getElementById('userView');
  const adminView = document.getElementById('adminView');

  toggleBtn.addEventListener('click', () => {
    const userShown = !userView.classList.contains('hidden');
    if (userShown) {
      userView.classList.add('hidden');
      adminView.classList.remove('hidden');
      toggleBtn.textContent = 'Switch to User View';
      toggleBtn.setAttribute('aria-pressed', 'true');
    } else {
      adminView.classList.add('hidden');
      userView.classList.remove('hidden');
      toggleBtn.textContent = 'Switch to Admin View';
      toggleBtn.setAttribute('aria-pressed', 'false');
    }
  });

  // User view: submit ticket form
  const ticketForm = document.getElementById('ticketForm');
  const formError = document.getElementById('formError');

  ticketForm.addEventListener('submit', async e => {
    e.preventDefault();
    formError.style.display = 'none';
    formError.textContent = '';

    const data = {
      action: 'create_ticket',
      name: ticketForm.name.value.trim(),
      email: ticketForm.email.value.trim(),
      subject: ticketForm.subject.value.trim(),
      description: ticketForm.description.value.trim()
    };

    if(!data.name || !data.email || !data.subject || !data.description){
      formError.textContent = 'Please fill all fields.';
      formError.style.display = 'block';
      return;
    }
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if(!emailRe.test(data.email)){
      formError.textContent = 'Email is invalid.';
      formError.style.display = 'block';
      return;
    }

    try{
      const res = await fetch('', {
        method: 'POST',
        body: new URLSearchParams(data)
      });
      const json = await res.json();
      if(json.success){
        alert('Ticket created successfully!');
        ticketForm.reset();
      } else {
        formError.textContent = json.msg || 'Failed to create ticket.';
        formError.style.display = 'block';
      }
    } catch {
      formError.textContent = 'Server or network error.';
      formError.style.display = 'block';
    }
  });

  // Admin view: modal & actions
  const adminModal = document.getElementById('adminModal');
  const modalTitle = document.getElementById('adminModalTitle');
  const modalCloseBtn = document.getElementById('modalCloseBtn');
  const adminForm = document.getElementById('adminForm');
  const modalError = document.getElementById('modalError');
  const modalId = document.getElementById('modalId');
  const modalCustomerName = document.getElementById('modalCustomerName');
  const modalEmail = document.getElementById('modalEmail');
  const modalSubject = document.getElementById('modalSubject');
  const modalDescription = document.getElementById('modalDescription');
  const modalStatus = document.getElementById('modalStatus');
  const modalNotes = document.getElementById('modalNotes');
  const tableBody = document.getElementById('ticketsTableBody');

  function openModal(){
    adminModal.classList.add('active');
    adminModal.style.display = 'flex';
    modalError.style.display = 'none';
  }
  function closeModal(){
    adminModal.classList.remove('active');
    adminModal.style.display = 'none';
    adminForm.reset();
  }

  modalCloseBtn.addEventListener('click', e=>{
    e.preventDefault();
    closeModal();
  });
  adminModal.addEventListener('click', e=>{
    if(e.target === adminModal) closeModal();
  });
  window.addEventListener('keydown', e=>{
    if(e.key === 'Escape' && adminModal.classList.contains('active')) closeModal();
  });

  // Fetch ticket details
  async function fetchTicket(id){
    const res = await fetch('', {
      method: 'POST',
      body: new URLSearchParams({action:'get_ticket', id})
    });
    return res.json();
  }

  // Save ticket updates
  adminForm.addEventListener('submit', async e=>{
    e.preventDefault();
    modalError.style.display = 'none';
    modalError.textContent = '';
    const id = modalId.value;
    const status = modalStatus.value;
    const admin_notes = modalNotes.value.trim();

    if(!id){
      modalError.textContent = 'Invalid ticket ID.';
      modalError.style.display = 'block';
      return;
    }

    try{
      const res = await fetch('', {
        method: 'POST',
        body: new URLSearchParams({
          action: 'admin_update',
          id,
          status,
          admin_notes
        })
      });
      const json = await res.json();
      if(json.success){
        alert('Ticket updated successfully!');
        closeModal();
        location.reload();
      } else {
        modalError.textContent = json.msg || 'Failed to update ticket.';
        modalError.style.display = 'block';
      }
    } catch {
      modalError.textContent = 'Server or network error.';
      modalError.style.display = 'block';
    }
  });

  // Table actions (view, edit, delete)
  tableBody.addEventListener('click', async e=>{
    const btn = e.target.closest('button');
    if(!btn) return;
    const id = btn.dataset.id;
    if(!id) return;

    if(btn.classList.contains('viewBtn')){
      e.preventDefault();
      const json = await fetchTicket(id);
      if(json.success){
        const t = json.ticket;
        alert(
          `Ticket #${t.id}\n\n`+
          `Name: ${t.name}\nEmail: ${t.email}\nSubject: ${t.subject}\n\n`+
          `Description:\n${t.description}\n\n`+
          `Status: ${t.status}\n\nAdmin Notes:\n${t.admin_notes || '(none)'}`
        );
      } else {
        alert(json.msg || 'Ticket not found');
      }
    }
    else if(btn.classList.contains('editBtn')){
      e.preventDefault();
      const json = await fetchTicket(id);
      if(json.success){
        const t = json.ticket;
        modalId.value = t.id;
        modalCustomerName.textContent = t.name;
        modalEmail.textContent = t.email;
        modalSubject.textContent = t.subject;
        modalDescription.textContent = t.description;
        modalStatus.value = t.status;
        modalNotes.value = t.admin_notes;
        modalTitle.textContent = `Edit Ticket #${t.id}`;
        openModal();
      } else {
        alert(json.msg || 'Ticket not found');
      }
    }
    else if(btn.classList.contains('deleteBtn')){
      e.preventDefault();
      if(confirm('Are you sure to delete this ticket? This action cannot be undone.')){
        try {
          const res = await fetch('', {
            method: 'POST',
            body: new URLSearchParams({action:'admin_delete', id})
          });
          const json = await res.json();
          if(json.success){
            alert('Ticket deleted!');
            location.reload();
          } else {
            alert(json.msg || 'Deletion failed');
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