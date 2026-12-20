<?php
require_once 'session.php'; 
$host = 'localhost';
$username = 'project_admin';
$password = 'password123';
$dbname = 'dolphin_crm';

$conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
                                       
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 

function json_response($code, $payload){
    http_response_code($code);
    header("Content-Type: application/json");
    echo json_encode($payload);
    exit;
}

function read_json_body(){
    if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
        json_response(405, ["status" => "error", "message" => "Method not allowed"]);
    }
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)){
        json_response(400, ["status" => "error", "message" => "Invalid data"]);
    }
    return $data;
}

$context = isset($_GET['context']) ? trim($_GET['context']) : '';

if ($context == 'users'){
  $stmt = $conn->query("SELECT users.id, users.firstname, users.lastname, contacts.title, users.password, users.email, users.Role, users.created_at FROM `users` LEFT JOIN `contacts` ON users.id=contacts.id");
  $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

  ?>
  <table class="users-table">
    <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Created</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($results as $row): ?>
        <tr>
        <td><?= !empty($row['title']) ? htmlspecialchars($row['title'] ?? '') . '. ' : ''?><?=htmlspecialchars($row['firstname'])?> <?= htmlspecialchars($row['lastname'])?></td>
        <td><?= htmlspecialchars($row['email'])?></td>
        <td><?= htmlspecialchars($row['Role'])?></td>
        <td><?= htmlspecialchars($row['created_at'])?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
  <?php
}elseif ($context == 'contacts'){
  require_login();
  $filter = isset($_GET['filter']) ? trim($_GET['filter']) : 'all';
  $sql = "SELECT * FROM `contacts`";
  $params = [];

  if ($filter === 'sales'){
      $sql .= " WHERE type = :type";
      $params[':type'] = 'Sales Lead';
  }elseif ($filter === 'support'){
      $sql .= " WHERE type = :type";
      $params[':type'] = 'Support';
  }elseif ($filter === 'assigned'){
      $sql .= " WHERE assigned_to = :uid";
      $params[':uid'] = (int) $_SESSION['user_id'];
  }

  $stmt = $conn->prepare($sql);
  $stmt->execute($params);
  $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

  ?>
  <table class="dashboard-table">
    <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Company</th>
            <th>Type</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($results) === 0): ?>
        <tr><td colspan="5" class="no-contacts">No contacts found for this filter.</td></tr>
        <?php endif; ?>
        <?php foreach ($results as $row): ?>
        <tr>
        <td><a href="view_contact.html?id=<?= urlencode($row['id']) ?>"><?= htmlspecialchars($row['title']) ?>. <?= htmlspecialchars($row['firstname']) ?> <?= htmlspecialchars($row['lastname']) ?></a></td>
        <td><?= htmlspecialchars($row['email'])?></td>
        <td><?= htmlspecialchars($row['company'])?></td>
        <?php if ($row['type'] === 'Sales Lead'): ?>
            <td><span class='type sales'><?= htmlspecialchars($row['type'])?></span></td>
        <?php else: ?>
            <td><span class='type'><?= htmlspecialchars($row['type'])?></span></td>
        <?php endif; ?>
        <td><a href="view_contact.html?id=<?= urlencode($row['id']) ?>" class="view_contacts">View</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php
}elseif($context === 'add_user'){
    header("Content-Type: application/json");
    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        exit;
    }

    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (!$data) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid Data"]);
        exit;
    }

    $firstname = isset($data['firstname']) ? trim($data['firstname']) : '';
    $lastname = isset($data['lastname']) ? trim($data['lastname']) : '';
    $email = isset($data['email']) ? trim($data['email']) : '';
    $password = isset($data['password']) ? trim($data['password']) : '';
    $role = isset($data['Role']) ? trim($data['Role']) : '';

    if (empty($firstname) || empty($lastname) || empty($email) || empty($password) || empty($role)){
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "All fields must be completed"]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)){
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Inavlid email formatting"]);
        exit;
    }

    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d]{8,}$/', $password)){
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Inavlid password"]);
        exit;
    }

    if (!in_array($role, ['Member', 'Admin'])){
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Inavlid role selected"]);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    try{
        $stmt = $conn->prepare("INSERT INTO `users` (firstname, lastname, password, email, Role) VALUES (:firstname, :lastname, :password, :email, :Role)");
        $stmt->bindParam(':firstname', $firstname);
        $stmt->bindParam(':lastname', $lastname);
        $stmt->bindParam(':password', $hashed);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':Role', $role);

        $stmt->execute();
        http_response_code(200);
        echo json_encode(["status" => "success", "message" => "User added successfully!"]);

    } catch (PDOException $e){
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }

    
}

