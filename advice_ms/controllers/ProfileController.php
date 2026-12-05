<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../services/Auth.php';
require_once __DIR__ . '/../services/Mailer.php';
require_once __DIR__ . '/../models/Address.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/Security.php';

/**
 * "My account": profile, change password, delivery addresses, delete account.
 */
class ProfileController extends Controller
{
    protected $page   = 'my-account';
    protected $title  = "My account | Par'Axis";
    protected $layout = 'FrontOffice';

    public function index()
    {
        $user   = $this->requireLogin();
        $userId = $user->getId();
        $editId = (int) ($_GET['edit'] ?? 0);

        $stmt = $this->db->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
        $stmt->execute([$userId]);
        $addresses = $stmt->fetchAll();

        $edit = null;
        if ($editId) {
            $s = $this->db->prepare('SELECT * FROM addresses WHERE id = ? AND user_id = ?');
            $s->execute([$editId, $userId]);
            $edit = $s->fetch() ?: null;
        }

        $this->render('FrontOffice/my-account', [
            'user'         => $user->toArray(),
            'addresses'    => $addresses,
            'edit'         => $edit,
            'governorates' => Address::GOVERNORATES,
            'flash'        => takeFlash(),
        ]);
    }

    public function update()
    {
        $user = $this->requireLogin();
        $this->requirePost();
        $id    = $user->getId();
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = normalizeTnPhone(trim($_POST['phone'] ?? ''));

        if (mb_strlen($name) < 2) {
            $this->fail('Your name must have at least 2 characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Please enter a valid email address.');
        }
        if ($phone === null) {
            $this->fail('Please enter a valid Tunisian phone number (8 digits, e.g. 22 123 456).');
        }
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) {
            $this->fail('Another account already uses this email.');
        }

        $emailChanged = $email !== $user->getEmail();
        $this->db->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?')
            ->execute([$name, $email, $phone, $id]);

        $message = 'Your profile was updated.';
        if ($emailChanged) {
            $token = bin2hex(random_bytes(32));
            $this->db->prepare('UPDATE users SET is_verified = 0, verify_token = ? WHERE id = ?')
                ->execute([hash('sha256', $token), $id]);
            $link = baseUrl() . '/index.php?action=verify-email&token=' . $token;
            Mailer::send($email, "Confirm your new Par'Axis email", Mailer::template(
                'Confirm your new email', 'Click the button to confirm this email address.', 'Confirm my email', $link
            ));
            $message .= ' Please confirm your new email address: we sent you a link.';
        }

