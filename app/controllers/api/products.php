<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__, 2) . '/models/database.php';
function reply(int $status, array $data): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405,['ok'=>false,'message'=>'Méthode non autorisée.']);
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') reply(403,['ok'=>false,'message'=>'Connectez-vous avec un compte vendeur.']);
$data = $_POST;
$name=trim($data['name']??''); $description=trim($data['description']??''); $category=trim($data['category']??'');
$price=filter_var($data['price']??null,FILTER_VALIDATE_FLOAT); $discount=filter_var($data['discount']??null,FILTER_VALIDATE_FLOAT); $stock=filter_var($data['stock']??null,FILTER_VALIDATE_INT);
if (mb_strlen($name)<2 || mb_strlen($description)<5 || mb_strlen($category)<2 || !$price || $price<=0 || $discount===false || $discount<1 || $discount>100 || $stock===false || $stock<0) reply(422,['ok'=>false,'message'=>'Vérifiez le prix, la réduction (1 à 100 %), le stock et les autres champs.']);
function saveProductPhoto(string $field): string {
 if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) reply(422,['ok'=>false,'message'=>'Choisissez les deux photos du produit, ou prenez-les avec votre appareil.']);
 $file=$_FILES[$field]; if ($file['size']>5*1024*1024) reply(422,['ok'=>false,'message'=>'Chaque photo doit peser 5 Mo maximum.']);
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
 if (!isset($extensions[$mime])) reply(422,['ok'=>false,'message'=>'Format de photo non accepté. Utilisez JPG, PNG ou WEBP.']);
 $directory=dirname(__DIR__, 3).'/assets/images/uploads'; if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory)) reply(500,['ok'=>false,'message'=>'Impossible de préparer le stockage des photos.']);
 $filename='produit_'.bin2hex(random_bytes(16)).'.'.$extensions[$mime]; if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$filename)) reply(500,['ok'=>false,'message'=>'Impossible d’enregistrer la photo.']);
 return 'assets/images/uploads/'.$filename;
}
$image=saveProductPhoto('product_photo'); $image2=saveProductPhoto('product_photo2');
try {
 $stmt=db()->prepare("INSERT INTO produits (seller_id,name,description,price,discount,category,image_url,image_url2,stock) VALUES (?,?,?,?,?,?,?,?,?)");
 $stmt->execute([$_SESSION['user']['id'],$name,$description,$price,$discount,$category,$image,$image2,$stock]);
 reply(201,['ok'=>true,'message'=>'Votre produit est maintenant en ligne.']);
} catch(Throwable $e) { reply(503,['ok'=>false,'message'=>'Publication impossible. Vérifiez la connexion à la base de données.']); }