if ($context === 'contact_details'){
    require_login();
    
    $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT); 
    if (!$id){
        json_response(400, ["status" => "error", "message" => "Invalid contact id"]);
    }

    // LEFT JOIN users twice: once for who created it, once for who it's assigned to.
    $stmt = $conn->prepare(
        "SELECT c.id, c.title, c.firstname, c.lastname, c.email, c.telephone, c.company,
                c.type, c.created_at, c.updated_at,
                CONCAT(cb.firstname, ' ', cb.lastname) AS created_by_name,
                CONCAT(au.firstname, ' ', au.lastname) AS assigned_to_name
         FROM contacts c
         LEFT JOIN users cb ON cb.id = c.created_by
         LEFT JOIN users au ON au.id = c.assigned_to
         WHERE c.id = :id"
    );
    $stmt->execute([':id' => $id]);
    $contact = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contact){
        json_response(404, ["status" => "error", "message" => "Contact not found"]);
    }
    json_response(200, ["status" => "success", "contact" => $contact]);
}

if ($context === 'get_notes'){
    require_login();
    $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
    if (!$id){
        json_response(400, ["status" => "error", "message" => "Invalid contact id"]);
    }

    $stmt = $conn->prepare(
        "SELECT n.comment, n.created_at, CONCAT(u.firstname, ' ', u.lastname) AS author
         FROM notes n
         LEFT JOIN users u ON u.id = n.created_by
         WHERE n.contact_id = :id
         ORDER BY n.created_at ASC, n.id ASC"
    );
    $stmt->execute([':id' => $id]);
    json_response(200, ["status" => "success", "notes" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($context === 'assign_to_me'){
    require_login();
    $uid  = (int) $_SESSION['user_id'];
    $data = read_json_body();
    
    $id   = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
    if (!$id){
        json_response(400, ["status" => "error", "message" => "Invalid contact id"]);
    }

    // The user id comes from the SESSION
    $stmt = $conn->prepare("UPDATE contacts SET assigned_to = :uid, updated_at = NOW() WHERE id = :id");
    $stmt->execute([':uid' => $uid, ':id' => $id]);
    json_response(200, ["status" => "success", "message" => "Contact assigned to you"]);
}


if ($context === 'switch_type'){
    require_login();
    $data = read_json_body();
    $id   = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
    if (!$id){
        json_response(400, ["status" => "error", "message" => "Invalid contact id"]);
    }


    $stmt = $conn->prepare(
        "UPDATE contacts
         SET type = IF(type = 'Sales Lead', 'Support', 'Sales Lead'), updated_at = NOW()
         WHERE id = :id"
    );
    $stmt->execute([':id' => $id]);
    json_response(200, ["status" => "success", "message" => "Contact type switched"]);
}

if ($context === 'add_note'){
    require_login();
    $uid     = (int) $_SESSION['user_id'];
    $data    = read_json_body();

    $id      = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
    $comment = is_string($data['comment'] ?? null) ? trim($data['comment']) : '';
    $comment = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $comment);

    if (!$id){
        json_response(400, ["status" => "error", "message" => "Invalid contact id"]);
    }
    if ($comment === ''){
        json_response(400, ["status" => "error", "message" => "Note cannot be empty"]);
    }
    if (mb_strlen($comment) > 2000){
        json_response(400, ["status" => "error", "message" => "Note is too long (max 2000 characters)"]);
    }

    $check = $conn->prepare("SELECT id FROM contacts WHERE id = :id");
    $check->execute([':id' => $id]);
    if (!$check->fetch()){
        json_response(404, ["status" => "error", "message" => "Contact not found"]);
    }

    try{
        
        $conn->beginTransaction();
        $stmt = $conn->prepare("INSERT INTO notes (contact_id, comment, created_by) VALUES (:cid, :comment, :uid)");
        $stmt->execute([':cid' => $id, ':comment' => $comment, ':uid' => $uid]);

        $stmt = $conn->prepare("UPDATE contacts SET updated_at = NOW() WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $conn->commit();

        json_response(200, ["status" => "success", "message" => "Note added"]);
    } catch (PDOException $e){
        $conn->rollBack();
        json_response(500, ["status" => "error", "message" => "Could not save the note"]);
    }
}

if ($context === 'user_options'){
    require_login();
    $stmt = $conn->query("SELECT id, firstname, lastname FROM users ORDER BY firstname, lastname");
    json_response(200, ["status" => "success", "users" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($context === 'add_contact'){
    require_login();
    $uid  = (int) $_SESSION['user_id'];
    $data = read_json_body();

    $fields  = ['title', 'firstname', 'lastname', 'email', 'telephone', 'company', 'type'];
    $contact = [];
    foreach ($fields as $field){
        $value = is_string($data[$field] ?? null) ? $data[$field] : '';
        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
        $contact[$field] = trim($value);
    }
    $assigned_to = filter_var($data['assigned_to'] ?? '', FILTER_VALIDATE_INT);

    foreach ($fields as $field){
        if ($contact[$field] === ''){
            json_response(400, ["status" => "error", "message" => "All fields must be completed"]);
        }
    }
    if (!in_array($contact['title'], ['Mr', 'Mrs', 'Ms', 'Dr', 'Prof'], true)){
        json_response(400, ["status" => "error", "message" => "Invalid title"]);
    }
    if (!preg_match("/^[\p{L}\s'.\-]{1,100}$/u", $contact['firstname']) || !preg_match("/^[\p{L}\s'.\-]{1,100}$/u", $contact['lastname'])){
        json_response(400, ["status" => "error", "message" => "Names can only contain letters, spaces, hyphens and apostrophes"]);
    }
    if (!filter_var($contact['email'], FILTER_VALIDATE_EMAIL) || strlen($contact['email']) > 225){
        json_response(400, ["status" => "error", "message" => "Invalid email address"]);
    }
    if (!preg_match('/^\+?[0-9\s\-()]{7,20}$/', $contact['telephone']) || preg_match_all('/\d/', $contact['telephone']) < 7){
        json_response(400, ["status" => "error", "message" => "Invalid telephone number"]);
    }
    if (mb_strlen($contact['company']) > 225){
        json_response(400, ["status" => "error", "message" => "Company name is too long"]);
    }
    if (!in_array($contact['type'], ['Sales Lead', 'Support'], true)){
        json_response(400, ["status" => "error", "message" => "Invalid contact type"]);
    }
    if (!$assigned_to){
        json_response(400, ["status" => "error", "message" => "Please choose who the contact is assigned to"]);
    }

    $check = $conn->prepare("SELECT id FROM users WHERE id = :id");
    $check->execute([':id' => $assigned_to]);
    if (!$check->fetch()){
        json_response(400, ["status" => "error", "message" => "The selected user does not exist"]);
    }

    try{
        $stmt = $conn->prepare(
            "INSERT INTO contacts (title, firstname, lastname, email, telephone, company, type, assigned_to, created_by, created_at, updated_at)
             VALUES (:title, :firstname, :lastname, :email, :telephone, :company, :type, :assigned_to, :created_by, NOW(), NOW())"
        );
        $stmt->execute([
            ':title'       => $contact['title'],
            ':firstname'   => $contact['firstname'],
            ':lastname'    => $contact['lastname'],
            ':email'       => $contact['email'],
            ':telephone'   => $contact['telephone'],
            ':company'     => $contact['company'],
            ':type'        => $contact['type'],
            ':assigned_to' => $assigned_to,
            ':created_by'  => $uid
        ]);
        json_response(200, ["status" => "success", "message" => "Contact added successfully!"]);
    } catch (PDOException $e){
        json_response(500, ["status" => "error", "message" => "Could not save the contact"]);
    }
}