        $fresh = $this->findUserById($id);
        if ($fresh) {
            loginUser($fresh->toArray());
        }
        flash($message);
        $this->redirect('my-account');
    }

    public function password()
    {
        $user = $this->requireLogin();
        $this->requirePost();
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['password'] ?? '';
        $confirm = $_POST['confirmPassword'] ?? '';

        if (!password_verify($current, $user->getPasswordHash())) {
            $this->fail('Your current password is not correct.');
        }
        if ($err = Security::passwordError($new, $confirm)) {
            $this->fail($err);
        }

        $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $user->getId()]);
        Auth::deleteTokensForUser($user->getId());
        Mailer::sendPasswordChanged($user->getEmail(), $user->getName());
        Auth::forget();
        flash('Your password was changed.');
        $this->redirect('my-account');
    }

    public function saveAddress()
    {
        $user = $this->requireLogin();
        $this->requirePost();
        $userId = $user->getId();
        $id     = (int) ($_POST['id'] ?? 0);

        $street  = trim($_POST['street'] ?? '');
        $city    = trim($_POST['city'] ?? '');
        $gov     = trim($_POST['governorate'] ?? '');
        $postal  = trim($_POST['postal_code'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $phoneOk = $phone === '' ? null : normalizeTnPhone($phone);

        if (mb_strlen($street) < 5) {
            $this->fail('Please enter the street and number of your address.');
        }
        if (mb_strlen($city) < 2) {
            $this->fail('Please enter your city.');
        }
        if (!in_array($gov, Address::GOVERNORATES, true)) {
            $this->fail('Please choose a governorate.');
        }
        if ($postal !== '' && !preg_match('/^\d{4}$/', $postal)) {
            $this->fail('The postal code must have 4 digits.');
        }
        if ($phone !== '' && $phoneOk === null) {
            $this->fail('Please enter a valid Tunisian phone number for this address.');
        }

        $postalVal = $postal === '' ? null : $postal;

        if ($id) {
            if (!$this->findAddress($id, $userId)) {
                $this->fail('Address not found.');
            }
            $this->db->prepare(
                'UPDATE addresses SET street = ?, city = ?, governorate = ?, postal_code = ?, phone = ? WHERE id = ? AND user_id = ?'
            )->execute([$street, $city, $gov, $postalVal, $phoneOk, $id, $userId]);
            flash('Address updated.');
        } else {
            $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM addresses WHERE user_id = ?');
            $cntStmt->execute([$userId]);
            $count = (int) $cntStmt->fetchColumn();
            if ($count >= Address::MAX_PER_USER) {
                $this->fail('You can save up to ' . Address::MAX_PER_USER . ' addresses.');
            }
            $isDefault = $count === 0 ? 1 : 0;
            $this->db->prepare(
                'INSERT INTO addresses (user_id, street, city, governorate, postal_code, phone, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$userId, $street, $city, $gov, $postalVal, $phoneOk, $isDefault]);
            flash('Address added.');
        }
        $this->redirect('my-account');
    }

    public function setDefaultAddress()
    {
        $user = $this->requireLogin();
        $this->requirePost();
        $this->markDefaultAddress((int) ($_POST['id'] ?? 0), $user->getId());
        flash('Default address changed.');
        $this->redirect('my-account');
    }

    public function deleteAddress()
    {
        $user = $this->requireLogin();
        $this->requirePost();
        $userId = $user->getId();
        $id     = (int) ($_POST['id'] ?? 0);

        $this->db->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        $def = $this->db->prepare('SELECT id FROM addresses WHERE user_id = ? AND is_default = 1 LIMIT 1');
        $def->execute([$userId]);
        if (!$def->fetchColumn()) {
            $next = $this->db->prepare('SELECT id FROM addresses WHERE user_id = ? ORDER BY id DESC LIMIT 1');
            $next->execute([$userId]);
            if ($nextId = $next->fetchColumn()) {
                $this->markDefaultAddress((int) $nextId, $userId);
            }
        }
        flash('Address deleted.');
        $this->redirect('my-account');
    }

    public function deleteAccount()
    {
        $user = $this->requireLogin();
        $this->requirePost();

        if ($user->getRole() === 'admin') {
            $this->fail('An admin account cannot be deleted here.');
        }
        if (!password_verify($_POST['password'] ?? '', $user->getPasswordHash())) {
            $this->fail('Wrong password: your account was not deleted.');
        }

        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$user->getId()]);
        Auth::forget();
        logoutUser();
        session_start();
        flash('Your account was deleted.');
        $this->redirect('login');
    }

    // ---------- helpers ----------

    private function findUserById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    private function findAddress($id, $userId)
    {
        $stmt = $this->db->prepare('SELECT * FROM addresses WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();
        return $row ? Address::fromArray($row) : null;
    }

    private function markDefaultAddress($id, $userId)
    {
        if (!$this->findAddress($id, $userId)) {
            return;
        }
        $this->db->beginTransaction();
        $this->db->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
        $this->db->prepare('UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        $this->db->commit();
    }

    private function requireLogin()
    {
        $u = currentUser();
        if (!$u) {
            $this->redirect('login', ['next' => 'my-account']);
        }
        $user = $this->findUserById((int) $u['id']);
        if (!$user) {
            logoutUser();
            $this->redirect('login');
        }
        return $user;
    }

    private function requirePost()
    {
        if (!$this->isPost()) {
            $this->redirect('my-account');
        }
        if ($err = Security::checkForm(false)) {
            $this->fail($err);
        }
    }

    private function fail($message)
    {
        flash($message, true);
        $this->redirect('my-account');
    }
}
