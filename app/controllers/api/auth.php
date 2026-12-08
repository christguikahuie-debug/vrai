<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once dirname(__DIR__, 2) . '/models/database.php';

function respond(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function uploadFile(string $field, array $allowedMimes, string $prefix): string {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Ajoutez le fichier demandé.');
    }
    $file = $_FILES[$field];
    if ($file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Chaque fichier doit peser 5 Mo maximum.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp', 'application/pdf'=>'pdf'];
    if (!in_array($mime, $allowedMimes, true) || !isset($extensions[$mime])) throw new RuntimeException('Format de fichier non accepté.');
    $directory = dirname(__DIR__, 3) . '/assets/images/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('Impossible de préparer le stockage des fichiers.');
    $filename = $prefix . '_' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) throw new RuntimeException('Impossible d’enregistrer le fichier.');
    return 'assets/images/uploads/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['ok'=>false,'message'=>'Méthode non autorisée.']);
$payload = $_POST ?: (json_decode(file_get_contents('php://input'), true) ?: []);
$action = $payload['action'] ?? '';
try {
    if ($action === 'password_reset_request') {
        $email = strtolower(trim((string)($payload['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(422, ['ok'=>false,'message'=>'Saisissez une adresse e-mail valide.']);
        $generic = ['ok'=>true,'message'=>'Si un compte est associe a cette adresse, un lien de reinitialisation va etre envoye.'];
        $pdo = db();
        $find = $pdo->prepare('SELECT id,email FROM utilisateurs WHERE email=? LIMIT 1');
        $find->execute([$email]);
        $user = $find->fetch();
        if ($user) {
            $recent = $pdo->prepare('SELECT created_at FROM password_reset_tokens WHERE user_id=?');
            $recent->execute([$user['id']]);
            $previous = $recent->fetchColumn();
            if (!$previous || strtotime((string)$previous) < time() - 60) {
                $token = bin2hex(random_bytes(32));
                $hash = hash('sha256', $token);
                $save = $pdo->prepare('INSERT INTO password_reset_tokens (user_id,token_hash,expires_at,created_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE),NOW()) ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash),expires_at=VALUES(expires_at),created_at=NOW()');
                $save->execute([$user['id'],$hash]);
                $base = rtrim((string)getenv('APP_BASE_URL'), '/');
                if ($base === '') {
                    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
                    if (!in_array($host, ['localhost','localhost:80','127.0.0.1','127.0.0.1:80'], true)) {
                        $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id=? AND token_hash=?')->execute([$user['id'],$hash]);
                        error_log('Password reset URL requires APP_BASE_URL.');
                        respond(200, $generic);
                    }
                    $base = 'http://' . $host . '/vrai';
                }
                $url = $base . '/mot-de-passe.php?token=' . rawurlencode($token);
                $from = trim((string)getenv('MAIL_FROM'));
                $headers = ['MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8'];
                if (filter_var($from, FILTER_VALIDATE_EMAIL)) $headers[] = 'From: OShop <' . $from . '>';
                $body = "Bonjour,\n\nPour choisir un nouveau mot de passe OShop, ouvrez ce lien dans les 30 prochaines minutes :\n\n" . $url . "\n\nSi vous n'etes pas a l'origine de cette demande, ignorez ce message.\n";
                $sent = function_exists('mail') && @mail((string)$user['email'], 'Reinitialisation du mot de passe OShop', $body, implode("\r\n", $headers));
                if (!$sent) {
                    $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id=? AND token_hash=?')->execute([$user['id'],$hash]);
                    error_log('Password reset email could not be sent; check the PHP mail configuration.');
                }
            }
        }
        respond(200, $generic);
    }
    if ($action === 'password_reset_apply') {
        $token = strtolower(trim((string)($payload['token'] ?? '')));
        $password = (string)($payload['password'] ?? '');
        $confirmation = (string)($payload['password_confirmation'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) respond(422, ['ok'=>false,'message'=>'Ce lien de reinitialisation est invalide ou expire.']);
        if (strlen($password) < 8 || $password !== $confirmation) respond(422, ['ok'=>false,'message'=>'Le mot de passe doit contenir au moins 8 caracteres et les deux saisies doivent correspondre.']);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $lookup = $pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash=? AND expires_at>NOW() FOR UPDATE');
            $lookup->execute([hash('sha256', $token)]);
            $userId = $lookup->fetchColumn();
            if (!$userId) { $pdo->rollBack(); respond(422, ['ok'=>false,'message'=>'Ce lien de reinitialisation est invalide ou expire.']); }
            $pdo->prepare('UPDATE utilisateurs SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$userId]);
            $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id=?')->execute([$userId]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        respond(200, ['ok'=>true,'message'=>'Votre mot de passe a ete modifie. Vous pouvez vous connecter.']);
    }
    if ($action === 'register') {
        $name = trim($payload['name'] ?? '');
        $contact = trim($payload['contact'] ?? '');
        $password = (string)($payload['password'] ?? '');
        $confirm = (string)($payload['password_confirmation'] ?? '');
        $role = $payload['role'] ?? 'customer';
        $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL);
        $isPhone = preg_match('/^[+()0-9 .-]{7,24}$/', $contact);
        if (mb_strlen($name) < 2 || (!$isEmail && !$isPhone) || strlen($password) < 8 || $password !== $confirm || !in_array($role, ['customer','seller','courier'], true)) {
            respond(422, ['ok'=>false,'message'=>'Vérifiez les informations. Le mot de passe doit compter 8 caractères minimum et les deux saisies doivent correspondre.']);
        }
        $email = $isEmail ? strtolower($contact) : null;
        $address = trim($payload['address'] ?? '');
        $deliveryMethod = trim($payload['delivery_method'] ?? '');
        if ($role !== 'customer' && mb_strlen($address) < 4) respond(422,['ok'=>false,'message'=>'Veuillez indiquer votre adresse.']);
        if ($role === 'courier' && $deliveryMethod === '') respond(422,['ok'=>false,'message'=>'Choisissez votre moyen de livraison.']);

        $productImage = null; $productImage2 = null; $licenseFile = null;
        if ($role === 'seller') {
            foreach (['product_name','category','description','price','discount'] as $required) if (trim((string)($payload[$required] ?? '')) === '') respond(422,['ok'=>false,'message'=>'Complétez les informations du produit et ajoutez ses deux photos.']);
            if (!is_numeric($payload['price']) || (float)$payload['price'] <= 0 || !is_numeric($payload['discount']) || (float)$payload['discount'] < 1 || (float)$payload['discount'] > 100) respond(422,['ok'=>false,'message'=>'Le prix doit être positif et la réduction comprise entre 1 et 100 %.']);
            $productImage = uploadFile('product_photo', ['image/jpeg','image/png','image/webp'], 'produit');
            $productImage2 = uploadFile('product_photo2', ['image/jpeg','image/png','image/webp'], 'produit');
        } elseif ($role === 'courier') {
            $licenseFile = uploadFile('license_file', ['image/jpeg','image/png','image/webp','application/pdf'], 'permis');
        }

        if ($role === 'seller' || $role === 'courier') {
            $pdo = db();
            $transactionId = 'ACT' . strtoupper(bin2hex(random_bytes(12)));
            $productPayload = $role === 'seller' ? json_encode([
                'name'=>trim($payload['product_name']), 'description'=>trim($payload['description']),
                'price'=>(float)$payload['price'], 'discount'=>(float)$payload['discount'],
                'category'=>trim($payload['category']), 'image_url'=>$productImage,
                'image_url2'=>$productImage2, 'stock'=>1, 'address'=>$address,
            ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : null;
            try {
                $pdo->beginTransaction();
                $stmt=$pdo->prepare("INSERT INTO utilisateurs (name,contact,email,password_hash,role,activation_status,address,delivery_method,license_file) VALUES (?,?,?,?,?,'pending_payment',?,?,?)");
                $stmt->execute([$name,$contact,$email,password_hash($password,PASSWORD_DEFAULT),$role,$address ?: null,$deliveryMethod ?: null,$licenseFile]);
                $userId=(int)$pdo->lastInsertId();
                $payment=$pdo->prepare("INSERT INTO paiements_inscription (user_id,transaction_id,amount,payment_status,product_payload,trans_date) VALUES(?,?,1000,'pending',?,?)");
                $payment->execute([$userId,$transactionId,$productPayload,gmdate('Y-m-d H:i:s')]);
                $pdo->commit();
            } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
            $_SESSION['pending_activation_ref']=$transactionId;
            respond(201,['ok'=>true,'payment_required'=>true,'redirect'=>'paiement-inscription.php?ref='.rawurlencode($transactionId),'message'=>'Votre inscription est prête. Le paiement de 1 000 FCFA est requis pour activer le compte.']);
        }

        $pdo = db(); $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO utilisateurs (name,contact,email,password_hash,role,address,delivery_method,license_file) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->execute([$name,$contact,$email,password_hash($password, PASSWORD_DEFAULT),$role,$address ?: null,$deliveryMethod ?: null,$licenseFile]);
            $userId = (int)$pdo->lastInsertId();
            if ($role === 'seller') {
                $product = $pdo->prepare("INSERT INTO produits (seller_id,name,description,price,discount,category,image_url,image_url2,stock,address) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $product->execute([$userId,trim($payload['product_name']),trim($payload['description']),(float)$payload['price'],(float)$payload['discount'],trim($payload['category']),$productImage,$productImage2,1,$address]);
            }
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>$userId,'name'=>$name,'contact'=>$contact,'email'=>$email,'role'=>$role];
        respond(201,['ok'=>true,'message'=>'Votre compte O’Shop est créé. Bienvenue !','user'=>$_SESSION['user']]);
    }
    if ($action === 'login') {
        $contact = trim($payload['contact'] ?? $payload['email'] ?? ''); $password = (string)($payload['password'] ?? '');
        $stmt = db()->prepare('SELECT id,name,contact,email,password_hash,role,activation_status FROM utilisateurs WHERE contact = ? OR email = ? LIMIT 1');
        $stmt->execute([$contact, strtolower($contact)]); $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) respond(401,['ok'=>false,'message'=>'Numéro, e-mail ou mot de passe incorrect.']);
        if (($user['activation_status'] ?? 'active') !== 'active') respond(403,['ok'=>false,'message'=>'Votre compte vendeur/livreur attend la confirmation du paiement de 1 000 FCFA.']);
        session_regenerate_id(true); unset($user['password_hash']); $user['id']=(int)$user['id']; $_SESSION['user']=$user;
        respond(200,['ok'=>true,'message'=>'Vous êtes connecté·e.','user'=>$user]);
    }
    if ($action === 'logout') { $_SESSION=[]; session_regenerate_id(true); respond(200,['ok'=>true,'message'=>'Vous êtes déconnecté·e.']); }
    respond(400,['ok'=>false,'message'=>'Action inconnue.']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() === '23000') respond(409,['ok'=>false,'message'=>'Ce numéro ou cette adresse e-mail possède déjà un compte.']);
    respond(503,['ok'=>false,'message'=>'Connexion à la base indisponible. Importez la version à jour de database.sql.']);
} catch (Throwable $e) {
    respond(422,['ok'=>false,'message'=>$e->getMessage()]);
}
