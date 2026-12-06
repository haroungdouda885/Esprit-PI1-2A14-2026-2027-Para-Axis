<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../services/Auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/Security.php';

/**
 * BACK office: user management (admins only).
 * Routes: users-admin, user-create, user-block, user-role, user-verify, user-delete
 */
class UsersAdminController extends Controller
{
    protected $page   = 'users-admin';
    protected $title  = "Users | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $q      = trim($_GET['q'] ?? '');
        $role   = $_GET['role'] ?? '';
        $status = $_GET['status'] ?? '';

        $where  = [];
        $params = [];
        if ($q !== '') {
            $like    = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if (in_array($role, ['customer', 'admin'], true)) {
            $where[]  = 'role = ?';
            $params[] = $role;
        }
        if ($status === 'blocked') {
            $where[] = 'is_blocked = 1';
        } elseif ($status === 'active') {
            $where[] = 'is_blocked = 0';
        } elseif ($status === 'unverified') {
            $where[] = 'is_verified = 0';
        }
        $sql = 'SELECT id, name, email, phone, role, is_verified, is_blocked, created_at FROM users'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        $r = $this->db->query(
            "SELECT COUNT(*) AS total, SUM(role = 'customer') AS customers, SUM(role = 'admin') AS admins,
                    SUM(is_blocked = 1) AS blocked, SUM(is_verified = 0) AS unverified FROM users"
        )->fetch();
        $counts = array_map('intval', $r ?: []);

        $this->render('BackOffice/users-admin', [
            'users'  => $users,
            'counts' => $counts,
            'q'      => $q,
            'role'   => $role,
            'status' => $status,
            'me'     => (int) currentUser()['id'],
            'flash'  => takeFlash(),
        ]);
    }

    public function create()
    {
        $this->requirePost();
        $name     = trim($_POST['name'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $phone    = trim($_POST['phone'] ?? '');
        $phoneOk  = $phone === '' ? null : normalizeTnPhone($phone);
        $role     = $_POST['role'] ?? 'customer';
        $password = $_POST['password'] ?? '';

        if (mb_strlen($name) < 2) {
            $this->fail('The name must have at least 2 characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Please enter a valid email address.');
        }
        if ($phone !== '' && $phoneOk === null) {
            $this->fail('Please enter a valid Tunisian phone number.');
        }
        if (!in_array($role, ['customer', 'admin'], true)) {
            $this->fail('Invalid role.');
        }
        if ($err = Security::passwordError($password, $password)) {
            $this->fail($err);
        }
        $check = $this->db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $this->fail('An account with this email already exists.');
        }

        try {
            $this->db->prepare(
                'INSERT INTO users (name, email, phone, password_hash, role, is_verified) VALUES (?, ?, ?, ?, ?, 1)'
            )->execute([$name, $email, $phoneOk, password_hash($password, PASSWORD_DEFAULT), $role]);
        } catch (PDOException $e) {
            $this->fail('An account with this email already exists.');
        }
        flash('User created: ' . $name . ' (' . $role . ').');
        $this->redirect('users-admin');
    }

    public function block()
    {
        $u = $this->target();
        if ($u->getId() === $this->me()) {
            $this->fail('You cannot block your own account.');
        }
        $block = !$u->getIsBlocked();
        $this->db->prepare('UPDATE users SET is_blocked = ? WHERE id = ?')->execute([$block ? 1 : 0, $u->getId()]);
        if ($block) {
            Auth::deleteTokensForUser($u->getId());
        }
        flash($u->getName() . ($block ? ' was blocked.' : ' was unblocked.'));
        $this->redirect('users-admin');
    }

    public function role()
    {
        $u    = $this->target();
        $role = $_POST['role'] ?? '';

        if (!in_array($role, ['customer', 'admin'], true)) {
            $this->fail('Invalid role.');
        }
        if ($u->getId() === $this->me()) {
            $this->fail('You cannot change your own role.');
        }
        if ($u->getRole() === 'admin' && $role !== 'admin' && $this->countAdmins() <= 1) {
            $this->fail('There must always be at least one admin.');
        }
        $this->db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $u->getId()]);
        flash($u->getName() . ' is now ' . $role . '.');
        $this->redirect('users-admin');
    }

    public function verify()
    {
        $u = $this->target();
        $this->db->prepare('UPDATE users SET is_verified = 1, verify_token = NULL WHERE id = ?')->execute([$u->getId()]);
        flash('Email of ' . $u->getName() . ' marked as confirmed.');
        $this->redirect('users-admin');
    }

    public function delete()
    {
        $u = $this->target();
        if ($u->getId() === $this->me()) {
            $this->fail('You cannot delete your own account.');
        }
        if ($u->getRole() === 'admin' && $this->countAdmins() <= 1) {
            $this->fail('There must always be at least one admin.');
        }
        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$u->getId()]);
        flash('Account of ' . $u->getName() . ' deleted.');
        $this->redirect('users-admin');
    }

    // ---------- helpers ----------

    private function countAdmins()
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    private function me()
    {
        return (int) (currentUser()['id'] ?? 0);
    }

    private function requirePost()
    {
        if (!$this->isPost()) {
            $this->redirect('users-admin');
        }
        if ($err = Security::checkForm(false)) {
            $this->fail($err);
        }
    }

    private function target()
    {
        $this->requirePost();
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) ($_POST['user_id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->fail('User not found.');
        }
        return User::fromArray($row);
    }

    private function fail($message)
    {
        flash($message, true);
        $this->redirect('users-admin');
    }
}
